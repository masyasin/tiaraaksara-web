<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Audit\Services\Audit;
use App\Domain\Content\Media\MediaCollection;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;
use ZipArchive;

/**
 * Retensi data (FR-035, BR-013), dijadwalkan harian.
 *
 * Audit log hanya dihapus setelah ekspornya (AES-256) terbukti tersimpan di
 * semua tujuan backup. Penghapusan memakai query builder: model `AuditLog`
 * sengaja menolak penghapusan dari aplikasi (SEC-013).
 */
final class Retention extends Command
{
    private const DELETE_CHUNK = 500;

    protected $signature = 'tiara:retention {--dry-run : Hanya hitung, tanpa mengubah data}';

    protected $description = 'Hapus data yang melewati masa simpan (BR-013)';

    public function handle(Audit $audit): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $counts = [
            'content_revisions' => $this->revisions($dryRun),
            'spmb_clicks' => $this->clicks($dryRun),
            'media_pending' => $this->pendingMedia($dryRun),
        ];

        $failed = false;

        try {
            $counts['audit_logs'] = $this->auditLogs($dryRun);
        } catch (Throwable $exception) {
            $failed = true;
            $counts['audit_logs'] = 0;
            report($exception);
            $this->error('Audit log tidak dihapus: '.$exception->getMessage());
        }

        foreach ($counts as $data => $count) {
            $this->line("{$data}: {$count}");
        }

        if ($dryRun) {
            $this->info('Dry run: tidak ada data yang diubah.');
        } else {
            $audit->record('system.retention_run', after: [...$counts, 'audit_export_failed' => $failed]);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** Ditolak/digantikan: 1 tahun. Disetujui: N terbaru per entitas. */
    private function revisions(bool $dryRun): int
    {
        /** @var list<int> $ids */
        $ids = DB::table('content_revisions')
            ->whereIn('status', ['rejected', 'superseded'])
            ->where('updated_at', '<', now()->subYear())
            ->pluck('id')
            ->all();

        $keep = max(1, (int) config('tiara.revisions.keep_approved', 50));

        $crowded = DB::table('content_revisions')
            ->select('revisable_type', 'revisable_id')
            ->where('status', 'approved')
            ->whereNotNull('revisable_id')
            ->groupBy('revisable_type', 'revisable_id')
            ->havingRaw('count(*) > ?', [$keep])
            ->get();

        foreach ($crowded as $entity) {
            $approved = DB::table('content_revisions')
                ->where('status', 'approved')
                ->where('revisable_type', $entity->revisable_type)
                ->where('revisable_id', $entity->revisable_id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->pluck('id')
                ->all();

            array_push($ids, ...array_slice($approved, $keep));
        }

        if (! $dryRun) {
            foreach (array_chunk($ids, self::DELETE_CHUNK) as $chunk) {
                DB::table('content_revisions')->whereIn('id', $chunk)->delete();
            }
        }

        return count($ids);
    }

    private function clicks(bool $dryRun): int
    {
        $query = DB::table('spmb_clicks')->where('day', '<', now()->subYears(3)->toDateString());

        return $dryRun ? $query->count() : $query->delete();
    }

    /**
     * Foto `pending` lebih dari 7 hari, kecuali pemiliknya masih punya revisi
     * menunggu atau foto itu disebut dalam snapshot revisi menunggu.
     */
    private function pendingMedia(bool $dryRun): int
    {
        $owners = [];
        $mentioned = [];

        foreach (DB::table('content_revisions')->where('status', 'submitted')->get(['revisable_type', 'revisable_id', 'snapshot']) as $revision) {
            $owners[$revision->revisable_type.':'.$revision->revisable_id] = true;
            $snapshot = json_decode((string) $revision->snapshot, true);

            foreach ((array) ($snapshot['media'] ?? []) as $ids) {
                foreach ((array) $ids as $id) {
                    $mentioned[(int) $id] = true;
                }
            }
        }

        $count = 0;

        Media::query()
            ->where('collection_name', MediaCollection::PENDING)
            ->where('created_at', '<', now()->subDays(7))
            ->lazyById()
            ->each(function (Media $media) use ($owners, $mentioned, $dryRun, &$count): void {
                if (isset($owners[$media->model_type.':'.$media->model_id]) || isset($mentioned[(int) $media->getKey()])) {
                    return;
                }

                $count++;

                if (! $dryRun) {
                    $media->delete();
                }
            });

        return $count;
    }

    private function auditLogs(bool $dryRun): int
    {
        $expired = DB::table('audit_logs')->where('created_at', '<', now()->subYears(2));
        $lastId = (int) (clone $expired)->max('id');

        if ($lastId === 0) {
            return 0;
        }

        $expired->where('id', '<=', $lastId);

        if ($dryRun) {
            return $expired->count();
        }

        $this->export(clone $expired);

        return $expired->delete();
    }

    private function export(Builder $rows): void
    {
        $password = (string) config('backup.backup.password');
        $disks = array_values(array_map('strval', (array) config('backup.backup.destination.disks')));

        if ($password === '' || $disks === []) {
            throw new RuntimeException('ekspor butuh BACKUP_ARCHIVE_PASSWORD dan tujuan backup.');
        }

        $directory = (string) config('backup.backup.temporary_directory').'/retention-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($directory, 0700);

        try {
            $lines = fopen($directory.'/audit-logs.jsonl', 'w') ?: throw new RuntimeException('berkas sementara tidak bisa dibuat.');

            foreach ($rows->lazyById() as $row) {
                $line = json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)."\n";

                if (fwrite($lines, $line) !== strlen($line)) {
                    throw new RuntimeException('ekspor tidak tertulis utuh.');
                }
            }

            fclose($lines);

            $archive = $directory.'/audit.zip';
            $zip = new ZipArchive;

            if ($zip->open($archive, ZipArchive::CREATE) !== true
                || ! $zip->addFile($directory.'/audit-logs.jsonl', 'audit-logs.jsonl')
                || ! $zip->setEncryptionName('audit-logs.jsonl', ZipArchive::EM_AES_256, $password)
                || ! $zip->close()) {
                throw new RuntimeException('arsip terenkripsi tidak bisa dibuat.');
            }

            $target = 'audit-archive/audit-logs-'.now()->format('Y-m-d-His').'-'.bin2hex(random_bytes(3)).'.zip';

            foreach ($disks as $disk) {
                $stream = fopen($archive, 'r') ?: throw new RuntimeException('arsip tidak bisa dibaca.');
                $stored = Storage::disk($disk)->writeStream($target, $stream);

                if (is_resource($stream)) {
                    fclose($stream);
                }

                if (! $stored || Storage::disk($disk)->size($target) !== filesize($archive)) {
                    throw new RuntimeException("arsip tidak tersimpan di disk {$disk}.");
                }
            }
        } finally {
            File::deleteDirectory($directory);
        }
    }
}

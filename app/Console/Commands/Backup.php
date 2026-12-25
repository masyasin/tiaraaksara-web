<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Audit\Services\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Backup harian (FR-032, SEC-017, 09 §6). Membungkus `backup:run` dan
 * `backup:clean` milik spatie/laravel-backup agar:
 *
 * - arsip tanpa kata sandi tidak pernah dibuat (paket akan membuatnya polos);
 * - dump memakai `--single-transaction`, sehingga user database runtime tidak
 *   perlu hak LOCK TABLES;
 * - hasilnya tercatat di audit; kegagalan memicu email peringatan.
 */
final class Backup extends Command
{
    protected $signature = 'tiara:backup {--only-db : Hanya database} {--only-files : Hanya berkas unggahan}';

    protected $description = 'Backup terenkripsi database dan berkas unggahan, lalu buang arsip lama';

    public function handle(Audit $audit): int
    {
        if ((string) config('backup.backup.password') === '') {
            return $this->failed($audit, 'BACKUP_ARCHIVE_PASSWORD kosong; arsip tanpa enkripsi ditolak.');
        }

        $this->configureDump();

        $options = array_filter([
            '--only-db' => (bool) $this->option('only-db'),
            '--only-files' => (bool) $this->option('only-files'),
        ]);

        if ($this->call('backup:run', $options) !== self::SUCCESS) {
            return $this->failed($audit, 'backup:run gagal; rinciannya ada di log aplikasi.');
        }

        $disks = $this->disks();
        $this->record($audit, 'system.backup_succeeded', ['disks' => $disks]);

        if ($this->onlyLocal($disks)) {
            $this->warn('Arsip hanya tersimpan di server ini; SEC-017 mewajibkan salinan di luar hosting.');
        }

        if ($this->call('backup:clean') !== self::SUCCESS) {
            $this->error('Backup berhasil, tetapi pembersihan arsip lama gagal.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function configureDump(): void
    {
        $connection = (string) (config('backup.backup.source.databases.0') ?? config('database.default'));

        if (! in_array(config("database.connections.{$connection}.driver"), ['mariadb', 'mysql'], true)) {
            return;
        }

        config(["database.connections.{$connection}.dump.use_single_transaction" => true]);

        $binaryPath = (string) config('backup.tiara.dump_binary_path');

        if ($binaryPath !== '') {
            config(["database.connections.{$connection}.dump.dump_binary_path" => $binaryPath]);
        }
    }

    /**
     * @return list<string>
     */
    private function disks(): array
    {
        return array_values(array_map('strval', (array) config('backup.backup.destination.disks')));
    }

    /**
     * @param  list<string>  $disks
     */
    private function onlyLocal(array $disks): bool
    {
        foreach ($disks as $disk) {
            if (config("filesystems.disks.{$disk}.driver") !== 'local') {
                return false;
            }
        }

        return true;
    }

    private function failed(Audit $audit, string $reason): int
    {
        $this->error($reason);
        $this->record($audit, 'system.backup_failed', ['reason' => $reason]);

        return self::FAILURE;
    }

    /**
     * Audit ditulis ke database; database yang bermasalah tidak boleh
     * mengubah hasil perintah atau menyembunyikan kegagalan backup.
     *
     * @param  array<string, mixed>  $data
     */
    private function record(Audit $audit, string $action, array $data): void
    {
        try {
            $audit->record($action, after: $data);
        } catch (Throwable $exception) {
            Log::critical('Audit backup gagal dicatat.', ['action' => $action, 'exception' => $exception::class]);
        }
    }
}

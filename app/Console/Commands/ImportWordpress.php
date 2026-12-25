<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Content\Services\WordpressClient;
use App\Domain\Content\Services\WordpressException;
use App\Domain\Content\Services\WordpressImporter;
use App\Domain\Content\Services\WordpressReport;
use App\Domain\Content\Services\WordpressSubmitter;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Impor berita, foto, dan alamat lama dari situs WordPress yayasan (T-031).
 * Aman diulang: yang sudah ada tidak dibuat ulang dan tidak ditimpa.
 */
final class ImportWordpress extends Command
{
    protected $signature = 'tiara:import-wordpress
        {--dry-run : Hitung saja; database dan media tidak disentuh}
        {--sumber=tiaraaksara.sch.id : Host situs lama (domain itu atau subdomainnya)}
        {--pengaju= : Email akun pengaju revisi foto fasilitas (bawaan: Super Admin tertua)}
        {--laporan= : Berkas CSV alamat lama tanpa padanan}';

    protected $description = 'Impor konten situs WordPress lama (idempoten)';

    public function handle(WordpressImporter $importer): int
    {
        $email = $this->option('pengaju');
        $submitter = WordpressSubmitter::resolve(is_string($email) ? $email : null);

        if (is_string($email) && $email !== '' && $submitter === null) {
            $this->error('Akun aktif dengan email itu tidak ditemukan.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $source = $this->option('sumber');

        try {
            $report = $importer->run($dryRun, $submitter, is_string($source) ? $source : WordpressClient::CANONICAL_HOST);
        } catch (InvalidArgumentException|WordpressException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->summarize($report, $dryRun);
        $this->writeUnmatched($report, $dryRun);

        if ($report->transientFailure) {
            $this->warn('Sebagian unduhan gagal sementara. Jalankan perintah yang sama sekali lagi.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function summarize(WordpressReport $report, bool $dryRun): void
    {
        $counts = $report->counts();

        $this->table(
            ['Jenis', $dryRun ? 'Akan dibuat' : 'Jumlah'],
            array_map(null, array_keys($counts), array_values($counts)),
        );
        $this->line(sprintf(
            '%s: %.1f MB',
            $dryRun ? 'Perkiraan unduhan' : 'Terunduh (menurut metadata)',
            $report->bytes / 1_048_576,
        ));

        foreach (array_unique($report->notes) as $note) {
            $this->line('- '.$note);
        }
    }

    /**
     * Saat dry-run berkas hanya ditulis bila `--laporan` diminta.
     */
    private function writeUnmatched(WordpressReport $report, bool $dryRun): void
    {
        $option = $this->option('laporan');
        $path = is_string($option) && $option !== '' ? $option : null;

        if ($path === null && $dryRun) {
            $this->line('Alamat tanpa padanan: '.count($report->unmatched));

            return;
        }

        // Di luar disk publik.
        $path ??= storage_path('app/private/impor-wordpress-tanpa-padanan.csv');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $handle = fopen($path, 'w');

        if ($handle === false) {
            $this->warn('Laporan CSV tidak bisa ditulis: '.$path);

            return;
        }

        fputcsv($handle, ['alamat_lama', 'alasan'], escape: '');

        foreach ($report->unmatched as $url => $reason) {
            fputcsv($handle, [$url, $reason], escape: '');
        }

        fclose($handle);
        $this->line('Alamat tanpa padanan: '.count($report->unmatched).' → '.$path);
    }
}

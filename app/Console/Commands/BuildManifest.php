<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Ops\FileManifest;
use Illuminate\Console\Command;

/**
 * Menulis manifest hash rilis (SEC-018). Dijalankan di pipeline build, setelah
 * `composer install` dan `filament:assets`, sebelum artefak dikemas.
 */
final class BuildManifest extends Command
{
    protected $signature = 'tiara:build-manifest
        {--base= : Folder rilis (bawaan: aplikasi ini)}
        {--output= : Berkas manifest (bawaan: integrity-manifest.json di folder rilis)}';

    protected $description = 'Buat manifest hash berkas rilis untuk cek integritas';

    public function handle(): int
    {
        $base = (string) ($this->option('base') ?: base_path());
        $output = (string) ($this->option('output') ?: $base.'/integrity-manifest.json');

        $files = (new FileManifest($base))->build();

        if (file_put_contents($output, json_encode($files, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)) === false) {
            $this->error("Manifest tidak bisa ditulis ke {$output}.");

            return self::FAILURE;
        }

        $this->info('Manifest '.count($files).' berkas ditulis.');

        return self::SUCCESS;
    }
}

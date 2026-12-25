<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Audit\Services\Audit;
use App\Domain\Ops\FileManifest;
use App\Notifications\SecurityAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Cek integritas berkas (FR-033, SEC-018), dijadwalkan tiap 15 menit.
 *
 * Dua pemeriksaan: (1) berkas rilis dibandingkan dengan manifest; (2) folder
 * yang boleh ditulis server diperiksa terhadap skrip atau konfigurasi yang
 * disisipkan. `storage/framework/views` tidak diperiksa karena berisi PHP hasil
 * kompilasi Blade yang berubah terus; isi `bootstrap/cache` hanya diperiksa
 * nama berkasnya.
 */
final class IntegrityCheck extends Command
{
    /** Temuan yang sama tidak diberitahukan ulang selama jangka ini. */
    private const REPEAT_AFTER_HOURS = 6;

    private const CACHE_KEY = 'tiara:integrity:fingerprint';

    private const MAX_LISTED = 50;

    private const EXECUTABLE = '/\.(php\d?|phtml|phar|phps|pht|cgi)$|^(\.htaccess|\.user\.ini|php\.ini)$/i';

    /** Cache bootstrap yang wajar ditulis `optimize` dan Filament. */
    private const BOOTSTRAP_CACHE = '#^bootstrap/cache/(\.gitignore|packages\.php|services\.php|config\.php|events\.php|routes-v7\.php|blade-icons\.php|filament/.+\.php)$#';

    protected $signature = 'tiara:integrity-check
        {--base= : Folder aplikasi (bawaan: aplikasi ini)}
        {--manifest= : Berkas manifest (bawaan: integrity-manifest.json di folder aplikasi)}';

    protected $description = 'Bandingkan berkas aplikasi dengan manifest rilis dan cari sisipan';

    private string $base;

    public function handle(Audit $audit): int
    {
        $this->base = (string) ($this->option('base') ?: base_path());
        $path = (string) ($this->option('manifest') ?: $this->base.'/integrity-manifest.json');

        $manifest = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($manifest) || $manifest === []) {
            $this->error("Manifest tidak ada atau rusak: {$path}");
            $this->raiseAlarm($audit, ['reason' => 'manifest_missing']);

            return self::FAILURE;
        }

        $files = new FileManifest($this->base);
        $current = $files->build();

        $findings = [
            'modified' => array_keys(array_filter(
                array_intersect_key($current, $manifest),
                static fn (string $hash, string $file): bool => $hash !== $manifest[$file],
                ARRAY_FILTER_USE_BOTH,
            )),
            'added' => array_keys(array_filter(
                array_diff_key($current, $manifest),
                fn (string $file): bool => ! $this->isExpectedServerFile($file),
                ARRAY_FILTER_USE_KEY,
            )),
            'missing' => array_keys(array_diff_key($manifest, $current)),
            'suspicious' => $this->suspicious($files),
        ];

        $total = array_sum(array_map('count', $findings));

        if ($total === 0) {
            Cache::forget(self::CACHE_KEY);
            $this->info('Integritas berkas cocok dengan manifest.');

            return self::SUCCESS;
        }

        foreach ($findings as $kind => $list) {
            foreach ($list as $file) {
                $this->line("{$kind}: {$file}");
            }
        }

        // Hash isi ikut sidik jari, sehingga perubahan lanjutan pada berkas
        // yang sama diberitahukan lagi.
        $fingerprint = [];

        foreach ($findings as $kind => $list) {
            foreach ($list as $file) {
                $full = $this->base.'/'.$file;
                $fingerprint[] = $kind.':'.$file.':'.(is_file($full) ? hash_file('sha256', $full) : '-');
            }
        }

        $report = array_map(static fn (array $list): array => array_slice($list, 0, self::MAX_LISTED), $findings);
        $this->raiseAlarm($audit, [...$report, 'total' => $total], hash('sha256', implode("\n", $fingerprint)));

        return self::FAILURE;
    }

    /** Berkas yang sah ditulis hosting: tantangan AutoSSL dan log PHP. */
    private function isExpectedServerFile(string $file): bool
    {
        $name = basename($file);

        if (preg_match(self::EXECUTABLE, $name) === 1) {
            return false;
        }

        return str_starts_with($file, 'public/.well-known/') || $name === 'error_log';
    }

    /**
     * @return list<string>
     */
    private function suspicious(FileManifest $files): array
    {
        $found = [];

        foreach (['storage/app', 'storage/logs'] as $directory) {
            foreach ($files->walk($directory) as $path => $file) {
                if (preg_match(self::EXECUTABLE, $file->getFilename()) !== 1 && ! $file->isLink()) {
                    continue;
                }

                // Satu-satunya pengecualian, itu pun selama isinya sama dengan templat.
                if ($path === 'storage/app/public/.htaccess'
                    && $this->sameContent($path, 'deploy/htaccess/storage-public.htaccess')) {
                    continue;
                }

                $found[] = $path;
            }
        }

        // index.php menjalankan berkas ini pada setiap permintaan bila ada.
        $maintenance = 'storage/framework/maintenance.php';

        if (is_file($this->base.'/'.$maintenance) && ! $this->sameContent(
            $maintenance,
            'vendor/laravel/framework/src/Illuminate/Foundation/Console/stubs/maintenance-mode.stub',
        )) {
            $found[] = $maintenance;
        }

        foreach ($files->walk('bootstrap/cache') as $path => $file) {
            if (preg_match(self::BOOTSTRAP_CACHE, $path) !== 1) {
                $found[] = $path;
            }
        }

        sort($found);

        return $found;
    }

    private function sameContent(string $first, string $second): bool
    {
        $read = fn (string $file): ?string => is_file($this->base.'/'.$file)
            ? str_replace("\r\n", "\n", (string) file_get_contents($this->base.'/'.$file))
            : null;

        $content = $read($first);

        return $content !== null && $content === $read($second);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function raiseAlarm(Audit $audit, array $data, ?string $fingerprint = null): void
    {
        $fingerprint ??= hash('sha256', serialize($data));

        if (Cache::get(self::CACHE_KEY) === $fingerprint) {
            return;
        }

        try {
            $audit->record('system.integrity_alert', after: $data);
            Cache::put(self::CACHE_KEY, $fingerprint, now()->addHours(self::REPEAT_AFTER_HOURS));
        } catch (Throwable $exception) {
            // Database bisa ikut dirusak: peringatan tetap harus keluar.
            Log::critical('Peringatan integritas tidak bisa dicatat di audit.', [
                'exception' => $exception::class,
                'findings' => $data,
            ]);

            $email = (string) config('tiara.security.alert_email');

            if ($email !== '') {
                Notification::route('mail', $email)->notify(new SecurityAlert('system.integrity_alert'));
            }
        }
    }
}

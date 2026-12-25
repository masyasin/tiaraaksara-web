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
use Illuminate\Support\Str;
use Throwable;

/**
 * Cek integritas berkas (FR-033, SEC-018), dijadwalkan tiap 15 menit.
 *
 * Dua pemeriksaan: (1) berkas rilis dibandingkan dengan manifest; (2) folder
 * yang boleh ditulis server diperiksa terhadap skrip atau konfigurasi yang
 * disisipkan. `storage/framework/views` tidak diperiksa karena berisi PHP hasil
 * kompilasi Blade yang berubah terus; isi `bootstrap/cache` dibandingkan dengan
 * segel deploy (`tiara:build-manifest --cache`).
 *
 * Batas: pemeriksa, manifest, dan segel berada di server yang sama. Penyerang
 * yang bisa menulis berkas bisa mengubah ketiganya, jadi sidik manifest di log
 * deploy (di luar server) dipakai sebagai pembanding saat insiden.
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

        try {
            return $this->inspect($audit, $path);
        } catch (Throwable $exception) {
            // Pemeriksaan yang berhenti di tengah tidak boleh diam, dan tidak
            // diredam: temuan lain belum sempat dihitung.
            $this->error('Pemeriksaan integritas gagal: '.$exception->getMessage());
            $this->raiseAlarm($audit, [
                'reason' => 'check_failed',
                'error' => Str::limit($exception->getMessage(), 200),
            ], dedupe: false);

            return self::FAILURE;
        }
    }

    private function inspect(Audit $audit, string $path): int
    {
        $manifest = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($manifest) || $manifest === []) {
            $this->error("Manifest tidak ada atau rusak: {$path}");
            $this->raiseAlarm($audit, ['reason' => 'manifest_missing']);

            return self::FAILURE;
        }

        $files = new FileManifest($this->base);
        $current = $files->build();
        $unreadable = array_keys(array_merge($current, $files->cache()), FileManifest::UNREADABLE, true);

        $findings = [
            'unreadable' => $unreadable,
            'modified' => array_keys(array_filter(
                array_intersect_key($current, $manifest),
                static fn (string $hash, string $file): bool => $hash !== $manifest[$file]
                    && $hash !== FileManifest::UNREADABLE,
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
                $fingerprint[] = $kind.':'.$file.':'.(is_file($full) ? FileManifest::hashFile($full) : '-');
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

        // Folder yang diganti tautan menyajikan isi dari tempat lain, walau
        // hash-nya cocok.
        foreach ([...FileManifest::DIRECTORIES, 'bootstrap/cache', 'storage/app', 'storage/logs'] as $directory) {
            if ($this->isRedirected($directory)) {
                $found[] = $directory;
            }
        }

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

        // Berkas cache bootstrap dieksekusi PHP: nama yang wajar saja tidak cukup,
        // isinya harus sama dengan yang disegel saat deploy.
        $sealed = $this->sealedCache();

        foreach ($files->cache() as $path => $hash) {
            if (preg_match(self::BOOTSTRAP_CACHE, $path) !== 1
                || str_starts_with($hash, 'link:')
                || ($sealed[$path] ?? null) !== $hash) {
                $found[] = $path;
            }
        }

        // Bila ada, `@vite` memuat aset situs dari alamat di dalamnya.
        if (file_exists($this->base.'/public/hot')) {
            $found[] = 'public/hot';
        }

        // Di luar manifest, jadi hanya boleh berupa tautan ke berkas unggahan.
        $storage = $this->base.'/public/storage';

        if ((file_exists($storage) || is_link($storage))
            && realpath($storage) !== realpath($this->base.'/storage/app/public')) {
            $found[] = 'public/storage';
        }

        sort($found);

        return $found;
    }

    /**
     * @return array<string, mixed> kosong bila segel tidak ada atau rusak
     */
    private function sealedCache(): array
    {
        $path = $this->base.'/integrity-cache.json';
        $sealed = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($sealed) ? $sealed : [];
    }

    /** Apakah bagian terakhir path berupa tautan (symlink atau junction). */
    private function isRedirected(string $directory): bool
    {
        $path = $this->base.'/'.$directory;

        if (! file_exists($path) && ! is_link($path)) {
            return false;
        }

        $parent = realpath(dirname($path));

        return $parent === false || realpath($path) !== $parent.DIRECTORY_SEPARATOR.basename($path);
    }

    private function sameContent(string $first, string $second): bool
    {
        $read = function (string $file): ?string {
            try {
                return is_file($this->base.'/'.$file)
                    ? str_replace("\r\n", "\n", (string) file_get_contents($this->base.'/'.$file))
                    : null;
            } catch (Throwable) {
                return null;
            }
        };

        $content = $read($first);

        return $content !== null && $content === $read($second);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function raiseAlarm(Audit $audit, array $data, ?string $fingerprint = null, bool $dedupe = true): void
    {
        $fingerprint ??= hash('sha256', serialize($data));

        // Cache yang rusak hanya membuat peringatan terulang, tidak membungkamnya.
        if ($dedupe && rescue(fn (): mixed => Cache::get(self::CACHE_KEY), report: false) === $fingerprint) {
            return;
        }

        try {
            $audit->record('system.integrity_alert', after: $data);

            if ($dedupe) {
                rescue(fn (): bool => Cache::put(
                    self::CACHE_KEY,
                    $fingerprint,
                    now()->addHours(self::REPEAT_AFTER_HOURS),
                ), report: false);
            }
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

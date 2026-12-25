<?php

declare(strict_types=1);

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/*
 * Menjalankan deploy/scripts/deploy.sh sungguhan pada pohon tiruan, dengan PHP
 * diganti skrip yang mencatat argumennya. Yang dibuktikan: urutan langkah dan
 * pemulihan rilis sebelumnya, bukan perilaku artisan. Git Bash di Windows
 * menyalin alih-alih membuat symlink, sehingga tautan hanya diperiksa di Linux.
 */

/** Git Bash di Windows (bash bawaan System32 adalah WSL). */
function bashBinary(): string
{
    return PHP_OS_FAMILY === 'Windows' ? 'C:/Program Files/Git/bin/bash.exe' : 'bash';
}

/**
 * @param  list<string>  $command
 * @param  array<string, string>  $env
 */
function runBash(string $directory, array $command, array $env = []): ProcessResult
{
    return Process::path($directory)
        ->env($env)
        ->timeout(120)
        ->run([bashBinary(), ...$command]);
}

function makeArtifact(string $root, string $version): string
{
    $tree = "{$root}/build-{$version}";

    foreach ([
        'artisan' => '<?php',
        'versi' => $version,
        'public/index.php' => '<?php',
        'public/.htaccess' => "RewriteEngine On\n",
        'deploy/htaccess/storage-public.htaccess' => "Options -Indexes\n",
        'integrity-manifest.json' => "{\"versi\":\"{$version}\"}",
    ] as $path => $content) {
        File::ensureDirectoryExists(dirname("{$tree}/{$path}"));
        File::put("{$tree}/{$path}", $content);
    }

    $result = runBash($tree, ['-c', "tar -czf ../{$version}.tar.gz . && cd .. && sha256sum {$version}.tar.gz > {$version}.tar.gz.sha256"]);
    expect($result->successful())->toBeTrue($result->errorOutput());

    return "{$version}.tar.gz";
}

/** @param array<string, string> $env */
function deploy(string $root, string $artifact, array $env = []): ProcessResult
{
    return runBash($root, [base_path('deploy/scripts/deploy.sh'), "{$root}/{$artifact}"], [
        'TIARA_HOME' => "{$root}/home",
        'PHP_BIN' => "{$root}/php-tiruan",
        'CALLS' => "{$root}/calls.log",
        'SMOKE_URL' => '',
        ...$env,
    ]);
}

/** Folder server tiruan milik uji yang sedang berjalan. */
function serverRoot(): string
{
    return config()->string('tiara_uji.server');
}

beforeEach(function (): void {
    $root = str_replace('\\', '/', sys_get_temp_dir()).'/tiara-deploy-'.bin2hex(random_bytes(6));
    config(['tiara_uji.server' => $root]);
    File::ensureDirectoryExists($root.'/home/tiara-shared');
    File::put($root.'/home/tiara-shared/.env', 'APP_ENV=testing');

    File::put($root.'/php-tiruan', <<<'SH'
        #!/usr/bin/env bash
        script="$1"; shift
        release="$(dirname "$script")"
        echo "$(cat "$release/versi") $*" >> "$CALLS"
        if [ "$1" = "tiara:build-manifest" ] && [ "${2:-}" = "--cache" ]; then
            printf 'segel-%s' "$(cat "$release/versi")" > "$release/integrity-cache.json"
        fi
        if [ -n "${FAIL_ON:-}" ] && [ "$1" = "$FAIL_ON" ]; then exit 1; fi
        exit 0
        SH."\n");
    chmod($root.'/php-tiruan', 0755);

    $first = deploy($root, makeArtifact($root, 'v1'));
    expect($first->successful())->toBeTrue($first->output().$first->errorOutput());
    File::put($root.'/calls.log', '');
});

afterEach(function (): void {
    runBash(sys_get_temp_dir(), ['-c', 'rm -rf -- "$1"', '_', serverRoot()]);
});

function liveVersion(string $root): string
{
    return trim(File::get("{$root}/home/tiara/versi"));
}

it('memasang rilis baru dan menyimpan rilis sebelumnya', function (): void {
    $result = deploy(serverRoot(), makeArtifact(serverRoot(), 'v2'));

    expect($result->successful())->toBeTrue($result->output().$result->errorOutput())
        ->and(liveVersion(serverRoot()))->toBe('v2')
        ->and(trim(File::get(serverRoot().'/home/tiara-previous/versi')))->toBe('v1')
        ->and(File::get(serverRoot().'/home/tiara-shared/storage/app/public/.htaccess'))->toBe("Options -Indexes\n");

    if (PHP_OS_FAMILY !== 'Windows') {
        expect(is_link(serverRoot().'/home/tiara/storage'))->toBeTrue()
            ->and(is_link(serverRoot().'/home/tiara/.env'))->toBeTrue();
    }

    $calls = File::get(serverRoot().'/calls.log');

    expect($calls)->toContain('v1 down', 'v1 tiara:backup --only-db', 'v2 migrate --force', 'v2 optimize', 'v2 up');
    expect(strpos($calls, 'v1 tiara:backup'))->toBeLessThan(strpos($calls, 'v2 migrate'));

    // Cache bootstrap disegel setelah semua cache dibuat, sebelum situs naik.
    $seal = strpos($calls, 'v2 tiara:build-manifest --cache');

    expect($seal)->toBeGreaterThan(strpos($calls, 'v2 filament:optimize'))
        ->and($seal)->toBeLessThan(strpos($calls, 'v2 up'));

    // Log deploy berada di luar server: sidik manifest untuk dibandingkan.
    expect($result->output())->toContain(hash('sha256', '{"versi":"v2"}'), hash('sha256', 'segel-v2'));
});

it('membuang cache lama sebelum menyegel ulang rilis yang dikembalikan', function (): void {
    $cache = serverRoot().'/home/tiara/bootstrap/cache';
    File::ensureDirectoryExists($cache.'/filament/panels');
    File::put($cache.'/.gitignore', '*');
    File::put($cache.'/filament/panels/sisipan.php', '<?php system("id");');

    $result = deploy(serverRoot(), makeArtifact(serverRoot(), 'v2'), ['FAIL_ON' => 'filament:optimize']);

    expect($result->successful())->toBeFalse()
        ->and(liveVersion(serverRoot()))->toBe('v1')
        ->and(File::exists($cache.'/filament/panels/sisipan.php'))->toBeFalse()
        ->and(File::isDirectory($cache))->toBeTrue()
        ->and($result->output())->toContain(hash('sha256', 'segel-v1'));
});

it('tidak menyegel lewat tautan yang menggantikan folder cache', function (): void {
    $cache = serverRoot().'/home/tiara/bootstrap/cache';
    File::deleteDirectory($cache);
    File::ensureDirectoryExists(serverRoot().'/luar');
    File::put(serverRoot().'/luar/sisipan.php', '<?php system("id");');
    File::ensureDirectoryExists(dirname($cache));
    File::link(serverRoot().'/luar', $cache);

    expect(File::exists($cache.'/sisipan.php'))->toBeTrue();

    $result = deploy(serverRoot(), makeArtifact(serverRoot(), 'v2'), ['FAIL_ON' => 'filament:optimize']);

    // Folder diubah oleh bash: cache realpath PHP dari asersi di atas sudah basi.
    clearstatcache(true);

    expect($result->successful())->toBeFalse()
        ->and(File::isDirectory($cache))->toBeTrue()
        ->and(File::exists($cache.'/sisipan.php'))->toBeFalse($result->output().$result->errorOutput())
        ->and(realpath($cache))->toBe(realpath(dirname($cache)).DIRECTORY_SEPARATOR.'cache');
});

it('mempertahankan rilis sebelumnya bila migrasi gagal', function (): void {
    $result = deploy(serverRoot(), makeArtifact(serverRoot(), 'v2'), ['FAIL_ON' => 'migrate']);

    expect($result->successful())->toBeFalse()
        ->and(liveVersion(serverRoot()))->toBe('v1');
    expect(File::get(serverRoot().'/calls.log'))->toContain('v1 up');
    expect(File::get(serverRoot().'/calls.log'))->not->toContain('v2 optimize');
});

it('mengembalikan rilis sebelumnya bila langkah setelah pertukaran gagal', function (array $env): void {
    $result = deploy(serverRoot(), makeArtifact(serverRoot(), 'v2'), $env);

    expect($result->successful())->toBeFalse()
        ->and(liveVersion(serverRoot()))->toBe('v1')
        ->and(File::get(serverRoot().'/calls.log'))->toContain('v2 optimize', 'v1 tiara:build-manifest --cache', 'v1 up');
})->with([
    'optimize filament gagal' => [['FAIL_ON' => 'filament:optimize']],
    'smoke test gagal' => [['SMOKE_URL' => 'http://127.0.0.1:1/up']],
]);

it('tidak menurunkan situs bila artefak rusak', function (): void {
    $artifact = makeArtifact(serverRoot(), 'v2');
    File::append(serverRoot()."/{$artifact}", 'rusak');

    $result = deploy(serverRoot(), $artifact);

    expect($result->successful())->toBeFalse()
        ->and(liveVersion(serverRoot()))->toBe('v1')
        ->and(File::get(serverRoot().'/calls.log'))->toBe('');
});

it('memasang rilis pertama walau folder document root sudah dibuat cPanel', function (): void {
    File::deleteDirectory(serverRoot().'/home/tiara');
    File::deleteDirectory(serverRoot().'/home/tiara-previous');
    File::ensureDirectoryExists(serverRoot().'/home/tiara/public/cgi-bin');

    $result = deploy(serverRoot(), makeArtifact(serverRoot(), 'v2'));

    expect($result->successful())->toBeTrue($result->output().$result->errorOutput())
        ->and(liveVersion(serverRoot()))->toBe('v2');
    expect(File::get(serverRoot().'/calls.log'))->not->toContain(' down');
});

it('menyertakan aturan tambahan server ke .htaccess lalu membangun ulang manifest', function (): void {
    File::put(serverRoot().'/home/tiara-shared/htaccess-append.conf', "# handler cPanel\n");

    $result = deploy(serverRoot(), makeArtifact(serverRoot(), 'v2'));

    expect($result->successful())->toBeTrue($result->output().$result->errorOutput())
        ->and(File::get(serverRoot().'/home/tiara/public/.htaccess'))->toContain("RewriteEngine On\n", "# handler cPanel\n")
        ->and(File::get(serverRoot().'/calls.log'))->toContain('v2 tiara:build-manifest');
});

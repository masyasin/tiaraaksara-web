<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Notifications\SecurityAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

uses(RefreshDatabase::class);

/** Pohon rilis mini: cukup untuk semua lokasi yang diperiksa. */
function releaseTree(): string
{
    $base = sys_get_temp_dir().'/tiara-rilis-'.bin2hex(random_bytes(6));
    $files = [
        'artisan' => '<?php // artisan',
        'app/Models/User.php' => '<?php // user',
        'public/index.php' => '<?php // index',
        'public/.htaccess' => 'RewriteEngine On',
        'vendor/autoload.php' => '<?php // autoload',
        'vendor/laravel/framework/src/Illuminate/Foundation/Console/stubs/maintenance-mode.stub' => '<?php // maintenance',
        'bootstrap/app.php' => '<?php // app',
        'bootstrap/cache/packages.php' => '<?php return [];',
        'deploy/htaccess/storage-public.htaccess' => "Options -Indexes\nRemoveHandler .php\n",
        'storage/app/public/.htaccess' => "Options -Indexes\r\nRemoveHandler .php\r\n",
        'storage/framework/views/abc.php' => '<?php // blade terkompilasi',
    ];

    foreach ($files as $path => $content) {
        File::ensureDirectoryExists(dirname($base.'/'.$path));
        File::put($base.'/'.$path, $content);
    }

    return $base;
}

/** Folder rilis tiruan milik uji yang sedang berjalan. */
function treeRoot(): string
{
    return config()->string('tiara_uji.rilis');
}

/** @return array<string, string> */
function treeOptions(): array
{
    return ['--base' => treeRoot(), '--manifest' => treeRoot().'/integrity-manifest.json'];
}

beforeEach(function (): void {
    Notification::fake();

    $base = releaseTree();
    config(['tiara_uji.rilis' => $base, 'tiara.security.alert_email' => 'keamanan@tiara.test']);

    /** @var TestCase $this */
    $this->artisan('tiara:build-manifest', ['--base' => $base, '--output' => $base.'/integrity-manifest.json'])
        ->assertSuccessful();
    $this->artisan('tiara:build-manifest', ['--base' => $base, '--cache' => true])->assertSuccessful();
});

afterEach(function (): void {
    File::deleteDirectory(treeRoot());
});

it('lulus pada rilis yang tidak disentuh', function (): void {
    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertSuccessful();

    expect(AuditLog::query()->where('action', 'system.integrity_alert')->count())->toBe(0);
    Notification::assertNothingSent();
});

it('mengirim alert bila public/x.php disisipkan (FR-033)', function (): void {
    File::put(treeRoot().'/public/x.php', '<?php system($_GET["c"]);');

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    $log = AuditLog::query()->where('action', 'system.integrity_alert')->sole();

    expect($log->after_data['added'])->toBe(['public/x.php']);

    Notification::assertSentOnDemand(SecurityAlert::class);
});

it('mendeteksi perubahan, penghapusan, dan lokasi sisipan lain', function (string $path, ?string $content, string $kind): void {
    if ($content === null) {
        File::delete(treeRoot().'/'.$path);
    } else {
        File::ensureDirectoryExists(dirname(treeRoot().'/'.$path));
        File::put(treeRoot().'/'.$path, $content);
    }

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    expect(AuditLog::query()->where('action', 'system.integrity_alert')->sole()->after_data[$kind])
        ->toBe([$path]);
})->with([
    'kode diubah' => ['app/Models/User.php', '<?php // diubah', 'modified'],
    '.htaccess publik diubah' => ['public/.htaccess', 'AddHandler application/x-httpd-php .jpg', 'modified'],
    'vendor dihapus' => ['vendor/autoload.php', null, 'missing'],
    'PHP di storage publik' => ['storage/app/public/1/shell.php', '<?php', 'suspicious'],
    'PHTML di storage privat' => ['storage/app/private/a.phtml', '<?php', 'suspicious'],
    '.htaccess storage diganti' => ['storage/app/public/.htaccess', 'AddHandler application/x-httpd-php .jpg', 'suspicious'],
    '.user.ini di folder unggahan' => ['storage/app/public/1/.user.ini', 'auto_prepend_file=a.jpg', 'suspicious'],
    'maintenance.php diganti' => ['storage/framework/maintenance.php', '<?php system("id");', 'suspicious'],
    'PHP asing di bootstrap/cache' => ['bootstrap/cache/z.php', '<?php', 'suspicious'],
]);

it('tidak menganggap berkas wajar server sebagai sisipan', function (): void {
    foreach ([
        'public/.well-known/acme-challenge/token' => 'abc',
        'public/error_log' => 'PHP Warning',
        'storage/framework/maintenance.php' => '<?php // maintenance',
        'bootstrap/cache/config.php' => '<?php return [];',
        'bootstrap/cache/filament/panels/admin.php' => '<?php return [];',
        'storage/logs/laravel.log' => 'log',
        'storage/app/public/1/foto.webp' => 'webp',
    ] as $path => $content) {
        File::ensureDirectoryExists(dirname(treeRoot().'/'.$path));
        File::put(treeRoot().'/'.$path, $content);
    }

    // Cache bootstrap ditulis `optimize` saat deploy, lalu disegel.
    /** @var TestCase $this */
    $this->artisan('tiara:build-manifest', ['--base' => treeRoot(), '--cache' => true])->assertSuccessful();
    $this->artisan('tiara:integrity-check', treeOptions())->assertSuccessful();
});

it('mendeteksi cache bootstrap yang tidak sama dengan segel deploy', function (string $path): void {
    File::put(treeRoot().'/'.$path, '<?php system($_GET["c"]); return [];');

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    expect(AuditLog::query()->where('action', 'system.integrity_alert')->sole()->after_data['suspicious'])
        ->toBe([$path]);
})->with([
    'berkas tersegel diubah' => ['bootstrap/cache/packages.php'],
    'berkas bernama wajar muncul setelah disegel' => ['bootstrap/cache/config.php'],
]);

it('mendeteksi tautan di bootstrap/cache', function (): void {
    File::ensureDirectoryExists(treeRoot().'/luar/panels');
    File::put(treeRoot().'/luar/panels/admin.php', '<?php system("id"); return [];');
    File::link(treeRoot().'/luar', treeRoot().'/bootstrap/cache/filament');

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    $suspicious = AuditLog::query()->where('action', 'system.integrity_alert')->sole()->after_data['suspicious'];

    expect($suspicious)->not->toBeEmpty()
        ->and($suspicious[0])->toStartWith('bootstrap/cache/filament');
});

it('melaporkan berkas tak terbaca tanpa menghentikan pemeriksaan lain', function (): void {
    File::put(treeRoot().'/public/x.php', '<?php');

    // Tidak terbaca di kedua sistem: chmod di Linux, kunci wajib di Windows.
    $path = treeRoot().'/app/Models/User.php';
    $handle = fopen($path, 'r+');
    flock($handle, LOCK_EX);
    chmod($path, 0000);

    try {
        /** @var TestCase $this */
        $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();
    } finally {
        chmod($path, 0644);
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    $data = AuditLog::query()->where('action', 'system.integrity_alert')->sole()->after_data;

    expect($data['unreadable'])->toBe(['app/Models/User.php'])
        ->and($data['added'])->toBe(['public/x.php']);
    Notification::assertSentOnDemand(SecurityAlert::class);
});

it('selalu memberi peringatan bila pemeriksaannya sendiri gagal', function (): void {
    Cache::shouldReceive('forget')->andThrow(new RuntimeException('cache rusak'));
    Cache::shouldReceive('get')->never();
    Cache::shouldReceive('put')->never();

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    $alerts = AuditLog::query()->where('action', 'system.integrity_alert')->get();

    expect($alerts)->toHaveCount(2)
        ->and($alerts[0]->after_data['reason'])->toBe('check_failed');
});

it('tetap memberi peringatan walau cache peredam rusak', function (): void {
    Cache::shouldReceive('get')->andThrow(new RuntimeException('cache rusak'));
    Cache::shouldReceive('put')->andThrow(new RuntimeException('cache rusak'));
    File::put(treeRoot().'/public/x.php', '<?php');

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    expect(AuditLog::query()->where('action', 'system.integrity_alert')->sole()->after_data['added'])
        ->toBe(['public/x.php']);
});

it('mendeteksi folder yang diganti tautan walau isinya sama', function (string $folder): void {
    File::moveDirectory(treeRoot().'/'.$folder, treeRoot().'/luar');
    File::link(treeRoot().'/luar', treeRoot().'/'.$folder);

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    expect(AuditLog::query()->where('action', 'system.integrity_alert')->sole()->after_data['suspicious'])
        ->toContain($folder);
})->with(['bootstrap/cache', 'app']);

it('mendeteksi public/hot yang mengalihkan aset situs', function (): void {
    File::put(treeRoot().'/public/hot', 'https://penyerang.test');

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    expect(AuditLog::query()->where('action', 'system.integrity_alert')->sole()->after_data['suspicious'])
        ->toBe(['public/hot']);
});

it('mendeteksi public/storage yang diganti folder sungguhan', function (): void {
    File::ensureDirectoryExists(treeRoot().'/public/storage');
    File::put(treeRoot().'/public/storage/shell.php', '<?php');

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    expect(AuditLog::query()->where('action', 'system.integrity_alert')->sole()->after_data['suspicious'])
        ->toBe(['public/storage']);
});

it('menerima public/storage yang menaut ke storage/app/public', function (): void {
    File::link(treeRoot().'/storage/app/public', treeRoot().'/public/storage');

    expect(File::exists(treeRoot().'/public/storage/.htaccess'))->toBeTrue();

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertSuccessful();
});

it('tidak mengulang alert untuk temuan yang sama, tetapi mengirim lagi saat temuan berubah', function (): void {
    File::put(treeRoot().'/public/x.php', 'satu');

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    expect(AuditLog::query()->where('action', 'system.integrity_alert')->count())->toBe(1);

    File::put(treeRoot().'/public/x.php', 'dua');
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    expect(AuditLog::query()->where('action', 'system.integrity_alert')->count())->toBe(2);
});

it('menganggap manifest yang hilang sebagai peringatan', function (): void {
    File::delete(treeRoot().'/integrity-manifest.json');

    /** @var TestCase $this */
    $this->artisan('tiara:integrity-check', treeOptions())->assertFailed();

    expect(AuditLog::query()->where('action', 'system.integrity_alert')->sole()->after_data['reason'])
        ->toBe('manifest_missing');
});

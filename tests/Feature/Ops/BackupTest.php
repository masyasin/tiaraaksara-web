<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(RefreshDatabase::class);

/** Folder sumber tiruan milik uji yang sedang berjalan. */
function backupSource(): string
{
    return config()->string('tiara_uji.sumber');
}

beforeEach(function (): void {
    Storage::fake('local');

    $directory = sys_get_temp_dir().'/tiara-backup-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($directory.'/storage/app/public');
    File::put($directory.'/storage/app/public/foto.txt', 'isi-foto-asli');
    // Pemisah seragam, seperti base_path() dan storage_path() di server.
    $source = (string) realpath($directory);

    config([
        'tiara_uji.sumber' => $source,
        'tiara.security.alert_email' => null,
        'backup.backup.name' => 'tiara-uji',
        'backup.backup.source.files.include' => [$source.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'public'],
        'backup.backup.source.files.relative_path' => $source.DIRECTORY_SEPARATOR,
        'backup.backup.temporary_directory' => $source.'/tmp',
        'backup.backup.destination.disks' => ['local'],
        'backup.backup.password' => 'sandi-arsip-khusus-uji',
    ]);
});

afterEach(function (): void {
    File::deleteDirectory(backupSource());
});

it('mencadangkan database koneksi aktif dan storage/app/public, terenkripsi AES-256 (FR-032)', function (): void {
    $config = require config_path('backup.php');

    expect($config['backup']['source']['files']['include'])->toBe([storage_path('app/public')])
        ->and($config['backup']['source']['files']['relative_path'])->toBe(base_path().DIRECTORY_SEPARATOR)
        ->and($config['backup']['source']['databases'])->toBe([config('database.default')])
        ->and($config['backup']['encryption'])->toBe('aes256');
});

it('menyimpan 7 harian, 4 mingguan, dan 3 bulanan (NFR-006)', function (): void {
    $strategy = (require config_path('backup.php'))['cleanup']['default_strategy'];

    expect($strategy)->toMatchArray([
        'keep_all_backups_for_days' => 7,
        'keep_daily_backups_for_days' => 0,
        'keep_weekly_backups_for_weeks' => 4,
        'keep_monthly_backups_for_months' => 3,
        'keep_yearly_backups_for_years' => 0,
    ]);
});

it('membuang arsip lama sesuai retensi tanpa menyentuh yang baru', function (): void {
    /** @var TestCase $this */
    $this->travelTo('2026-12-25 02:00:00');

    foreach (range(0, 200) as $daysAgo) {
        Storage::disk('local')->put('tiara-uji/'.now()->subDays($daysAgo)->format('Y-m-d-H-i-s').'.zip', 'x');
    }

    $this->artisan('backup:clean')->assertSuccessful();

    $remaining = Storage::disk('local')->files('tiara-uji');

    // 8 (hari ini + 7 hari) + paling banyak 5 minggu kalender + 4 bulan kalender.
    expect(count($remaining))->toBeGreaterThanOrEqual(14)->toBeLessThanOrEqual(17);

    foreach (range(0, 7) as $daysAgo) {
        expect($remaining)->toContain('tiara-uji/'.now()->subDays($daysAgo)->format('Y-m-d-H-i-s').'.zip');
    }

    expect($remaining)->not->toContain('tiara-uji/'.now()->subDays(200)->format('Y-m-d-H-i-s').'.zip');
});

it('menghasilkan arsip yang hanya terbuka dengan kata sandi dan mencatat audit', function (): void {
    /** @var TestCase $this */
    $this->artisan('tiara:backup', ['--only-files' => true])->assertSuccessful();

    $files = Storage::disk('local')->files('tiara-uji');
    expect($files)->toHaveCount(1);

    $zip = new ZipArchive;
    expect($zip->open(Storage::disk('local')->path($files[0])))->toBeTrue();

    $names = [];

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $names[str_replace('\\', '/', (string) $zip->getNameIndex($i))] = $i;
    }

    expect(array_keys($names))->toBe(['storage/app/public/foto.txt'])
        ->and(@$zip->getFromIndex($names['storage/app/public/foto.txt']))->toBeFalse();

    $zip->setPassword('sandi-arsip-khusus-uji');
    expect($zip->getFromIndex($names['storage/app/public/foto.txt']))->toBe('isi-foto-asli');
    $zip->close();

    expect(AuditLog::query()->where('action', 'system.backup_succeeded')->count())->toBe(1);
});

it('menolak membuat arsip tanpa kata sandi enkripsi (SEC-017)', function (): void {
    config(['backup.backup.password' => null]);

    /** @var TestCase $this */
    $this->artisan('tiara:backup', ['--only-files' => true])->assertFailed();

    expect(Storage::disk('local')->allFiles())->toBe([])
        ->and(AuditLog::query()->where('action', 'system.backup_failed')->count())->toBe(1);
});

it('mencatat system.backup_failed bila tujuan tidak terjangkau', function (): void {
    config(['backup.backup.destination.disks' => ['disk-tidak-ada']]);

    /** @var TestCase $this */
    $this->artisan('tiara:backup', ['--only-files' => true])->assertFailed();

    expect(AuditLog::query()->where('action', 'system.backup_failed')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'system.backup_succeeded')->count())->toBe(0);
});

it('memperingatkan bila arsip hanya tersimpan di hosting yang sama', function (): void {
    /** @var TestCase $this */
    $this->artisan('tiara:backup', ['--only-files' => true])
        ->expectsOutputToContain('hanya tersimpan di server ini')
        ->assertSuccessful();
});

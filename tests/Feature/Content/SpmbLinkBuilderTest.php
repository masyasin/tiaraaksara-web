<?php

declare(strict_types=1);

use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\Services\SpmbLinkBuilder;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * BR-001: SpmbLinkBuilder membentuk tujuan tanpa mencatat klik (klik milik
 * T-027). `spmb.base_url`/`spmb.allowed_hosts` dibaca dari `site_settings`
 * (admin-editable via SpmbSettings), dengan config/tiara.php sebagai nilai
 * awal bila belum pernah diatur.
 */
it('memakai spmb.base_url global dengan parameter unit bila units.spmb_url kosong', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit', 'spmb_url' => null]);

    $url = app(SpmbLinkBuilder::class)->build($unit, utm: ['utm_source' => 'x']);

    expect($url)->toBe('https://spmb.tiaraaksara.sch.id/?unit=sdit&utm_source=x');
});

it('memakai base_url saja tanpa parameter unit bila tidak ada unit', function (): void {
    $url = app(SpmbLinkBuilder::class)->build(null, utm: ['utm_source' => 'x']);

    expect($url)->toBe('https://spmb.tiaraaksara.sch.id/?utm_source=x');
});

it('memakai units.spmb_url bila terisi, mengabaikan base_url global dan parameter unit', function (): void {
    $unit = Unit::factory()->create([
        'slug' => 'sdit',
        'spmb_url' => 'https://spmb.tiaraaksara.sch.id/sdit-khusus',
    ]);

    $url = app(SpmbLinkBuilder::class)->build($unit, utm: ['utm_source' => 'x']);

    expect($url)->toBe('https://spmb.tiaraaksara.sch.id/sdit-khusus?utm_source=x');
});

it('menambah utm_source dan utm_medium bawaan bila tidak ada UTM diteruskan', function (): void {
    $url = app(SpmbLinkBuilder::class)->build(null, src: 'hero');

    expect($url)->toBe('https://spmb.tiaraaksara.sch.id/?utm_source=website&utm_medium=hero');
});

it('meneruskan parameter UTM yang diberikan tanpa menambah bawaan', function (): void {
    $url = app(SpmbLinkBuilder::class)->build(null, src: 'hero', utm: [
        'utm_source' => 'instagram',
        'utm_campaign' => 'ppdb2027',
    ]);

    expect($url)->toContain('utm_source=instagram')
        ->and($url)->toContain('utm_campaign=ppdb2027')
        ->and($url)->not->toContain('utm_medium');
});

it('menggabungkan parameter unit dan UTM bawaan dalam satu query', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit', 'spmb_url' => null]);

    $url = app(SpmbLinkBuilder::class)->build($unit, src: 'nav');

    expect($url)->toBe('https://spmb.tiaraaksara.sch.id/?unit=sdit&utm_source=website&utm_medium=nav');
});

it('menolak dan mencatat audit saat host tujuan di luar allowlist', function (): void {
    $unit = Unit::factory()->create([
        'slug' => 'sdit',
        'spmb_url' => 'https://spmb-palsu.example.com/daftar',
    ]);

    $url = app(SpmbLinkBuilder::class)->build($unit);

    expect($url)->toBeNull()
        ->and(DB::table('audit_logs')->where('action', 'security.spmb_url_rejected')->count())->toBe(1);
});

it('menolak URL dengan skema bukan https', function (): void {
    $unit = Unit::factory()->create([
        'slug' => 'sdit',
        'spmb_url' => 'http://spmb.tiaraaksara.sch.id/daftar',
    ]);

    expect(app(SpmbLinkBuilder::class)->build($unit))->toBeNull();
});

// SEC-012: pada URL seperti ini `parse_url` membaca host yang diizinkan,
// sedangkan peramban membuka `evil.example`.
it('menolak URL yang hostnya dibaca berbeda oleh peramban', function (string $url): void {
    expect(app(SpmbLinkBuilder::class)->isAllowedUrl($url))->toBeFalse();
})->with([
    'backslash sebelum @' => 'https://evil.example\@spmb.tiaraaksara.sch.id/',
    'info pengguna' => 'https://evil.example@spmb.tiaraaksara.sch.id/',
    'kata sandi' => 'https://a:b@spmb.tiaraaksara.sch.id/',
    'spasi' => 'https://spmb.tiaraaksara.sch.id/ x',
    'baris baru' => "https://spmb.tiaraaksara.sch.id/\n",
    'backslash di path' => 'https://spmb.tiaraaksara.sch.id\x',
]);

it('membaca spmb.base_url dari site_settings bila sudah diatur, mengabaikan config', function (): void {
    SiteSetting::set(SiteSetting::SPMB_BASE_URL, 'https://spmb.tiaraaksara.sch.id/v2/');
    SiteSetting::set(SiteSetting::SPMB_ALLOWED_HOSTS, ['spmb.tiaraaksara.sch.id']);

    $url = app(SpmbLinkBuilder::class)->build(null, utm: ['utm_source' => 'x']);

    expect($url)->toBe('https://spmb.tiaraaksara.sch.id/v2/?utm_source=x');
});

it('menerima host yang ditambahkan lewat site_settings meski tidak ada di config', function (): void {
    SiteSetting::set(SiteSetting::SPMB_ALLOWED_HOSTS, ['spmb.tiaraaksara.sch.id', 'ppdb.tiaraaksara.sch.id']);

    $unit = Unit::factory()->create([
        'slug' => 'sdit',
        'spmb_url' => 'https://ppdb.tiaraaksara.sch.id/sdit',
    ]);

    $url = app(SpmbLinkBuilder::class)->build($unit, utm: ['utm_source' => 'x']);

    expect($url)->toBe('https://ppdb.tiaraaksara.sch.id/sdit?utm_source=x');
});

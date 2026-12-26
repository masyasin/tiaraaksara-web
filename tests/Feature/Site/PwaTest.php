<?php

declare(strict_types=1);

use App\Domain\Content\Models\SiteSetting as Setting;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
});

it('menyajikan manifest portal dengan warna malam dan ikon yang benar-benar ada', function (): void {
    /** @var TestCase $this */
    $response = $this->get('http://'.(string) config('tiara.domain').'/manifest.webmanifest');

    $response->assertOk();
    expect((string) $response->headers->get('Content-Type'))->toStartWith('application/manifest+json');

    $manifest = $response->json();
    expect($manifest)->toMatchArray([
        'name' => 'Tiara Aksara',
        'short_name' => 'Tiara Aksara',
        'start_url' => '/',
        'scope' => '/',
        'display' => 'standalone',
        'lang' => 'id',
        'theme_color' => '#0A3A5C',
    ]);

    expect(array_column($manifest['icons'], 'purpose'))->toContain('maskable');
    foreach ($manifest['icons'] as $icon) {
        $size = getimagesize(public_path($icon['src']));
        expect($size)->not->toBeFalse()
            ->and($size[0].'x'.$size[1])->toBe($icon['sizes']);
    }
});

it('memakai satu manifest yayasan untuk seluruh situs, termasuk halaman jenjang (ADR-009)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create([
        'slug' => 'sdit', 'name' => 'SDIT Tiara Aksara', 'is_active' => true, 'sort_order' => 0,
        'theme' => ['brand' => '#1D5FA8', 'deep' => '#0E2D56'],
    ]);

    $manifest = $this->get('http://'.$domain.'/manifest.webmanifest')->assertOk()->json();

    expect($manifest)->toMatchArray([
        'name' => 'Tiara Aksara',
        'start_url' => '/',
        'scope' => '/',
        'theme_color' => '#0A3A5C',
    ]);

    // Jenjang tidak lagi punya manifest sendiri.
    $this->get('http://'.$domain.'/sd/manifest.webmanifest')->assertNotFound();
});

it('halaman luring memuat alamat dan WhatsApp tanpa bergantung pada aset build, dan tidak diindeks', function (): void {
    /** @var TestCase $this */
    Setting::set(Setting::CONTACT_ADDRESS, 'Jalan Uji Luring 7, Tangerang');
    Setting::set(Setting::CONTACT_PHONE, '021 555 0101');
    Setting::set(Setting::CONTACT_WHATSAPP, '6281200011122');

    $html = (string) $this->get('http://'.(string) config('tiara.domain').'/luring')->assertOk()->getContent();

    expect($html)->toContain('Jalan Uji Luring 7, Tangerang')
        ->and($html)->toContain('021 555 0101')
        ->and($html)->toContain('https://wa.me/6281200011122')
        ->and($html)->toContain('<meta name="robots" content="noindex">')
        ->and($html)->not->toContain('/build/assets/')
        ->and($html)->toContain('<h1>Anda Sedang Luring</h1>');
});

it('halaman tidak ditemukan berjudul huruf besar-kecil (07 §7)', function (): void {
    /** @var TestCase $this */
    $this->get('http://'.(string) config('tiara.domain').'/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('<h1>Halaman Tidak Ditemukan</h1>', false);
});

it('halaman situs menautkan manifest, ikon iOS, dan warna sesuai host', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create([
        'slug' => 'sdit', 'name' => 'SDIT Tiara Aksara', 'is_active' => true, 'sort_order' => 0,
        'theme' => ['brand' => '#1D5FA8', 'deep' => '#0E2D56'],
    ]);

    foreach (['http://'.$domain.'/' => '#0A3A5C', 'http://'.$domain.'/sd' => '#0E2D56'] as $url => $color) {
        $html = (string) $this->get($url)->assertOk()->getContent();

        expect($html)->toContain('<link rel="manifest" href="/manifest.webmanifest">')
            ->and($html)->toContain('<link rel="apple-touch-icon" href="/images/pwa/apple-touch-180.png">')
            ->and($html)->toContain('<meta name="theme-color" content="'.$color.'">');
    }
});

it('halaman publik memasang favicon yayasan', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create(['slug' => 'sdit', 'name' => 'SDIT Tiara Aksara', 'is_active' => true, 'sort_order' => 0]);

    foreach (['http://'.$domain.'/', 'http://'.$domain.'/sd', 'http://'.$domain.'/halaman-yang-tidak-ada'] as $url) {
        expect((string) $this->get($url)->getContent())
            ->toContain('<link rel="icon" type="image/png" sizes="64x64" href="/images/brand/favicon-64.png">')
            ->toContain('<link rel="icon" type="image/png" sizes="192x192" href="/images/pwa/icon-192.png">');
    }

    // Peramban dan perayap juga meminta /favicon.ico langsung; berkas kosong = tanpa ikon.
    expect((string) file_get_contents(public_path('favicon.ico')))->toStartWith("\x00\x00\x01\x00");
});

it('host admin tidak bisa dipasang: tanpa manifest dan halaman luring', function (): void {
    /** @var TestCase $this */
    $admin = 'http://admin.'.(string) config('tiara.domain');

    $this->get($admin.'/manifest.webmanifest')->assertNotFound();
    $this->get($admin.'/luring')->assertNotFound();
});

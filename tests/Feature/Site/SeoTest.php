<?php

declare(strict_types=1);

use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\SiteContext;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
});

/**
 * @return list<array<string, mixed>>
 */
function jsonLdBlocksFrom(string $html): array
{
    preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $m);

    return array_map(
        static fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR),
        $m[1],
    );
}

it('merender meta SEO portal yang dirender server (FR-005)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');

    $response = $this->get('http://'.$domain.'/');
    $response->assertOk();
    $html = (string) $response->getContent();

    expect($html)->toContain('<title>')
        ->and($html)->toContain('name="description"')
        ->and($html)->toContain('rel="canonical" href="http://'.$domain.'"')
        ->and($html)->toContain('property="og:title"')
        ->and($html)->toContain('property="og:url" content="http://'.$domain.'"')
        ->and($html)->toContain('name="twitter:card"')
        ->and($html)->toContain('<noscript>');

    $blocks = jsonLdBlocksFrom($html);
    $types = array_column($blocks, '@type');

    expect($types)->toContain('EducationalOrganization');
});

it('merender meta SEO unit dengan JSON-LD School & BreadcrumbList, terlihat tanpa JS (kriteria terima T-026)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create([
        'slug' => 'sdit',
        'name' => 'SDIT Tiara Aksara',
        'short_name' => 'SDIT',
        'is_active' => true,
        'sort_order' => 0,
        'seo_title' => null,
        'seo_description' => null,
    ]);

    // `$this->get()` tidak menjalankan JS — setara `curl` tanpa JS (kriteria terima).
    $response = $this->get('http://'.$domain.'/sd');
    $response->assertOk();
    $html = (string) $response->getContent();

    expect($html)->toContain('SDIT Tiara Aksara')
        ->and($html)->toContain('rel="canonical" href="http://'.$domain.'/sd"')
        ->and($html)->toContain('property="og:url" content="http://'.$domain.'/sd"');

    $blocks = jsonLdBlocksFrom($html);
    $types = array_column($blocks, '@type');

    expect($types)->toContain('School')
        ->and($types)->toContain('BreadcrumbList');

    $school = collect($blocks)->firstWhere('@type', 'School');
    expect($school['name'])->toBe('SDIT Tiara Aksara')
        ->and($school['parentOrganization']['@type'])->toBe('EducationalOrganization');
});

it('memakai seo_title/seo_description unit bila diisi, bukan judul bangkitan', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create([
        'slug' => 'sdit',
        'is_active' => true,
        'sort_order' => 0,
        'seo_title' => 'Judul SEO Kustom SDIT',
        'seo_description' => 'Deskripsi SEO kustom SDIT.',
    ]);

    $html = (string) $this->get('http://'.$domain.'/sd')->getContent();

    expect($html)->toContain('Judul SEO Kustom SDIT')
        ->and($html)->toContain('Deskripsi SEO kustom SDIT.');
});

it('membangkitkan title/description unit otomatis bila seo_title/seo_description kosong', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create([
        'slug' => 'sdit',
        'name' => 'SDIT Tiara Aksara',
        'tagline' => 'Belajar dengan adab dan prestasi',
        'is_active' => true,
        'sort_order' => 0,
        'seo_title' => null,
        'seo_description' => null,
    ]);

    $html = (string) $this->get('http://'.$domain.'/sd')->getContent();

    expect($html)->toContain('SDIT Tiara Aksara')
        ->and($html)->toContain('Belajar dengan adab dan prestasi');
});

it('tidak membiarkan isian SEO keluar dari blok JSON-LD (XSS tersimpan)', function (): void {
    /** @var TestCase $this */
    $payload = '</script><script nonce="__TIARA_CSP_NONCE__">alert(1)</script>';
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'seo_description' => $payload]);

    $html = (string) $this->get('http://'.(string) config('tiara.domain').'/sd')->getContent();

    expect($html)->not->toContain('</script><script nonce=')
        ->and($html)->not->toContain('<script nonce="__');

    $school = collect(jsonLdBlocksFrom($html))->firstWhere('@type', 'School');
    expect($school['description'])->toBe($payload);
});

it('menyajikan satu sitemap.xml yang memuat halaman jenjang (FR-006)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);

    $response = $this->get('http://'.$domain.'/sitemap.xml');
    $response->assertOk();
    expect((string) $response->headers->get('Content-Type'))->toContain('xml')
        ->and((string) $response->getContent())->toContain('<loc>http://'.$domain.'/</loc>')
        ->and((string) $response->getContent())->toContain('<loc>http://'.$domain.'/privasi</loc>')
        ->and((string) $response->getContent())->toContain('<loc>http://'.$domain.'/sd</loc>')
        ->and((string) $response->getContent())->toContain('<loc>http://'.$domain.'/sd/berita</loc>')
        ->and((string) $response->getContent())->not->toContain('//sdit.');

    // Peta lama di subdomain dialihkan ke peta tunggal itu.
    $this->get('http://sdit.'.$domain.'/sitemap.xml')
        ->assertStatus(301)
        ->assertRedirect('http://'.$domain.'/sitemap.xml');
});

it('tidak menyisakan robots.txt statis yang menutupi rute per host', function (): void {
    expect(file_exists(public_path('robots.txt')))->toBeFalse();
});

it('memberi nonce CSP pada style halaman mandiri dan tanpa atribut style', function (string $path): void {
    /** @var TestCase $this */
    $response = $this->get('http://'.(string) config('tiara.domain').$path);
    $html = (string) $response->getContent();

    preg_match("/style-src [^;]*'nonce-([^']+)'/", (string) $response->headers->get('Content-Security-Policy'), $m);

    expect($m)->toHaveCount(2)
        ->and($html)->toContain('<style nonce="'.$m[1].'">')
        ->and($html)->not->toContain(' style="');
})->with(['/privasi', '/halaman-tidak-ada']);

it('menyajikan robots.txt normal tanpa Disallow menyeluruh', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');

    $response = $this->get('http://'.$domain.'/robots.txt');
    $response->assertOk();
    $body = (string) $response->getContent();
    $lines = array_map('rtrim', explode("\n", $body));

    expect($lines)->toContain('Disallow: /pratinjau/')
        ->and($lines)->not->toContain('Disallow: /')
        ->and($body)->toContain('Sitemap: http://'.$domain.'/sitemap.xml');
});

it('menyajikan robots.txt Disallow: / penuh di host staging (kriteria terima T-026)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    app()->detectEnvironment(fn (): string => 'staging');

    $response = $this->get('http://'.$domain.'/robots.txt');
    $response->assertOk();
    $lines = array_map('rtrim', explode("\n", (string) $response->getContent()));

    expect($lines)->toContain('Disallow: /');
});

it('menampilkan halaman 404 bermerek dengan tautan ke 6 unit (FR-010)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');

    $response = $this->get('http://'.$domain.'/halaman-tidak-ada');
    $response->assertNotFound();
    $html = (string) $response->getContent();

    expect($html)->not->toContain('Stack trace')
        ->and($html)->not->toContain('.php');

    foreach (array_keys((array) config('tiara.units')) as $slug) {
        expect($html)->toContain('href="http://'.$domain.'/'.SiteContext::pathFor($slug).'"');
    }
});

it('menampilkan halaman 500 bermerek dengan tautan ke 6 unit tanpa detail teknis (FR-010)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    $html = view('errors.500')->render();

    expect($html)->not->toContain('Stack trace')
        ->and($html)->not->toContain('Exception');

    // Dirender di luar request: skema mengikuti APP_URL, jadi yang diperiksa host dan path tujuannya.
    $linkTo = static fn (string $address): string => '#href="https?://'.preg_quote($address, '#').'"#';

    expect($html)->toMatch($linkTo($domain));

    foreach (array_keys((array) config('tiara.units')) as $slug) {
        expect($html)->toMatch($linkTo($domain.'/'.SiteContext::pathFor($slug)));
    }
});

it('menyajikan halaman privasi dari pengaturan (FR-009)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');

    SiteSetting::set(SiteSetting::PRIVACY_BODY, "Paragraf pertama.\n\nParagraf kedua.");
    SiteSetting::set(SiteSetting::PRIVACY_UPDATED_AT, '2026-01-10');

    $response = $this->get('http://'.$domain.'/privasi');
    $response->assertOk();
    $html = (string) $response->getContent();

    expect($html)->toContain('Paragraf pertama.')
        ->and($html)->toContain('Paragraf kedua.')
        ->and($html)->toContain('10 Januari 2026');
});

it('mengalihkan halaman privasi di subdomain jenjang lama ke domain utama', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);

    $this->get('http://sdit.'.$domain.'/privasi')
        ->assertStatus(301)
        ->assertRedirect('http://'.$domain.'/privasi');
});

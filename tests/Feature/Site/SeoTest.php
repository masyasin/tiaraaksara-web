<?php

declare(strict_types=1);

use App\Domain\Content\Models\SiteSetting;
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
    $response = $this->get('http://sdit.'.$domain.'/');
    $response->assertOk();
    $html = (string) $response->getContent();

    expect($html)->toContain('SDIT Tiara Aksara')
        ->and($html)->toContain('rel="canonical" href="http://sdit.'.$domain.'"')
        ->and($html)->toContain('property="og:url" content="http://sdit.'.$domain.'"');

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

    $html = (string) $this->get('http://sdit.'.$domain.'/')->getContent();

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

    $html = (string) $this->get('http://sdit.'.$domain.'/')->getContent();

    expect($html)->toContain('SDIT Tiara Aksara')
        ->and($html)->toContain('Belajar dengan adab dan prestasi');
});

it('tidak membiarkan isian SEO keluar dari blok JSON-LD (XSS tersimpan)', function (): void {
    /** @var TestCase $this */
    $payload = '</script><script nonce="__TIARA_CSP_NONCE__">alert(1)</script>';
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'seo_description' => $payload]);

    $html = (string) $this->get('http://sdit.'.(string) config('tiara.domain').'/')->getContent();

    expect($html)->not->toContain('</script><script nonce=')
        ->and($html)->not->toContain('<script nonce="__');

    $school = collect(jsonLdBlocksFrom($html))->firstWhere('@type', 'School');
    expect($school['description'])->toBe($payload);
});

it('menyajikan sitemap.xml per host (FR-006)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);

    $portal = $this->get('http://'.$domain.'/sitemap.xml');
    $portal->assertOk();
    expect((string) $portal->headers->get('Content-Type'))->toContain('xml')
        ->and((string) $portal->getContent())->toContain('<loc>http://'.$domain.'/</loc>')
        ->and((string) $portal->getContent())->toContain('<loc>http://'.$domain.'/privasi</loc>');

    $unit = $this->get('http://sdit.'.$domain.'/sitemap.xml');
    $unit->assertOk();
    expect((string) $unit->getContent())->toContain('<loc>http://sdit.'.$domain.'/</loc>')
        ->and((string) $unit->getContent())->not->toContain('http://'.$domain.'/</loc>');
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
        expect($html)->toContain('http://'.$slug.'.'.$domain);
    }
});

it('menampilkan halaman 500 bermerek dengan tautan ke 6 unit tanpa detail teknis (FR-010)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    $html = view('errors.500')->render();

    expect($html)->not->toContain('Stack trace')
        ->and($html)->not->toContain('Exception');

    // Dirender di luar request: skema mengikuti APP_URL, jadi yang diperiksa host tujuannya.
    $linkTo = static fn (string $host): string => '#href="https?://'.preg_quote($host, '#').'"#';

    expect($html)->toMatch($linkTo($domain));

    foreach (array_keys((array) config('tiara.units')) as $slug) {
        expect($html)->toMatch($linkTo($slug.'.'.$domain));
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

it('menyajikan halaman privasi yang sama di host unit', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);

    $response = $this->get('http://sdit.'.$domain.'/privasi');

    $response->assertOk();
});

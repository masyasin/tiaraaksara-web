<?php

declare(strict_types=1);

use App\Domain\Content\Models\Post;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Jenjang beralamat path di domain utama (`/sd`), bukan subdomain
 * (keputusan engineer, 26 Des 2026; 03 ADR-009).
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
});

function atApex(string $path): string
{
    return 'http://'.(string) config('tiara.domain').$path;
}

/**
 * @return array<string, mixed>
 */
function sitePayload(string $html): array
{
    preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', $html, $m);

    expect($m)->toHaveCount(2);

    return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
}

dataset('alamat jenjang', [
    'TKQ' => ['tkq', 'tkq'],
    'TKIT' => ['tkit', 'tk'],
    'SDIT' => ['sdit', 'sd'],
    'SMPIT' => ['smpit', 'smp'],
    'SMKIT' => ['smkit', 'smk'],
    'Pesantren' => ['pesantren', 'daarel-allaamah'],
]);

it('menyajikan halaman jenjang di path-nya pada domain utama', function (string $slug, string $path): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => $slug, 'is_active' => true]);

    $html = (string) $this->get(atApex('/'.$path))->assertOk()->getContent();
    $data = sitePayload($html);

    expect($data['units'])->toHaveCount(1)
        ->and($data['units'][0]['id'])->toBe($slug)
        ->and($data['units'][0]['path'])->toBe($path)
        ->and($html)->toContain('rel="canonical" href="'.atApex('/'.$path).'"');
})->with('alamat jenjang');

it('mengalihkan subdomain jenjang lama ke path-nya', function (string $slug, string $path): void {
    /** @var TestCase $this */
    $this->get('http://'.$slug.'.'.(string) config('tiara.domain').'/')
        ->assertStatus(301)
        ->assertHeader('Location', atApex('/'.$path));
})->with('alamat jenjang');

it('mengalihkan halaman dalam subdomain lama ke padanannya', function (string $old, string $new): void {
    /** @var TestCase $this */
    $this->get('http://sdit.'.(string) config('tiara.domain').$old)
        ->assertStatus(301)
        ->assertHeader('Location', atApex($new));
})->with([
    'berita' => ['/berita', '/sd/berita'],
    'detail berita' => ['/berita/juara?a=1', '/sd/berita/juara?a=1'],
    'halaman milik domain utama' => ['/privasi', '/privasi'],
    'tautan daftar' => ['/daftar?unit=sdit', '/daftar?unit=sdit'],
]);

it('tidak melayani slug internal sebagai alamat', function (): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true]);

    $this->get(atApex('/sdit'))->assertNotFound();
});

it('mengalihkan halaman jenjang nonaktif ke beranda yayasan (BR-007)', function (string $from, string $to): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => false]);

    $this->get(atApex($from))->assertStatus(301)->assertHeader('Location', atApex($to));
})->with([
    'beranda jenjang' => ['/sd?x=1', '/?x=1'],
    'berita jenjang' => ['/sd/berita', '/berita'],
]);

it('menyaring berita menurut path jenjang', function (): void {
    /** @var TestCase $this */
    $sd = Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);
    $smp = Unit::factory()->create(['slug' => 'smpit', 'is_active' => true, 'sort_order' => 1]);
    Post::factory()->published()->forUnits($sd)->create(['title' => 'Kabar SD']);
    Post::factory()->published()->forUnits($smp)->create(['title' => 'Kabar SMP']);

    foreach (['/sd/berita', '/berita/unit/sd'] as $url) {
        $data = sitePayload((string) $this->get(atApex($url))->assertOk()->getContent());

        expect(array_column($data['newsPage']['posts'], 'title'))->toBe(['Kabar SD'], $url);
    }

    $this->get(atApex('/berita/unit/sdit'))->assertNotFound();
});

// Kunci cache memakai path mentah: tiap ejaan ter-encode akan menambah satu berkas cache.
it('menolak alamat ter-encode di halaman yang disimpan di cache (05 §2.3)', function (string $path): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true]);

    $this->get(atApex($path))->assertNotFound();
})->with([
    'beranda jenjang' => ['/%73d'],
    'beranda jenjang, huruf lain' => ['/s%64'],
    'halaman domain utama' => ['/%73pmb'],
]);

it('memuat halaman jenjang aktif di satu sitemap domain utama', function (): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit', 'is_active' => true, 'sort_order' => 0]);
    Unit::factory()->create(['slug' => 'smpit', 'is_active' => false, 'sort_order' => 1]);

    $xml = (string) $this->get(atApex('/sitemap.xml'))->assertOk()->getContent();

    expect($xml)->toContain('<loc>'.atApex('/sd').'</loc>')
        ->and($xml)->toContain('<loc>'.atApex('/sd/berita').'</loc>')
        ->and($xml)->not->toContain(atApex('/smp').'<');
});

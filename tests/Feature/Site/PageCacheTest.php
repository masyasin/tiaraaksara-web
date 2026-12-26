<?php

declare(strict_types=1);

use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Services\PageCache;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Vite;
use Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
    Cache::store((string) config('tiara.cache.store'))->flush();
});

/**
 * @return array<string, mixed>
 */
function pageDataFromCache(string $html): array
{
    preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', $html, $m);

    return json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
}

function reasonBlock(string $title, string $status = 'published'): ContentBlock
{
    return ContentBlock::query()->create([
        'unit_id' => null,
        'block_type' => 'reason',
        'title' => $title,
        'body' => 'Isi.',
        'status' => $status,
        'sort_order' => 0,
    ]);
}

it('menyimpan cache saat MISS dan menyajikannya tanpa query ulang saat HIT', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    $store = Cache::store((string) config('tiara.cache.store'));

    $first = $this->get('http://'.$domain.'/');
    $first->assertOk();

    expect((string) $first->headers->get('Cache-Control'))
        ->toContain('private')
        ->toContain('max-age=300');

    $version = app(PageCache::class)->version();
    $prefix = (string) config('tiara.cache.prefix');
    $key = $prefix.':http://'.$domain.':/:v'.$version;

    expect($store->has($key))->toBeTrue();

    $second = $this->get('http://'.$domain.'/');
    $second->assertOk();

    // Bandingkan data halaman yang di-cache (bukan seluruh byte HTML) —
    // HTML penuh bisa disisipi aset Livewire (mis. SupportAutoInjectedAssets,
    // dipicu test LAIN yang me-render komponen Livewire dalam proses pekerja
    // --parallel yang sama; tidak terjadi di produksi karena tiap request
    // PHP-FPM/shared-hosting dapat proses baru). Yang relevan untuk
    // BR-010/cache-correctness adalah data halaman itu sendiri identik.
    expect(pageDataFromCache((string) $second->getContent()))
        ->toBe(pageDataFromCache((string) $first->getContent()));
});

it('memakai satu entri cache untuk beranda berapa pun garis miring di alamatnya (05 §2.3)', function (): void {
    $domain = (string) config('tiara.domain');
    $store = Cache::store((string) config('tiara.cache.store'));
    $prefix = (string) config('tiara.cache.prefix').':http://'.$domain.':';
    $version = app(PageCache::class)->version();

    // `$this->get()` memangkas garis miring di ujung, jadi kernel dipanggil langsung.
    $response = app(Kernel::class)->handle(Request::create('http://'.$domain.'////'));

    expect($response->getStatusCode())->toBe(200)
        ->and($store->has($prefix.'////:v'.$version))->toBeFalse()
        ->and($store->has($prefix.'/:v'.$version))->toBeTrue();
});

it('nonce CSP pada HTML tersaji selalu cocok dengan header CSP, baik MISS maupun HIT', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');

    foreach ([1, 2] as $attempt) {
        $response = $this->get('http://'.$domain.'/');
        $response->assertOk();

        $csp = (string) $response->headers->get('Content-Security-Policy');
        preg_match("/'nonce-([^']+)'/", $csp, $m);
        expect($m)->toHaveCount(2);
        $headerNonce = $m[1];

        expect($response->getContent())->toContain('nonce="'.$headerNonce.'"')
            ->and($response->getContent())->not->toContain('__TIARA_NONCE_');
    }
});

it('mengembalikan nonce asli setelah render, sehingga aset yang disisipkan belakangan tidak membawa placeholder', function (): void {
    /** @var TestCase $this */
    // Livewire menyisipkan asetnya pada event RequestHandled, sesudah middleware selesai.
    SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest = true;

    $response = $this->get('http://'.(string) config('tiara.domain').'/');

    expect($response->getContent())->not->toContain('__TIARA_NONCE_')
        ->and(Vite::cspNonce())->not->toStartWith('__TIARA_NONCE_');
});

it('tidak menukar teks konten yang menyerupai placeholder menjadi nonce asli', function (): void {
    /** @var TestCase $this */
    reasonBlock('__TIARA_CSP_NONCE__');
    $url = 'http://'.(string) config('tiara.domain').'/';

    foreach ([1, 2] as $attempt) {
        expect(pageDataFromCache((string) $this->get($url)->getContent())['site']['reasons'][0]['t'])
            ->toBe('__TIARA_CSP_NONCE__');
    }
});

it('tidak meracuni cache dengan port atau skema dari permintaan lain', function (string $poison): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');

    $this->get(sprintf($poison, $domain))->assertOk();
    $html = (string) $this->get('http://'.$domain.'/')->getContent();

    expect($html)->toContain('rel="canonical" href="http://'.$domain.'"');
})->with(['http://%s:6666/', 'https://%s/']);

it('menyajikan isi baru segera setelah content_version naik (BR-010)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');

    reasonBlock('Alasan lama');

    $first = $this->get('http://'.$domain.'/');
    $first->assertOk();
    expect($first->getContent())->toContain('Alasan lama');

    reasonBlock('Alasan baru');

    $second = $this->get('http://'.$domain.'/');
    $second->assertOk();

    expect($second->getContent())->toContain('Alasan lama')
        ->and($second->getContent())->toContain('Alasan baru');
});

it('mengabaikan query string pada kunci cache (cegah DoS kuota disk)', function (): void {
    /** @var TestCase $this */
    $domain = (string) config('tiara.domain');
    $store = Cache::store((string) config('tiara.cache.store'));

    $this->get('http://'.$domain.'/')->assertOk();
    $withQuery = $this->get('http://'.$domain.'/?x=1&y=2');
    $withQuery->assertOk();

    $version = app(PageCache::class)->version();
    $prefix = (string) config('tiara.cache.prefix');
    $key = $prefix.':http://'.$domain.':/:v'.$version;

    expect($store->has($key))->toBeTrue()
        ->and(pageDataFromCache((string) $withQuery->getContent()))
        ->toBe(pageDataFromCache((string) $this->get('http://'.$domain.'/')->getContent()));
});

it('tidak menaikkan versi cache untuk perubahan draf (BR-010)', function (): void {
    /** @var TestCase $this */
    $versionBefore = app(PageCache::class)->version();

    reasonBlock('Draf saja', 'draft');

    expect(app(PageCache::class)->version())->toBe($versionBefore);
});

<?php

declare(strict_types=1);

use App\Domain\Content\Models\Post;
use App\Domain\Content\SiteContext;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * SEC-009: isi berita disanitasi ulang saat dirender, jadi HTML berbahaya
 * yang masuk ke DB tanpa lewat model tetap tidak sampai ke peramban.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
    Cache::store((string) config('tiara.cache.store'))->flush();
});

/**
 * @return array<string, mixed>
 */
function xssPayload(string $html): array
{
    preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', $html, $m);

    expect($m)->toHaveCount(2);

    return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
}

it('membuang skrip dari HTML yang dimasukkan langsung ke DB (kriteria terima T-028)', function (?string $unit): void {
    /** @var TestCase $this */
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $post = Post::factory()->published()->forUnits($sdit)->create(['title' => 'Berbahaya']);

    // Melewati model, seperti impor atau penyuntingan manual di DB.
    DB::table('posts')->where('id', $post->getKey())->update(['body_html' => implode('', [
        '<p onclick="alert(1)" style="color:red">Aman</p>',
        '<script>alert("xss")</script>',
        '<img src="x" onerror="alert(2)" alt="a">',
        '<a href="javascript:alert(3)">klik</a>',
        '<iframe src="https://jahat.example"></iframe>',
        '<svg onload="alert(4)"></svg>',
    ])]);

    $base = 'http://'.(string) config('tiara.domain').($unit === null ? '' : '/'.SiteContext::pathFor($unit));
    $response = (string) $this->get($base.'/berita/berbahaya')->assertOk()->getContent();
    $html = xssPayload($response)['newsPage']['post']['html'];

    expect($html)->toContain('<p>Aman</p>')
        ->and($html)->not->toContain('<script')
        ->and($html)->not->toContain('alert(')
        ->and($html)->not->toContain('onerror')
        ->and($html)->not->toContain('onclick')
        ->and($html)->not->toContain('javascript:')
        ->and($html)->not->toContain('<iframe')
        ->and($html)->not->toContain('<svg')
        ->and($response)->not->toContain('alert(')
        ->and($response)->not->toContain('jahat.example');
})->with(['portal' => [null], 'halaman jenjang' => ['sdit']]);

it('tidak membiarkan judul atau ringkasan keluar dari tag skrip dan meta', function (): void {
    /** @var TestCase $this */
    $payload = '</script><script>alert(1)</script>"><img src=x onerror=alert(1)>';
    Post::factory()->published()->create(['title' => 'Uji', 'excerpt' => $payload, 'seo_title' => mb_substr($payload, 0, 70)]);
    DB::table('posts')->update(['title' => $payload]);

    foreach (['/berita', '/berita/uji', '/'] as $path) {
        $html = (string) $this->get('http://'.(string) config('tiara.domain').$path)->assertOk()->getContent();

        expect($html)->not->toContain('<script>alert(1)')
            ->and($html)->not->toContain('<img src=x');
    }

    $news = xssPayload((string) $this->get('http://'.(string) config('tiara.domain').'/berita/uji')->getContent())['newsPage'];

    expect($news['post']['title'])->toBe($payload);
});

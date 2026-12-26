<?php

declare(strict_types=1);

use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\Post;
use App\Domain\Content\SiteContext;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * FR-004 (T-028): daftar & detail berita di portal dan tiap halaman jenjang.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
    Cache::store((string) config('tiara.cache.store'))->flush();
    Storage::fake('public');
});

function newsUrl(string $path, ?string $unit = null): string
{
    $prefix = $unit === null ? '' : '/'.SiteContext::pathFor($unit);

    // Beranda jenjang adalah `/sd`, bukan `/sd/`.
    return 'http://'.(string) config('tiara.domain').$prefix.($unit !== null && $path === '/' ? '' : $path);
}

function newsUnit(string $slug, int $order = 0, bool $active = true): Unit
{
    return Unit::factory()->create([
        'slug' => $slug,
        'short_name' => strtoupper($slug),
        'name' => strtoupper($slug).' Tiara Aksara',
        'is_active' => $active,
        'sort_order' => $order,
    ]);
}

/**
 * Berita terbit `$hoursAgo` jam yang lalu; tanpa unit = berita yayasan.
 */
function newsPost(string $title, int $hoursAgo = 1, Unit ...$units): Post
{
    $factory = Post::factory()->published(now()->subHours($hoursAgo));

    return ($units === [] ? $factory : $factory->forUnits(...$units))->create(['title' => $title]);
}

/**
 * @return array<string, mixed>
 */
function newsPayload(string $html): array
{
    preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', $html, $m);

    expect($m)->toHaveCount(2);

    return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
}

/**
 * @return array<string, array<string, mixed>>
 */
function newsJsonLd(string $html): array
{
    preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $m);

    return collect($m[1])
        ->map(static fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR))
        ->keyBy('@type')
        ->all();
}

/**
 * @return list<string>
 */
function newsTitles(string $html): array
{
    return array_column(newsPayload($html)['newsPage']['posts'], 'title');
}

it('menyajikan daftar berita tayang saja, terbaru dulu', function (): void {
    /** @var TestCase $this */
    $sdit = newsUnit('sdit');
    $closed = newsUnit('smpit', 1, active: false);

    newsPost('Lama', 5);
    newsPost('Baru', 1, $sdit);
    Post::factory()->create(['title' => 'Draf']);
    Post::factory()->published(now()->addDay())->create(['title' => 'Belum waktunya']);
    Post::factory()->scheduledAt(now()->addDay())->create(['title' => 'Terjadwal']);
    newsPost('Terhapus', 2)->delete();
    newsPost('Unit nonaktif', 2, $closed);

    $response = $this->get(newsUrl('/berita'))->assertOk();
    $news = newsPayload((string) $response->getContent())['newsPage'];

    expect(array_column($news['posts'], 'title'))->toBe(['Baru', 'Lama'])
        ->and($news['view'])->toBe('index')
        ->and($news['meta'])->toBe(['page' => 1, 'lastPage' => 1, 'total' => 2])
        ->and($news['filter'])->toBe(['unit' => null])
        ->and(array_keys($news['posts'][0]))->toBe(['slug', 'title', 'excerpt', 'unit', 'publishedAt', 'dateLabel', 'image'])
        ->and($news['posts'][0]['slug'])->toBe('baru')
        ->and($news['posts'][0]['unit'])->toBe('sdit')
        ->and($news['posts'][1]['unit'])->toBeNull();
});

it('menampilkan tanggal terbit dalam WIB', function (): void {
    /** @var TestCase $this */
    $this->travelTo('2026-03-10 00:00:00');
    Post::factory()->published(now()->parse('2026-03-09 18:30:00', 'UTC'))->create(['title' => 'Malam']);

    $post = newsPayload((string) $this->get(newsUrl('/berita'))->getContent())['newsPage']['posts'][0];

    expect($post['dateLabel'])->toBe('10 Maret 2026')
        ->and($post['publishedAt'])->toBe('2026-03-10T01:30:00+07:00');
});

it('hanya memuat berita jenjang itu di halaman jenjang (kriteria terima T-028)', function (): void {
    /** @var TestCase $this */
    $sdit = newsUnit('sdit');
    $tkit = newsUnit('tkit', 1);

    newsPost('Berita SDIT', 1, $sdit);
    newsPost('Berita TKIT', 2, $tkit);
    newsPost('Berita gabungan', 3, $tkit, $sdit);
    newsPost('Berita yayasan', 4);

    $response = $this->get(newsUrl('/berita', 'sdit'))->assertOk();
    $news = newsPayload((string) $response->getContent())['newsPage'];

    expect(array_column($news['posts'], 'title'))->toBe(['Berita SDIT', 'Berita gabungan'])
        ->and(array_column($news['posts'], 'unit'))->toBe(['sdit', 'sdit'])
        ->and($news['filter'])->toBe(['unit' => 'sdit']);
});

it('membagi daftar 12 per halaman lewat segmen URL', function (): void {
    foreach (range(1, 13) as $i) {
        newsPost("Berita $i", $i);
    }

    /** @var TestCase $this */
    $first = newsPayload((string) $this->get(newsUrl('/berita'))->getContent())['newsPage'];
    $second = newsPayload((string) $this->get(newsUrl('/berita/halaman/2'))->assertOk()->getContent())['newsPage'];

    expect($first['posts'])->toHaveCount(12)
        ->and($first['meta'])->toBe(['page' => 1, 'lastPage' => 2, 'total' => 13])
        ->and(array_column($second['posts'], 'title'))->toBe(['Berita 13'])
        ->and($second['meta']['page'])->toBe(2);
});

it('menjaga satu alamat per halaman daftar', function (): void {
    /** @var TestCase $this */
    newsUnit('sdit');
    newsPost('Satu');

    $this->get(newsUrl('/berita/halaman/1'))->assertStatus(301)->assertRedirect(newsUrl('/berita'));
    $this->get(newsUrl('/berita/halaman/1', 'sdit'))->assertStatus(301)->assertRedirect(newsUrl('/berita', 'sdit'));
    $this->get(newsUrl('/berita/unit/sd/halaman/1'))->assertStatus(301)->assertRedirect(newsUrl('/berita/unit/sd'));
    $this->get(newsUrl('/berita/halaman/2'))->assertNotFound();
    $this->get(newsUrl('/berita/halaman/0'))->assertNotFound();
});

it('menyajikan daftar kosong, bukan 404, saat belum ada berita', function (): void {
    /** @var TestCase $this */
    $news = newsPayload((string) $this->get(newsUrl('/berita'))->assertOk()->getContent())['newsPage'];

    expect($news['posts'])->toBe([])->and($news['meta'])->toBe(['page' => 1, 'lastPage' => 1, 'total' => 0]);
});

it('menyaring per jenjang di portal lewat segmen URL', function (): void {
    /** @var TestCase $this */
    $sdit = newsUnit('sdit');
    $tkit = newsUnit('tkit', 1);
    foreach (range(1, 13) as $i) {
        newsPost("SDIT $i", $i, $sdit);
    }
    newsPost('TKIT', 1, $tkit);

    $first = newsPayload((string) $this->get(newsUrl('/berita/unit/sd'))->assertOk()->getContent())['newsPage'];
    $second = newsPayload((string) $this->get(newsUrl('/berita/unit/sd/halaman/2'))->assertOk()->getContent())['newsPage'];

    expect($first['filter'])->toBe(['unit' => 'sdit'])
        ->and($first['meta'])->toBe(['page' => 1, 'lastPage' => 2, 'total' => 13])
        ->and(array_column($second['posts'], 'title'))->toBe(['SDIT 13']);
});

it('menolak saringan yang tidak sah', function (): void {
    /** @var TestCase $this */
    newsUnit('sdit');
    newsUnit('smpit', 1, active: false);

    $this->get(newsUrl('/berita/unit/smp'))->assertNotFound();
    $this->get(newsUrl('/berita/unit/ngawur'))->assertNotFound();
    $this->get(newsUrl('/berita/unit/sd', 'sdit'))->assertNotFound();
});

it('menyajikan detail berita beserta tiga berita terkait', function (): void {
    /** @var TestCase $this */
    $sdit = newsUnit('sdit');
    $tkit = newsUnit('tkit', 1);

    $post = Post::factory()->published(now()->subHours(10))->forUnits($sdit)->create([
        'title' => 'Lomba Sains',
        'excerpt' => 'Ringkasan lomba.',
        'body_html' => '<p>Isi <strong>lomba</strong>.</p>',
    ]);
    newsPost('Terkait lama', 20, $sdit);
    newsPost('Lain terbaru', 1, $tkit);
    newsPost('Lain kedua', 2);
    newsPost('Lain ketiga', 3);
    foreach (range(4, 8) as $hours) {
        newsPost("Lain $hours", $hours);
    }
    Post::factory()->forUnits($sdit)->create(['title' => 'Draf SDIT']);

    $response = $this->get(newsUrl('/berita/lomba-sains'))->assertOk();
    $news = newsPayload((string) $response->getContent())['newsPage'];

    expect($news['view'])->toBe('show')
        ->and(array_keys($news['post']))->toBe(['slug', 'title', 'excerpt', 'unit', 'publishedAt', 'dateLabel', 'image', 'units', 'html'])
        ->and($news['post']['slug'])->toBe($post->slug)
        ->and($news['post']['units'])->toBe(['sdit'])
        ->and($news['post']['html'])->toBe('<p>Isi <strong>lomba</strong>.</p>')
        ->and(array_column($news['related'], 'title'))->toBe(['Terkait lama', 'Lain terbaru', 'Lain kedua'])
        // Kolom samping: lima terbaru yang belum tampil di halaman ini.
        ->and(array_column($news['latest'], 'title'))->toBe(['Lain ketiga', 'Lain 4', 'Lain 5', 'Lain 6', 'Lain 7']);
});

it('membatasi berita terkait pada jenjang itu di halaman jenjang', function (): void {
    /** @var TestCase $this */
    $sdit = newsUnit('sdit');
    $tkit = newsUnit('tkit', 1);
    newsPost('Utama', 1, $sdit);
    newsPost('SDIT lain', 2, $sdit);
    newsPost('TKIT', 1, $tkit);
    newsPost('Yayasan', 1);

    $news = newsPayload((string) $this->get(newsUrl('/berita/utama', 'sdit'))->assertOk()->getContent())['newsPage'];

    expect(array_column($news['related'], 'title'))->toBe(['SDIT lain'])
        ->and($news['latest'])->toBe([]);
});

it('menjawab 404 untuk berita yang belum tayang atau tidak ada', function (Closure $make): void {
    /** @var TestCase $this */
    $post = $make();

    $this->get(newsUrl('/berita/'.($post instanceof Post ? $post->slug : (string) $post)))->assertNotFound();
})->with([
    'draf' => [fn () => Post::factory()->create()],
    'terjadwal' => [fn () => Post::factory()->scheduledAt(now()->addDay())->create()],
    'terbit tetapi belum waktunya' => [fn () => Post::factory()->published(now()->addDay())->create()],
    'arsip' => [fn () => Post::factory()->create(['status' => 'archived'])],
    'terhapus' => [fn () => tap(Post::factory()->published()->create())->delete()],
    'hanya unit nonaktif' => [fn () => newsPost('Tutup', 1, newsUnit('smpit', 1, active: false))],
    'tidak ada' => [fn () => 'tidak-ada'],
]);

it('menjawab 404 untuk berita di luar unit pada halaman jenjang', function (): void {
    /** @var TestCase $this */
    newsUnit('sdit');
    $tkit = newsUnit('tkit', 1);
    newsPost('Milik TKIT', 1, $tkit);
    newsPost('Milik yayasan', 1);

    $this->get(newsUrl('/berita/milik-tkit', 'sdit'))->assertNotFound();
    $this->get(newsUrl('/berita/milik-yayasan', 'sdit'))->assertNotFound();
    $this->get(newsUrl('/berita/milik-tkit', 'tkit'))->assertOk();
    $this->get(newsUrl('/berita/milik-tkit'))->assertOk();
});

it('tidak membuat entri cache untuk variasi alamat ber-percent-encoding', function (): void {
    /** @var TestCase $this */
    newsPost('Halo');

    $this->get(newsUrl('/berita/h%61lo'))->assertNotFound();
    $this->get(newsUrl('/%62erita'))->assertNotFound();
});

it('mengalihkan unit nonaktif ke portal dengan path tetap (BR-007)', function (): void {
    /** @var TestCase $this */
    newsUnit('sdit', active: false);

    foreach (['/berita', '/berita/halaman/2', '/berita/apa-saja'] as $path) {
        $this->get(newsUrl($path, 'sdit'))->assertStatus(301)->assertRedirect(newsUrl($path));
    }
});

it('mengalihkan slug lama, juga dari halaman jenjang (BR-011)', function (): void {
    /** @var TestCase $this */
    $sdit = newsUnit('sdit');
    $post = newsPost('Judul lama', 1, $sdit);
    $post->update(['slug' => 'judul-baru']);

    $this->get(newsUrl('/berita/judul-lama'))->assertStatus(301)->assertRedirect('/berita/judul-baru');
    $this->get(newsUrl('/berita/judul-lama', 'sdit'))->assertStatus(301)->assertRedirect(newsUrl('/berita/judul-baru'));
});

it('menyajikan isi terbaru sesudah content_version naik (BR-010)', function (): void {
    /** @var TestCase $this */
    $post = newsPost('Pertama', 5);
    expect(newsTitles((string) $this->get(newsUrl('/berita'))->getContent()))->toBe(['Pertama']);

    newsPost('Kedua', 1);
    expect(newsTitles((string) $this->get(newsUrl('/berita'))->getContent()))->toBe(['Kedua', 'Pertama']);

    $this->get(newsUrl('/berita/pertama'))->assertOk();
    $post->update(['status' => 'archived']);
    $this->get(newsUrl('/berita/pertama'))->assertNotFound();
});

it('merender meta & JSON-LD NewsArticle di server, canonical ke domain utama', function (): void {
    /** @var TestCase $this */
    $sdit = newsUnit('sdit');
    $post = Post::factory()->published(now()->subDay())->forUnits($sdit)->create([
        'title' => 'Wisuda Tahfidz',
        'excerpt' => 'Ringkasan wisuda.',
    ]);
    $file = UploadedFile::fake()->image('foto.jpg', 200, 100);
    $post->storeValidatedPhoto($file, MediaCollection::POST_COVER, app(MediaValidator::class)->inspect($file, MediaCollection::POST_COVER), 'Sampul', false);

    $canonical = newsUrl('/berita/wisuda-tahfidz');

    foreach ([$canonical, newsUrl('/berita/wisuda-tahfidz', 'sdit')] as $url) {
        $html = (string) $this->get($url)->assertOk()->getContent();
        $blocks = newsJsonLd($html);
        $article = $blocks['NewsArticle'];

        expect($html)->toContain('<title>Wisuda Tahfidz — ')
            ->and($html)->toContain('name="description" content="Ringkasan wisuda."')
            ->and($html)->toContain('rel="canonical" href="'.$canonical.'"')
            ->and($html)->toContain('property="og:type" content="article"')
            ->and($article['headline'])->toBe('Wisuda Tahfidz')
            ->and($article['description'])->toBe('Ringkasan wisuda.')
            ->and($article['mainEntityOfPage'])->toBe($canonical)
            ->and($article['datePublished'])->toBe($post->published_at?->setTimezone('Asia/Jakarta')->toIso8601String())
            ->and($article['dateModified'] >= $article['datePublished'])->toBeTrue()
            ->and($article['image'][0])->toStartWith(newsUrl('/storage/'))
            ->and($html)->toContain('property="og:image" content="'.$article['image'][0].'"')
            ->and($article['publisher']['@type'])->toBe('Organization')
            ->and($blocks['BreadcrumbList']['itemListElement'])->toHaveCount(3);
    }
});

it('memakai seo_title dan seo_description berita bila diisi', function (): void {
    /** @var TestCase $this */
    Post::factory()->published()->create(['title' => 'Asli', 'seo_title' => 'Judul SEO', 'seo_description' => 'Deskripsi SEO.']);

    $html = (string) $this->get(newsUrl('/berita/asli'))->getContent();

    expect($html)->toContain('<title>Judul SEO</title>')
        ->and($html)->toContain('content="Deskripsi SEO."')
        ->and(newsJsonLd($html)['NewsArticle']['headline'])->toBe('Asli');
});

it('memberi tiap halaman daftar canonical dan judulnya sendiri', function (): void {
    /** @var TestCase $this */
    $sdit = newsUnit('sdit');
    foreach (range(1, 13) as $i) {
        newsPost("Berita $i", $i, $sdit);
    }

    $cases = [
        newsUrl('/berita') => '<title>Berita — ',
        newsUrl('/berita/halaman/2') => '<title>Berita — Halaman 2 — ',
        newsUrl('/berita/unit/sd') => '<title>Berita SDIT Tiara Aksara — ',
        newsUrl('/berita', 'sdit') => '<title>Berita SDIT Tiara Aksara — ',
        newsUrl('/berita/halaman/2', 'sdit') => '<title>Berita SDIT Tiara Aksara — Halaman 2 — ',
    ];

    foreach ($cases as $url => $title) {
        $html = (string) $this->get($url)->assertOk()->getContent();

        expect($html)->toContain($title)
            ->and($html)->toContain('rel="canonical" href="'.$url.'"')
            ->and(newsJsonLd($html))->toHaveKey('BreadcrumbList');
    }
});

it('mendaftarkan berita di sitemap tanpa yang belum tayang', function (): void {
    /** @var TestCase $this */
    $sdit = newsUnit('sdit');
    newsPost('Tayang', 1, $sdit);
    Post::factory()->create(['title' => 'Draf']);
    Post::factory()->published(now()->addDay())->create(['title' => 'Nanti']);

    $sitemap = (string) $this->get(newsUrl('/sitemap.xml'))->assertOk()->getContent();

    expect(simplexml_load_string($sitemap))->not->toBeFalse()
        ->and($sitemap)->toContain('<loc>'.newsUrl('/berita').'</loc>')
        ->and($sitemap)->toContain('<loc>'.newsUrl('/berita/tayang').'</loc><lastmod>')
        ->and($sitemap)->not->toContain('/berita/draf')
        ->and($sitemap)->not->toContain('/berita/nanti')
        // Canonical detail ada di alamat tanpa jenjang: dari jenjang hanya daftarnya yang dimuat.
        ->and($sitemap)->toContain('<loc>'.newsUrl('/berita', 'sdit').'</loc>')
        ->and($sitemap)->not->toContain(newsUrl('/berita/tayang', 'sdit'));
});

it('membawa slug di teaser beranda dan hanya berita jenjang di halaman unit', function (): void {
    /** @var TestCase $this */
    $sdit = newsUnit('sdit');
    $tkit = newsUnit('tkit', 1);
    newsPost('Untuk TKIT', 1, $tkit);
    newsPost('Gabungan', 2, $tkit, $sdit);
    newsPost('Yayasan', 3);

    $portal = newsPayload((string) $this->get(newsUrl('/'))->assertOk()->getContent());
    $unit = newsPayload((string) $this->get(newsUrl('/', 'sdit'))->assertOk()->getContent());

    expect(array_column($portal['site']['news'], 'slug'))->toBe(['untuk-tkit', 'gabungan', 'yayasan'])
        ->and(array_column($unit['site']['news'], 'slug'))->toBe(['gabungan'])
        ->and(array_column($unit['site']['news'], 'unit'))->toBe(['sdit'])
        ->and($portal)->not->toHaveKey('newsPage');
});

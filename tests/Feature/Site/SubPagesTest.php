<?php

declare(strict_types=1);

use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\Achievement;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Event;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\SiteContext;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
    Cache::store((string) config('tiara.cache.store'))->flush();
    Storage::fake('public');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function subFoto(Album|Facility|Page $owner, string $collection, string $alt = 'Foto uji'): void
{
    $file = UploadedFile::fake()->image('foto.jpg', 200, 100);
    $owner->storeValidatedPhoto($file, $collection, app(MediaValidator::class)->inspect($file, $collection), $alt);
}

function subUrl(string $path, ?string $unit = null): string
{
    $prefix = $unit === null ? '' : '/'.SiteContext::pathFor($unit);

    // Beranda jenjang adalah `/sd`, bukan `/sd/`.
    return 'http://'.config('tiara.domain').$prefix.($unit !== null && $path === '/' ? '' : $path);
}

/**
 * @param  TestResponse<Response>  $response
 * @return array<string, mixed>
 */
function subData(TestResponse $response): array
{
    preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', (string) $response->getContent(), $m);

    expect($m)->toHaveCount(2);

    return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
}

it('menyajikan /profil: isi halaman, foto sampul, dan staf yayasan', function (): void {
    /** @var TestCase $this */
    $unit = Unit::factory()->create(['slug' => 'sdit']);
    $page = Page::factory()->published()->system()->create([
        'slug' => 'profil',
        'title' => 'Profil yayasan',
        'lead' => 'Pembuka profil.',
        'body_html' => '<h2>Visi</h2><p>Berakhlak mulia.</p>',
    ]);
    subFoto($page, MediaCollection::PAGE_COVER, 'Gedung yayasan');
    Staff::factory()->published()->create(['name' => 'Staf Yayasan', 'position' => 'Bendahara']);
    Staff::factory()->published()->forUnits($unit)->create(['name' => 'Guru SDIT']);
    Staff::factory()->create(['name' => 'Staf draf']);

    $response = $this->get(subUrl('/profil'))->assertOk();
    $view = subData($response)['page'];

    expect($view)->toMatchArray(['view' => 'profile', 'title' => 'Profil yayasan', 'lead' => 'Pembuka profil.', 'html' => '<h2>Visi</h2><p>Berakhlak mulia.</p>'])
        ->and($view['image']['alt'])->toBe('Gedung yayasan')
        ->and(array_column($view['staff'], 'name'))->toBe(['Staf Yayasan'])
        ->and((string) $response->getContent())->toContain('<link rel="canonical" href="'.subUrl('/profil').'">');
});

it('menyanitasi body_html lagi saat dirender', function (): void {
    /** @var TestCase $this */
    $page = Page::factory()->published()->system()->create(['slug' => 'kurikulum', 'title' => 'Kurikulum']);
    // Lewat query builder: meniru baris yang tidak melalui penyimpanan model.
    DB::table('pages')->where('id', $page->getKey())->update(['body_html' => '<p>Aman</p><script>alert(1)</script><img src=x onerror=alert(1)>']);

    $view = subData($this->get(subUrl('/kurikulum'))->assertOk())['page'];

    expect($view['view'])->toBe('text')
        ->and($view['html'])->toContain('<p>Aman</p>')
        ->and($view['html'])->not->toContain('script')
        ->and($view['html'])->not->toContain('onerror');
});

it('menjawab 404 untuk halaman draf atau tidak ada', function (string $path): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit']);
    Page::factory()->system()->create(['slug' => 'ambulans', 'title' => 'Ambulans']);
    Page::factory()->create(['slug' => 'rahasia', 'title' => 'Rahasia']);

    $this->get(subUrl($path))->assertNotFound();
})->with(['/ambulans', '/profil', '/halaman/rahasia', '/halaman/tidak-ada', '/fasilitas/tidak-ada', '/galeri/tidak-ada']);

it('hanya ada di domain utama', function (string $path): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit']);
    Page::factory()->published()->system()->create(['slug' => 'profil', 'title' => 'Profil']);

    $this->get(subUrl($path, 'sdit'))->assertNotFound();
})->with(['/profil', '/fasilitas', '/prestasi', '/galeri', '/agenda', '/unduhan']);

it('menyajikan halaman tambahan, dan mengalihkan 301 halaman bawaan ke alamat pendeknya', function (): void {
    /** @var TestCase $this */
    Page::factory()->published()->create(['slug' => 'tata-tertib', 'title' => 'Tata tertib']);
    Page::factory()->published()->system()->create(['slug' => 'profil', 'title' => 'Profil']);

    expect(subData($this->get(subUrl('/halaman/tata-tertib'))->assertOk())['page'])
        ->toMatchArray(['view' => 'text', 'slug' => 'tata-tertib', 'title' => 'Tata tertib']);

    $this->get(subUrl('/halaman/profil'))->assertStatus(301)->assertRedirect(subUrl('/profil'));
});

it('menyajikan daftar dan detail fasilitas terbit beserta galerinya', function (): void {
    /** @var TestCase $this */
    $unit = Unit::factory()->create(['slug' => 'sdit']);
    $mushola = Facility::query()->create(['name' => 'Mushola', 'description' => 'Tempat ibadah.', 'status' => 'published', 'is_featured' => false]);
    $mushola->units()->attach($unit->getKey(), ['sort_order' => 0]);
    subFoto($mushola, MediaCollection::FACILITY_PHOTO, 'Sampul mushola');
    subFoto($mushola, MediaCollection::FACILITY_GALLERY, 'Dalam mushola');
    Facility::query()->create(['name' => 'Gudang draf', 'status' => 'draft']);

    $list = subData($this->get(subUrl('/fasilitas'))->assertOk())['page'];

    expect($list['view'])->toBe('facilities')
        ->and(array_column($list['items'], 'name'))->toBe(['Mushola'])
        ->and($list['items'][0])->toMatchArray(['slug' => 'mushola', 'units' => ['sdit']]);

    $detail = subData($this->get(subUrl('/fasilitas/mushola'))->assertOk())['page'];

    expect($detail)->toMatchArray(['view' => 'facility', 'name' => 'Mushola', 'description' => 'Tempat ibadah.'])
        ->and($detail['image']['alt'])->toBe('Sampul mushola')
        ->and(array_column($detail['gallery'], 'alt'))->toBe(['Dalam mushola']);

    $this->get(subUrl('/fasilitas/gudang-draf'))->assertNotFound();
});

// Banyak fasilitas hasil impor hanya punya foto galeri; kartunya tidak boleh kosong.
it('memakai foto galeri pertama sebagai sampul fasilitas yang belum punya sampul', function (): void {
    /** @var TestCase $this */
    $facility = Facility::query()->create(['name' => 'Gazebo', 'status' => 'published']);
    subFoto($facility, MediaCollection::FACILITY_GALLERY, 'Gazebo pertama');
    subFoto($facility, MediaCollection::FACILITY_GALLERY, 'Gazebo kedua');

    expect(subData($this->get(subUrl('/fasilitas'))->assertOk())['page']['items'][0]['image']['alt'])->toBe('Gazebo pertama')
        ->and(subData($this->get(subUrl('/fasilitas/gazebo'))->assertOk())['page']['image']['alt'])->toBe('Gazebo pertama');
});

it('menyajikan daftar album, isi album, dan prestasi', function (): void {
    /** @var TestCase $this */
    $album = Album::factory()->published()->create(['title' => 'Wisuda 2026', 'category' => 'upacara', 'event_date' => '2026-06-20', 'description' => 'Wisuda angkatan.']);
    subFoto($album, MediaCollection::ALBUM_GALLERY, 'Wisuda foto 1');
    subFoto($album, MediaCollection::ALBUM_GALLERY, 'Wisuda foto 2');
    Album::factory()->create(['title' => 'Album draf']);
    Achievement::factory()->published()->create(['title' => 'Juara lomba', 'level' => 'Kota', 'year' => 2025]);

    $list = subData($this->get(subUrl('/galeri'))->assertOk())['page'];

    expect($list['view'])->toBe('albums')
        ->and($list['items'])->toHaveCount(1)
        ->and($list['items'][0])->toMatchArray(['slug' => 'wisuda-2026', 'title' => 'Wisuda 2026', 'category' => 'Upacara', 'dateLabel' => '20 Juni 2026', 'count' => 2])
        ->and($list['items'][0]['cover']['alt'])->toBe('Wisuda foto 1');

    $detail = subData($this->get(subUrl('/galeri/wisuda-2026'))->assertOk())['page'];

    expect($detail)->toMatchArray(['view' => 'album', 'title' => 'Wisuda 2026', 'description' => 'Wisuda angkatan.', 'dateLabel' => '20 Juni 2026'])
        ->and(array_column($detail['photos'], 'alt'))->toBe(['Wisuda foto 1', 'Wisuda foto 2']);

    $prestasi = subData($this->get(subUrl('/prestasi'))->assertOk())['page'];

    expect($prestasi['view'])->toBe('achievements')
        ->and($prestasi['items'][0])->toMatchArray(['title' => 'Juara lomba', 'level' => 'Kota', 'year' => 2025]);
});

it('memisahkan agenda mendatang dan yang sudah lewat, dan memuat unduhan', function (): void {
    /** @var TestCase $this */
    Carbon::setTestNow('2026-12-10 05:00:00');
    Event::factory()->published()->create(['title' => 'Besok', 'starts_on' => '2026-12-11', 'ends_on' => '2026-12-13']);
    Event::factory()->published()->create(['title' => 'Kemarin', 'starts_on' => '2026-12-09', 'ends_on' => null]);
    Download::factory()->published()->create(['title' => 'Brosur', 'url' => 'https://drive.google.com/x', 'period_label' => null]);

    $agenda = subData($this->get(subUrl('/agenda'))->assertOk())['page'];

    expect($agenda['view'])->toBe('events')
        ->and(array_column($agenda['upcoming'], 'title'))->toBe(['Besok'])
        ->and($agenda['upcoming'][0]['dateLabel'])->toBe('11–13 Desember 2026')
        ->and(array_column($agenda['past'], 'title'))->toBe(['Kemarin']);

    $unduhan = subData($this->get(subUrl('/unduhan'))->assertOk())['page'];

    expect($unduhan['view'])->toBe('downloads')
        ->and($unduhan['items'])->toBe([['title' => 'Brosur', 'period' => '', 'url' => 'https://drive.google.com/x', 'unit' => null]]);
});

it('melengkapi halaman jenjang dengan sambutan, visi, guru, prestasi, dan galeri jenjang itu saja', function (): void {
    /** @var TestCase $this */
    $sdit = Unit::factory()->create([
        'slug' => 'sdit',
        'head_greeting' => 'Assalamualaikum.',
        'vision' => 'Unggul dan berakhlak.',
        'missions' => ['Misi satu'],
        'graduate_profile' => ['Hafal juz 30'],
        'subjects' => ['Matematika'],
        'extracurriculars' => [['name' => 'Pramuka', 'type' => 'wajib']],
    ]);
    $tkq = Unit::factory()->create(['slug' => 'tkq']);
    Staff::factory()->published()->leader()->forUnits($sdit)->create(['name' => 'Kepala SDIT']);
    Staff::factory()->published()->forUnits($sdit)->create(['name' => 'Guru SDIT']);
    Staff::factory()->published()->forUnits($tkq)->create(['name' => 'Guru TKQ']);
    Staff::factory()->forUnits($sdit)->create(['name' => 'Guru draf']);
    Achievement::factory()->published()->create(['title' => 'Juara SDIT', 'unit_id' => $sdit->getKey()]);
    Achievement::factory()->published()->create(['title' => 'Juara TKQ', 'unit_id' => $tkq->getKey()]);
    subFoto(Album::factory()->published()->create(['title' => 'Kegiatan SDIT', 'unit_id' => $sdit->getKey()]), MediaCollection::ALBUM_GALLERY);
    subFoto(Album::factory()->published()->create(['title' => 'Kegiatan TKQ', 'unit_id' => $tkq->getKey()]), MediaCollection::ALBUM_GALLERY);

    $view = subData($this->get(subUrl('/', 'sdit'))->assertOk())['page'];

    expect($view)->toMatchArray([
        'view' => 'unit',
        'unit' => 'sdit',
        'greeting' => 'Assalamualaikum.',
        'vision' => 'Unggul dan berakhlak.',
        'missions' => ['Misi satu'],
        'graduateProfile' => ['Hafal juz 30'],
        'subjects' => ['Matematika'],
        'extracurriculars' => [['name' => 'Pramuka', 'type' => 'wajib']],
    ])
        ->and($view['head']['name'])->toBe('Kepala SDIT')
        ->and(array_column($view['staff'], 'name'))->toBe(['Guru SDIT'])
        ->and(array_column($view['achievements'], 'title'))->toBe(['Juara SDIT'])
        ->and(array_column($view['gallery'], 'title'))->toBe(['Kegiatan SDIT']);
});

it('memuat halaman yang berisi konten di sitemap domain utama', function (): void {
    /** @var TestCase $this */
    Unit::factory()->create(['slug' => 'sdit']);

    $kosong = (string) $this->get(subUrl('/sitemap.xml'))->getContent();

    foreach (['/profil</loc>', '/galeri</loc>', '/prestasi</loc>'] as $path) {
        expect($kosong)->not->toContain($path);
    }

    Page::factory()->published()->system()->create(['slug' => 'profil', 'title' => 'Profil']);
    Page::factory()->published()->create(['slug' => 'tata-tertib', 'title' => 'Tata tertib']);
    Page::factory()->create(['slug' => 'rahasia', 'title' => 'Rahasia']);
    Facility::query()->create(['name' => 'Mushola', 'status' => 'published']);
    subFoto(Album::factory()->published()->create(['title' => 'Wisuda']), MediaCollection::ALBUM_GALLERY);
    Achievement::factory()->published()->create();
    Event::factory()->published()->create();
    Download::factory()->published()->create(['url' => 'https://drive.google.com/x']);

    $xml = (string) $this->get(subUrl('/sitemap.xml'))->getContent();

    foreach (['/profil', '/halaman/tata-tertib', '/fasilitas', '/fasilitas/mushola', '/galeri', '/galeri/wisuda', '/prestasi', '/agenda', '/unduhan'] as $path) {
        expect($xml)->toContain('<loc>'.subUrl($path).'</loc>');
    }

    foreach (['rahasia', '/halaman/profil'] as $path) {
        expect($xml)->not->toContain($path);
    }

    // Halaman ini tidak punya salinan di bawah alamat jenjang.
    expect($xml)->not->toContain(subUrl('/profil', 'sdit'));
});

it('memberi judul dan deskripsi sendiri tiap halaman', function (): void {
    /** @var TestCase $this */
    Page::factory()->published()->system()->create(['slug' => 'ambulans', 'title' => 'Ambulans gratis', 'lead' => 'Untuk warga sekitar.', 'seo_title' => null, 'seo_description' => null]);

    $html = (string) $this->get(subUrl('/ambulans'))->assertOk()->getContent();

    expect($html)->toContain('<title>Ambulans gratis — ')
        ->and($html)->toContain('<meta name="description" content="Untuk warga sekitar.">')
        ->and($html)->toContain('"BreadcrumbList"');

    expect((string) $this->get(subUrl('/agenda'))->getContent())->toContain('<title>Agenda — ');
});

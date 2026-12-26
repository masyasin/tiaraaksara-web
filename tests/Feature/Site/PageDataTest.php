<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\Services\PageCache;
use App\Domain\Content\Services\PageDataService;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Database\Seeders\PrototypeData;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
    Cache::store((string) config('tiara.cache.store'))->flush();
    // URL disk sengaja absolut: payload harus tetap relatif akar (CSP subdomain unit).
    Storage::fake('public', ['url' => 'https://'.(string) config('tiara.domain').'/storage']);
});

function pdPhoto(Facility|ContentBlock|Post|Unit $owner, string $collection, string $alt = 'Foto uji', bool $decorative = false): Media
{
    // `model` wajib ber-alfa; hanya berkas prototipe yang memenuhinya.
    $file = $collection === MediaCollection::UNIT_MODEL
        ? new UploadedFile((string) PrototypeData::photoPath('sdit'), 'sdit.webp', 'image/webp', null, true)
        : UploadedFile::fake()->image('foto.jpg', 200, 100);
    $info = app(MediaValidator::class)->inspect($file, $collection);

    return $owner->storeValidatedPhoto($file, $collection, $info, $alt, $decorative);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function pdBlock(string $type, string $title, array $overrides = []): ContentBlock
{
    return ContentBlock::query()->create([
        'unit_id' => null,
        'block_type' => $type,
        'title' => $title,
        'body' => 'Isi '.$title,
        'status' => 'published',
        'sort_order' => 0,
        ...$overrides,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function pdFacility(string $name, array $overrides = []): Facility
{
    return Facility::query()->create([
        'name' => $name,
        'is_featured' => true,
        'status' => 'published',
        'sort_order' => 0,
        ...$overrides,
    ]);
}

/**
 * @return array<string, mixed>
 */
function pdSite(): array
{
    return app(PageDataService::class)->build()['site'];
}

/**
 * @param  array<string, mixed>|null  $image
 */
function pdExpectImage(?array $image, string $alt): void
{
    expect($image)->not->toBeNull()
        ->and(array_keys((array) $image))->toBe(['src', 'srcset', 'width', 'height', 'alt', 'lqip'])
        ->and($image['alt'])->toBe($alt)
        ->and($image['src'])->toStartWith('/storage/')
        ->and($image['src'])->toContain('-w1600.webp')
        ->and($image['width'])->toBeInt()->toBeGreaterThan(0)
        ->and($image['height'])->toBeInt()->toBeGreaterThan(0)
        ->and($image['lqip'])->toStartWith('data:image/');

    $entries = explode(', ', (string) $image['srcset']);

    expect($entries)->toHaveCount(3);

    foreach ([480, 960, 1600] as $i => $width) {
        expect($entries[$i])->toStartWith('/storage/')->toEndWith("-w{$width}.webp {$width}w");
    }
}

it('mengirim slide hero dan kegiatan terbit beserta fotonya, urut sort_order', function (): void {
    pdBlock('hero', 'Slide kedua', ['sort_order' => 2]);
    $first = pdBlock('hero', 'Slide pertama', ['sort_order' => 1]);
    pdBlock('hero', 'Slide draf', ['status' => 'draft']);
    $activity = pdBlock('activity', 'Keagamaan', ['body' => 'Tahfidz • Tahsin']);
    pdBlock('activity', 'Kegiatan draf', ['status' => 'draft']);
    pdPhoto($first, MediaCollection::BLOCK_IMAGE, 'Foto slide');
    pdPhoto($activity, MediaCollection::BLOCK_IMAGE, 'Foto kegiatan');

    $site = pdSite();

    expect(array_column($site['heroSlides'], 'title'))->toBe(['Slide pertama', 'Slide kedua'])
        ->and(array_keys($site['heroSlides'][0]))->toBe(['title', 'body', 'image', 'imageMobile', 'link'])
        ->and($site['heroSlides'][0]['imageMobile'])->toBeNull()
        // Tombol kedua hero hanya ada bila admin mengisinya.
        ->and($site['heroSlides'][0]['link'])->toBeNull()
        ->and($site['heroSlides'][0]['body'])->toBe('Isi Slide pertama')
        ->and($site['heroSlides'][1]['image'])->toBeNull()
        ->and($site['programs'])->toHaveCount(1)
        ->and(array_keys($site['programs'][0]))->toBe(['t', 'items', 'image'])
        ->and($site['programs'][0]['t'])->toBe('Keagamaan')
        ->and($site['programs'][0]['items'])->toBe(['Tahfidz', 'Tahsin']);

    pdExpectImage($site['heroSlides'][0]['image'], 'Foto slide');
    pdExpectImage($site['programs'][0]['image'], 'Foto kegiatan');
});

it('mengirim gambar ponsel slide hero terpisah dari gambar layar lebar', function (): void {
    $slide = pdBlock('hero', 'Banner');
    pdPhoto($slide, MediaCollection::BLOCK_IMAGE, 'Banner lebar');
    pdPhoto($slide, MediaCollection::BLOCK_IMAGE_MOBILE, 'Banner tegak');

    $sent = pdSite()['heroSlides'][0];

    pdExpectImage($sent['image'], 'Banner lebar');
    pdExpectImage($sent['imageMobile'], 'Banner tegak');
});

it('mengirim hanya fasilitas terbit yang diunggulkan, urut sort_order', function (): void {
    $lab = pdFacility('Laboratorium', ['sort_order' => 2]);
    pdFacility('Mushola', ['sort_order' => 1]);
    pdFacility('Fasilitas draf', ['status' => 'draft']);
    pdFacility('Ruang kelas', ['is_featured' => false]);
    pdPhoto($lab, MediaCollection::FACILITY_PHOTO, 'Foto laboratorium');

    $facilities = pdSite()['facilities'];

    expect(array_column($facilities, 'name'))->toBe(['Mushola', 'Laboratorium'])
        ->and(array_keys($facilities[0]))->toBe(['name', 'image'])
        ->and($facilities[0]['image'])->toBeNull();

    pdExpectImage($facilities[1]['image'], 'Foto laboratorium');
});

it('mengirim foto unit model, hero2, dan hero3', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit']);
    pdPhoto($unit, MediaCollection::UNIT_MODEL, 'Siswa SDIT');
    pdPhoto($unit, MediaCollection::UNIT_HERO2, 'Kegiatan belajar');
    Unit::factory()->create(['slug' => 'tkit', 'sort_order' => 1]);

    $units = app(PageDataService::class)->build()['units'];

    expect(array_keys($units[0]['images']))->toBe(['model', 'hero2', 'hero3'])
        ->and($units[0]['images']['hero3'])->toBeNull()
        ->and($units[1]['images'])->toBe(['model' => null, 'hero2' => null, 'hero3' => null]);

    pdExpectImage($units[0]['images']['model'], 'Siswa SDIT');
    pdExpectImage($units[0]['images']['hero2'], 'Kegiatan belajar');
});

it('mengirim ukuran asli foto dari custom_properties', function (): void {
    pdPhoto(pdFacility('Mushola'), MediaCollection::FACILITY_PHOTO);

    $image = pdSite()['facilities'][0]['image'];

    expect($image['width'])->toBe(200)->and($image['height'])->toBe(100);
});

it('menyajikan URL foto relatif akar juga di subdomain unit', function (): void {
    /** @var TestCase $this */
    $unit = Unit::factory()->create(['slug' => 'sdit']);
    pdPhoto($unit, MediaCollection::UNIT_HERO2, 'Kegiatan belajar');
    pdPhoto(pdBlock('hero', 'Slide'), MediaCollection::BLOCK_IMAGE, 'Foto slide');

    $html = (string) $this->get('http://sdit.'.(string) config('tiara.domain').'/')->assertOk()->getContent();
    preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', $html, $m);
    $data = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);

    pdExpectImage($data['units'][0]['images']['hero2'], 'Kegiatan belajar');
    pdExpectImage($data['site']['heroSlides'][0]['image'], 'Foto slide');
});

it('tidak mengirim foto tanpa alt, kecuali ditandai dekoratif', function (): void {
    $noAlt = pdFacility('Tanpa alt', ['sort_order' => 1]);
    pdPhoto($noAlt, MediaCollection::FACILITY_PHOTO)->setCustomProperty('alt', '  ')->save();
    $decorative = pdFacility('Dekoratif', ['sort_order' => 2]);
    pdPhoto($decorative, MediaCollection::FACILITY_PHOTO, '', true);

    $facilities = pdSite()['facilities'];

    expect($facilities[0]['image'])->toBeNull()
        ->and($facilities[1]['image'])->not->toBeNull()
        ->and($facilities[1]['image']['alt'])->toBe('');
});

it('mengirim sembilan berita terbaru setelah penyaringan, termasuk berita yayasan', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $tutup = Unit::factory()->create(['slug' => 'smpit', 'is_active' => false]);

    // Empat baris terbaru tidak boleh tampil; tidak boleh ikut menghabiskan kuota sembilan.
    Post::factory()->create(['title' => 'Draf', 'published_at' => now()]);
    Post::factory()->published(now()->addDay())->create(['title' => 'Belum waktunya']);
    Post::factory()->published(now()->subMinute())->forUnits($tutup)->create(['title' => 'Unit nonaktif']);
    $trashed = Post::factory()->published(now()->subMinutes(2))->create(['title' => 'Terhapus']);
    $trashed->delete();

    $foundation = Post::factory()->published(now()->subHours(1))->create(['title' => 'Berita yayasan', 'excerpt' => 'Ringkas yayasan.']);
    Post::factory()->published(now()->subHours(2))->forUnits($sdit)->create(['title' => 'Berita SDIT']);
    Post::factory()->published(now()->subHours(3))->forUnits($tutup, $sdit)->create(['title' => 'Berita gabungan']);
    foreach (range(4, 10) as $hours) {
        Post::factory()->published(now()->subHours($hours))->create(['title' => "Ke-$hours"]);
    }
    pdPhoto($foundation, MediaCollection::POST_COVER, 'Sampul yayasan');

    $news = pdSite()['news'];

    expect(array_column($news, 't'))->toBe(['Berita yayasan', 'Berita SDIT', 'Berita gabungan', 'Ke-4', 'Ke-5', 'Ke-6', 'Ke-7', 'Ke-8', 'Ke-9'])
        ->and(array_column(array_slice($news, 0, 3), 'unit'))->toBe([null, 'sdit', 'sdit'])
        ->and(array_keys($news[0]))->toBe(['unit', 't', 'd', 'image', 'slug'])
        ->and($news[0]['d'])->toBe('Ringkas yayasan.')
        ->and($news[1]['image'])->toBeNull();

    pdExpectImage($news[0]['image'], 'Sampul yayasan');
});

it('membawa alur SPMB, ambulans, dan alamat aplikasi dari pengaturan', function (): void {
    SiteSetting::set('spmb.steps', ['Langkah satu', 'Langkah dua']);
    SiteSetting::set(SiteSetting::AMBULANCE_ENABLED, true);
    SiteSetting::set(SiteSetting::AMBULANCE_PHONE, '6281234567890');
    SiteSetting::set(SiteSetting::AMBULANCE_TEXT, 'Panggil ambulans');
    SiteSetting::set('contact.app_url', 'https://app.tiaraaksara.sch.id');
    SiteSetting::set('contact.app_ios_url', 'https://apps.apple.com/id/app/tiara-aksara/id1234567890');

    $site = pdSite();

    expect($site['contact']['appIosUrl'])->toBe('https://apps.apple.com/id/app/tiara-aksara/id1234567890');

    expect($site['spmbSteps'])->toBe(['Langkah satu', 'Langkah dua'])
        ->and($site['ambulance'])->toBe([
            'enabled' => true,
            'phone' => '6281234567890',
            'phoneLabel' => '0812 3456 7890',
            'text' => 'Panggil ambulans',
        ])
        ->and($site['contact']['appUrl'])->toBe('https://app.tiaraaksara.sch.id');

    SiteSetting::set(SiteSetting::AMBULANCE_ENABLED, false);

    expect(pdSite()['ambulance']['enabled'])->toBeFalse();
});

it('mengirim daftar kosong, bukan galat, saat belum ada data', function (): void {
    $site = pdSite();

    expect($site['heroSlides'])->toBe([])
        ->and($site['programs'])->toBe([])
        ->and($site['facilities'])->toBe([])
        ->and($site['news'])->toBe([])
        ->and($site['spmbSteps'])->toBe(SiteSetting::DEFAULT_SPMB_STEPS)
        ->and($site['ambulance'])->toBe(['enabled' => false, 'phone' => '', 'phoneLabel' => '', 'text' => ''])
        ->and($site['contact']['appUrl'])->toBe('')
        ->and($site['contact']['appIosUrl'])->toBe('');
});

it('tidak menambah query saat jumlah konten berfoto bertambah', function (): void {
    $add = function (int $n): void {
        pdPhoto(pdFacility("Fasilitas $n"), MediaCollection::FACILITY_PHOTO);
        pdPhoto(pdBlock('hero', "Slide $n"), MediaCollection::BLOCK_IMAGE);
        pdPhoto(pdBlock('activity', "Kegiatan $n"), MediaCollection::BLOCK_IMAGE);
        pdPhoto(Post::factory()->published()->create(), MediaCollection::POST_COVER);
        pdPhoto(Unit::factory()->create(), MediaCollection::UNIT_HERO2);
    };
    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(PageDataService::class)->build();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $add(1);
    $queries(); // pemanasan: cache peran/pengaturan tidak ikut dibandingkan
    $one = $queries();
    $add(2);
    $add(3);

    // `facilities`, `programs`, dan `faqs` per unit sudah eager load: jumlah query tetap.
    expect($queries())->toBe($one);
});

it('menaikkan content_version saat hanya foto konten terbit yang berubah', function (Closure $make, string $collection): void {
    $owner = $make('published');
    pdPhoto($owner, $collection);
    $cache = app(PageCache::class);

    $before = $cache->version();
    pdPhoto($owner->fresh(), $collection, 'Foto pengganti');
    $replaced = $cache->version();

    $owner->fresh()->getFirstMedia($collection)->delete();

    expect($replaced)->toBeGreaterThan($before)
        ->and($cache->version())->toBeGreaterThan($replaced);
})->with([
    'foto fasilitas' => [fn (string $status) => pdFacility('Lab', ['status' => $status]), MediaCollection::FACILITY_PHOTO],
    'foto blok portal' => [fn (string $status) => pdBlock('hero', 'Slide', ['status' => $status]), MediaCollection::BLOCK_IMAGE],
    'sampul berita' => [fn (string $status) => Post::factory()->published()->forUnits(Unit::factory()->create())->create(), MediaCollection::POST_COVER],
    'foto unit' => [fn (string $status) => Unit::factory()->create(), MediaCollection::UNIT_HERO2],
]);

it('tidak menaikkan content_version untuk foto konten draf', function (Closure $make, string $collection): void {
    $owner = $make();
    $before = app(PageCache::class)->version();

    pdPhoto($owner, $collection);

    expect(app(PageCache::class)->version())->toBe($before);
})->with([
    'fasilitas draf' => [fn () => pdFacility('Lab', ['status' => 'draft']), MediaCollection::FACILITY_PHOTO],
    'blok draf' => [fn () => pdBlock('hero', 'Slide', ['status' => 'draft']), MediaCollection::BLOCK_IMAGE],
    'berita draf' => [fn () => Post::factory()->forUnits(Unit::factory()->create())->create(), MediaCollection::POST_COVER],
]);

it('menyajikan foto pengganti di halaman yang sudah di-cache', function (): void {
    /** @var TestCase $this */
    $facility = pdFacility('Mushola');
    pdPhoto($facility, MediaCollection::FACILITY_PHOTO);
    $url = 'http://'.(string) config('tiara.domain').'/';

    $src = function () use ($url): string {
        preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', (string) $this->get($url)->getContent(), $m);

        return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR)['site']['facilities'][0]['image']['src'];
    };

    $old = $src();
    pdPhoto($facility->fresh(), MediaCollection::FACILITY_PHOTO, 'Foto baru');

    expect($src())->not->toBe($old);
});

it('menaikkan content_version saat penerbit hanya mengganti sampul lewat panel, pada proses baru', function (): void {
    /** @var TestCase $this */
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->seed(AccessSeeder::class);
    $user = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $user->assignRole(Role::SuperAdmin->value);
    $this->actingAs($user);

    $post = Post::factory()->published()->create();
    pdPhoto($post, MediaCollection::POST_COVER);

    $page = Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->set('data.cover', [])
        ->fillForm(['cover' => UploadedFile::fake()->image('baru.jpg', 200, 100), 'cover_alt' => 'Sampul baru']);

    // Tiru permintaan simpan di proses PHP baru: belum ada model yang di-boot
    // dan belum ada listener media yang terpasang oleh langkah sebelumnya.
    Event::forget('eloquent.saved: '.Media::class);
    Event::forget('eloquent.deleted: '.Media::class);
    app()->forgetInstance('tiara.page-cache.media-listener');
    Model::clearBootedModels();
    $before = app(PageCache::class)->version();
    $listeningAtUpload = null;
    Event::listen('eloquent.creating: '.Media::class, function () use (&$listeningAtUpload): void {
        $listeningAtUpload = app()->bound('tiara.page-cache.media-listener');
    });

    $page->call('save')->assertHasNoFormErrors();

    // Post tidak memakai trait cache; listener harus sudah dipasang model lain sebelum unggahan.
    expect($listeningAtUpload)->toBeTrue()
        ->and(Post::query()->findOrFail($post->getKey())->getFirstMedia(MediaCollection::POST_COVER)?->getCustomProperty('alt'))->toBe('Sampul baru')
        ->and(app(PageCache::class)->version())->toBeGreaterThan($before);
});

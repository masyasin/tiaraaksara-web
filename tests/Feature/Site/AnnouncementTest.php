<?php

declare(strict_types=1);

use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\Announcement;
use App\Domain\Content\Services\PageCache;
use App\Domain\Content\Services\PageDataService;
use App\Domain\Content\Services\SubPageDataService;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    Cache::store((string) config('tiara.cache.store'))->flush();
    Storage::fake('public', ['url' => 'https://'.(string) config('tiara.domain').'/storage']);
    // Sabtu 26 Desember 2026, 10.00 WIB.
    $this->travelTo('2026-12-26 03:00:00');

    Unit::factory()->create(['slug' => 'sdit']);
    Unit::factory()->create(['slug' => 'tkit']);
});

/**
 * @return array<string, mixed>
 */
function annSite(?string $unit = null): array
{
    return app(PageDataService::class)->build($unit)['site'];
}

/**
 * @return list<string>
 */
function annTitles(?string $unit = null): array
{
    return array_column(annSite($unit)['popups'], 'title');
}

function annUnit(string $slug): Unit
{
    return Unit::query()->where('slug', $slug)->firstOrFail();
}

it('tidak mengirim popup maupun teks berjalan sebelum ada pengumuman', function (): void {
    expect(annSite()['popups'])->toBe([])
        ->and(annSite()['ticker'])->toBe([]);
});

it('mengirim popup tayang beserta tautan dan jadwalnya', function (): void {
    Announcement::factory()->published()->create([
        'title' => 'Selamat Idul Fitri 1448 H',
        'body' => 'Mohon maaf lahir dan batin.',
        'link_label' => 'Lihat agenda',
        'link_url' => '/agenda',
        'starts_on' => '2026-12-26',
        'ends_on' => '2026-12-31',
    ]);

    $popup = annSite()['popups'][0];

    expect($popup)->toMatchArray([
        'title' => 'Selamat Idul Fitri 1448 H',
        'text' => 'Mohon maaf lahir dan batin.',
        'link' => ['label' => 'Lihat agenda', 'href' => '/agenda'],
        'image' => null,
        'startsOn' => '2026-12-26',
        'endsOn' => '2026-12-31',
    ])->and($popup['version'])->toMatch('/^[0-9a-f]{12}$/');
});

it('menyaring yang draf, dimatikan, sudah lewat, atau dihapus; yang terjadwal tetap dikirim', function (): void {
    Announcement::factory()->create(['title' => 'draf']);
    Announcement::factory()->published()->create(['title' => 'dimatikan', 'is_active' => false]);
    Announcement::factory()->published()->create(['title' => 'lewat', 'ends_on' => '2026-12-25']);
    Announcement::factory()->published()->create(['title' => 'terakhir hari ini', 'ends_on' => '2026-12-26']);
    Announcement::factory()->published()->create(['title' => 'terjadwal', 'starts_on' => '2027-01-01']);
    Announcement::factory()->published()->create(['title' => 'dihapus'])->delete();

    // Halaman di-cache 24 jam: tanggal mulai diperiksa lagi di peramban.
    expect(annTitles())->toBe(['terjadwal', 'terakhir hari ini']);
});

it('menyimpan pengumuman yang dihapus sebagai histori', function (): void {
    $item = Announcement::factory()->published()->create();

    $item->delete();

    expect(Announcement::query()->count())->toBe(0)
        ->and(Announcement::withTrashed()->find($item->getKey()))->not->toBeNull();
});

it('membedakan situs: semua situs tampil di mana saja, milik unit hanya di situsnya', function (): void {
    Announcement::factory()->published()->create(['title' => 'semua', 'starts_on' => '2026-12-01']);
    Announcement::factory()->published()->forUnit(annUnit('sdit'))->create(['title' => 'sdit', 'starts_on' => '2026-12-02']);
    Announcement::factory()->published()->ticker()->forUnit(annUnit('tkit'))->create(['title' => 'teks tkit']);

    expect(annTitles())->toBe(['semua'])
        ->and(annTitles('sdit'))->toBe(['sdit', 'semua'])
        ->and(annTitles('tkit'))->toBe(['semua'])
        ->and(array_column(annSite('tkit')['ticker'], 'text'))->toBe(['teks tkit'])
        ->and(annSite('sdit')['ticker'])->toBe([])
        ->and(annSite()['ticker'])->toBe([]);
});

it('mengurutkan popup dari tanggal mulai terbaru; tanpa tanggal mulai memakai tanggal dibuat', function (): void {
    Announcement::factory()->published()->create(['title' => 'lama', 'starts_on' => '2026-12-01']);
    // Dibuat 26 Desember tanpa tanggal mulai.
    Announcement::factory()->published()->create(['title' => 'tanpa tanggal']);
    Announcement::factory()->published()->create(['title' => 'baru', 'starts_on' => '2026-12-20']);

    expect(annTitles())->toBe(['tanpa tanggal', 'baru', 'lama']);
});

it('mengirim teks berjalan sesuai urutan beserta tautan yang aman', function (): void {
    Announcement::factory()->published()->ticker()->create(['title' => 'Kedua', 'sort_order' => 2, 'ends_on' => '2026-12-26']);
    Announcement::factory()->published()->ticker()->create([
        'title' => 'Pertama', 'sort_order' => 1, 'link_url' => '/agenda', 'starts_on' => '2026-12-26', 'ends_on' => '2027-01-03',
    ]);
    // Data lama atau diubah di luar form: tautan tak aman tidak diteruskan ke situs.
    Announcement::factory()->published()->ticker()->create(['title' => 'Ketiga', 'sort_order' => 3, 'link_url' => 'javascript:alert(1)']);

    expect(annSite()['ticker'])->toBe([
        ['text' => 'Pertama', 'href' => '/agenda', 'startsOn' => '2026-12-26', 'endsOn' => '2027-01-03'],
        ['text' => 'Kedua', 'href' => '', 'startsOn' => '', 'endsOn' => '2026-12-26'],
        ['text' => 'Ketiga', 'href' => '', 'startsOn' => '', 'endsOn' => ''],
    ])->and(annSite()['popups'])->toBe([]);
});

it('mengubah versi popup hanya saat isinya berubah', function (): void {
    $item = Announcement::factory()->published()->create(['title' => 'Selamat Idul Fitri']);
    $awal = annSite()['popups'][0]['version'];

    $item->update(['sort_order' => 5]);
    expect(annSite()['popups'][0]['version'])->toBe($awal);

    $item->update(['title' => 'Selamat Tahun Baru']);
    expect(annSite()['popups'][0]['version'])->not->toBe($awal);
});

it('mengirim gambar popup beserta alt-nya', function (): void {
    $item = Announcement::factory()->published()->create();
    $file = UploadedFile::fake()->image('ucapan.jpg', 1200, 800);
    $item->storeValidatedPhoto(
        $file,
        MediaCollection::POPUP_IMAGE,
        app(MediaValidator::class)->inspect($file, MediaCollection::POPUP_IMAGE),
        'Kartu ucapan Idul Fitri',
    );

    $image = annSite()['popups'][0]['image'];

    expect($image['alt'])->toBe('Kartu ucapan Idul Fitri')
        ->and($image['src'])->toStartWith('/storage/')
        ->and($image['srcset'])->toContain('960w');
});

it('menaikkan versi cache hanya untuk perubahan yang tampil di situs', function (): void {
    $cache = app(PageCache::class);
    $awal = $cache->version();

    $item = Announcement::factory()->create();
    expect($cache->version())->toBe($awal);

    $item->update(['status' => 'published']);
    $terbit = $cache->version();
    expect($terbit)->toBeGreaterThan($awal);

    $item->update(['is_active' => false]);
    $mati = $cache->version();
    expect($mati)->toBeGreaterThan($terbit);

    $item->delete();
    expect($cache->version())->toBeGreaterThan($mati);
});

it('menolak tanggal selesai sebelum tanggal mulai di model', function (): void {
    expect(fn () => Announcement::factory()->create(['starts_on' => '2026-12-28', 'ends_on' => '2026-12-27']))
        ->toThrow(ValidationException::class);
});

it('menampilkan pratinjau revisi popup unit di situs unit itu', function (): void {
    $user = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $item = Announcement::factory()->published()->forUnit(annUnit('sdit'))->create(['title' => 'Lama']);
    $item->title = 'Usulan baru';
    $revision = $item->submitRevision((int) $user->getKey());

    $data = app(SubPageDataService::class)->preview($revision);

    expect(array_column($data['site']['popups'], 'title'))->toBe(['Usulan baru'])
        ->and(Announcement::query()->sole()->title)->toBe('Lama');
});

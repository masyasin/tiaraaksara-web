<?php

declare(strict_types=1);

use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\Achievement;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Event;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Services\PageDataService;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function kontenFoto(Achievement|Album|ContentBlock|Page|Staff $owner, string $collection, string $alt = 'Foto uji'): Media
{
    $file = UploadedFile::fake()->image('foto.jpg', 200, 100);
    $info = app(MediaValidator::class)->inspect($file, $collection);

    return $owner->storeValidatedPhoto($file, $collection, $info, $alt);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function kontenBlok(string $type, string $title, array $overrides = []): ContentBlock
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
 * @return array<string, mixed>
 */
function kontenSitus(): array
{
    return app(PageDataService::class)->build()['site'];
}

function kontenUnit(string $slug = 'sdit', bool $active = true): Unit
{
    return Unit::factory()->create(['slug' => $slug, 'short_name' => strtoupper($slug), 'is_active' => $active]);
}

it('mengirim teks seksi terbit, dan menandai seksi draf sebagai disembunyikan tanpa membocorkan isinya', function (): void {
    $alasan = kontenBlok('section', 'Sepuluh alasan', ['label_small' => 'alasan', 'body' => 'Pembuka alasan.']);
    kontenFoto($alasan, MediaCollection::BLOCK_IMAGE, 'Gambar alasan');
    kontenBlok('section', 'Judul rahasia', ['label_small' => 'video', 'body' => 'Belum boleh tampil.', 'status' => 'draft']);

    $sections = kontenSitus()['sections'];

    expect($sections['alasan'])->toMatchArray(['title' => 'Sepuluh alasan', 'lead' => 'Pembuka alasan.', 'hidden' => false])
        ->and($sections['alasan']['image']['alt'])->toBe('Gambar alasan')
        ->and($sections['video'])->toBe(['title' => '', 'lead' => '', 'image' => null, 'hidden' => true])
        ->and($sections)->not->toHaveKey('faq')
        ->and(json_encode($sections))->not->toContain('rahasia');
});

it('mengirim tautan seksi hanya bila diisi dan aman (Instagram jenjang beridentitas sendiri)', function (): void {
    $unit = kontenUnit('pesantren');
    kontenBlok('section', 'Daar', ['label_small' => 'identitas', 'unit_id' => $unit->getKey(), 'link_url' => 'https://www.instagram.com/contoh']);
    $jahat = kontenBlok('section', 'Alamat', ['label_small' => 'footer', 'unit_id' => $unit->getKey()]);
    DB::table('content_blocks')->where('id', $jahat->getKey())->update(['link_url' => 'javascript:alert(1)']);
    kontenBlok('section', 'Tanya', ['label_small' => 'faq', 'unit_id' => $unit->getKey()]);

    $sections = app(PageDataService::class)->build()['units'][0]['sections'];

    expect($sections['identitas']['link'])->toBe('https://www.instagram.com/contoh')
        ->and($sections['footer'])->not->toHaveKey('link')
        ->and($sections['faq'])->not->toHaveKey('link');
});

it('tidak memasukkan album jenjang beridentitas sendiri ke galeri beranda yayasan', function (): void {
    $sendiri = kontenUnit('pesantren');
    $logo = kontenBlok('section', 'Daar', ['label_small' => 'identitas', 'unit_id' => $sendiri->getKey()]);
    kontenFoto($logo, MediaCollection::BLOCK_IMAGE, 'Logo Daar');
    $sekolah = kontenUnit('sdit');

    foreach ([[$sendiri->getKey(), 'Daar'], [$sekolah->getKey(), 'SD'], [null, 'Yayasan']] as [$unitId, $judul]) {
        kontenFoto(Album::factory()->create(['unit_id' => $unitId, 'title' => $judul, 'status' => 'published']), MediaCollection::ALBUM_GALLERY);
    }

    expect(array_column(kontenSitus()['gallery'], 'title'))->toEqualCanonicalizing(['SD', 'Yayasan']);
});

it('memisahkan teks seksi jenjang dari teks seksi portal', function (): void {
    $unit = kontenUnit();
    kontenBlok('section', 'FAQ portal', ['label_small' => 'faq']);
    kontenBlok('section', 'FAQ SDIT', ['label_small' => 'faq', 'unit_id' => $unit->getKey()]);

    $data = app(PageDataService::class)->build();

    expect($data['site']['sections']['faq']['title'])->toBe('FAQ portal')
        ->and($data['units'][0]['sections']['faq']['title'])->toBe('FAQ SDIT');
});

it('mengirim pita, kurikulum, video, dan logo mitra dari blok terbit', function (): void {
    kontenBlok('ribbon', 'Ramah Anak', ['sort_order' => 2]);
    kontenBlok('ribbon', 'Sejak 1997', ['sort_order' => 1]);
    kontenBlok('ribbon', 'Draf pita', ['status' => 'draft']);
    kontenBlok('curriculum', 'Kurikulum Nasional');
    $video = kontenBlok('video', 'Wisuda', ['label_small' => 'ONrVLuG27os']);
    kontenFoto($video, MediaCollection::BLOCK_IMAGE, 'Gambar mini wisuda');
    kontenBlok('video', 'ID rusak', ['label_small' => 'x" onclick']);
    kontenBlok('partner', 'IPB University', ['label_small' => 'ptn', 'link_url' => 'https://ipb.ac.id']);
    kontenBlok('partner', 'PT Contoh', ['label_small' => 'industri']);
    kontenBlok('partner', 'Mitra Draf', ['label_small' => 'strategis', 'status' => 'draft']);

    $site = kontenSitus();

    expect($site['ribbon'])->toBe(['Sejak 1997', 'Ramah Anak'])
        ->and($site['curriculum'])->toBe([['t' => 'Kurikulum Nasional', 'd' => 'Isi Kurikulum Nasional']])
        ->and($site['videos'])->toHaveCount(1)
        ->and($site['videos'][0]['id'])->toBe('ONrVLuG27os')
        ->and($site['videos'][0]['title'])->toBe('Wisuda')
        ->and($site['videos'][0]['image']['alt'])->toBe('Gambar mini wisuda')
        ->and($site['partners']['ptn'])->toBe([['name' => 'IPB University', 'image' => null, 'url' => 'https://ipb.ac.id']])
        ->and($site['partners']['industri'][0]['name'])->toBe('PT Contoh')
        ->and($site['partners']['strategis'])->toBe([]);
});

it('menambahkan tombol hero dari tautan blok, dan menolak tautan berbahaya saat dirender', function (): void {
    kontenBlok('hero', 'Satu', ['link_url' => '/#jenjang', 'link_label' => 'Lihat enam jenjang']);
    $jahat = kontenBlok('hero', 'Dua', ['sort_order' => 1]);
    // Model menolak `javascript:` saat simpan; baris lama atau impor bisa melewatinya.
    DB::table('content_blocks')->where('id', $jahat->getKey())->update(['link_url' => 'javascript:alert(1)', 'link_label' => 'Klik']);
    kontenBlok('hero', 'Tiga', ['sort_order' => 2, 'link_url' => '/profil']);

    $slides = kontenSitus()['heroSlides'];

    expect(array_column($slides, 'link'))->toBe([
        ['url' => '/#jenjang', 'label' => 'Lihat enam jenjang'],
        null,
        null,
    ]);
});

it('memisahkan kepala jenjang dari ketua yayasan', function (): void {
    $unit = kontenUnit();
    $kepala = Staff::factory()->published()->leader()->forUnits($unit)->create(['name' => 'Ibu Kepala']);
    kontenFoto($kepala, MediaCollection::STAFF_PHOTO, 'Ibu Kepala');
    Staff::factory()->published()->create(['name' => 'Ketua Yayasan', 'position' => 'Ketua', 'is_leader' => true]);
    Staff::factory()->leader()->forUnits($unit)->create(['name' => 'Kepala draf']);

    $site = kontenSitus();

    expect($site['leaders'])->toHaveCount(1)
        ->and($site['leaders'][0])->toMatchArray(['name' => 'Ibu Kepala', 'position' => 'Kepala sekolah', 'units' => ['sdit']])
        ->and($site['leaders'][0]['image']['alt'])->toBe('Ibu Kepala')
        ->and($site['chairman']['name'])->toBe('Ketua Yayasan');
});

it('mengirim 3 prestasi, 8 foto galeri, dan 3 agenda mendatang dari konten terbit', function (): void {
    Carbon::setTestNow('2026-12-10 05:00:00');
    $nonaktif = kontenUnit('smpit', false);

    foreach ([2021, 2024, 2023, 2022] as $year) {
        Achievement::factory()->published()->create(['title' => 'Juara '.$year, 'year' => $year]);
    }
    Achievement::factory()->create(['title' => 'Draf', 'year' => 2030]);
    Achievement::factory()->published()->create(['title' => 'Jenjang nonaktif', 'year' => 2031, 'unit_id' => $nonaktif->getKey()]);

    $album = Album::factory()->published()->create(['title' => 'Wisuda', 'event_date' => '2026-06-01']);
    foreach (range(1, 9) as $n) {
        kontenFoto($album, MediaCollection::ALBUM_GALLERY, 'Wisuda foto '.$n);
    }
    kontenFoto(Album::factory()->create(['title' => 'Album draf']), MediaCollection::ALBUM_GALLERY);

    foreach (['2026-12-01' => 'Lewat', '2026-12-30' => 'Keempat', '2026-12-11' => 'Kesatu', '2026-12-12' => 'Kedua', '2026-12-13' => 'Ketiga'] as $date => $title) {
        Event::factory()->published()->create(['title' => $title, 'starts_on' => $date, 'ends_on' => null]);
    }

    $site = kontenSitus();

    expect(array_column($site['achievements'], 'title'))->toBe(['Juara 2024', 'Juara 2023', 'Juara 2022'])
        ->and($site['gallery'])->toHaveCount(8)
        ->and($site['gallery'][0])->toMatchArray(['album' => $album->slug, 'title' => 'Wisuda'])
        ->and($site['gallery'][0]['image']['alt'])->toBe('Wisuda foto 1')
        ->and(array_column($site['events'], 'title'))->toBe(['Kesatu', 'Kedua', 'Ketiga'])
        ->and($site['events'][0]['dateLabel'])->toBe('11 Desember 2026');
});

it('mengambil foto tambahan sambutan dari baris berikutnya seksinya, jatuh ke sampul halaman profil', function (): void {
    $alt = static fn (): array => array_column(kontenSitus()['sambutanPhotos'], 'alt');
    $profil = Page::factory()->published()->system()->create(['title' => 'Profil', 'slug' => 'profil']);
    kontenFoto($profil, MediaCollection::PAGE_COVER, 'Sampul profil');
    kontenFoto(kontenBlok('section', 'Sambutan', ['label_small' => 'sambutan']), MediaCollection::BLOCK_IMAGE, 'Foto utama');

    expect($alt())->toBe(['Sampul profil'])
        ->and(kontenSitus()['sections']['sambutan']['image']['alt'])->toBe('Foto utama');

    $sisipan = kontenBlok('section', 'Foto sisipan sambutan', ['label_small' => 'sambutan', 'sort_order' => 1]);
    kontenFoto($sisipan, MediaCollection::BLOCK_IMAGE, 'Foto sisipan');

    expect($alt())->toBe(['Foto sisipan'])
        ->and(kontenSitus()['sections']['sambutan']['image']['alt'])->toBe('Foto utama');

    // Paling banyak dua foto tambahan, urut `sort_order`.
    foreach ([2 => 'Foto ketiga', 3 => 'Foto keempat'] as $urutan => $judul) {
        kontenFoto(kontenBlok('section', $judul, ['label_small' => 'sambutan', 'sort_order' => $urutan]), MediaCollection::BLOCK_IMAGE, $judul);
    }

    expect($alt())->toBe(['Foto sisipan', 'Foto ketiga']);

    ContentBlock::query()->whereIn('title', ['Foto ketiga', 'Foto keempat'])->update(['status' => 'draft']);
    $sisipan->update(['status' => 'draft']);

    expect($alt())->toBe(['Sampul profil']);

    // Baris pertama yang menentukan tampil tidaknya: baris foto sisipan tidak
    // boleh naik menjadi teks sambutan saat baris utama didraf.
    $sisipan->update(['status' => 'published']);
    ContentBlock::query()->where('title', 'Sambutan')->sole()->update(['status' => 'draft']);

    expect(kontenSitus()['sections']['sambutan']['hidden'])->toBeTrue();
});

it('mengirim unduhan terbit, halaman terbit, dan penanda menu sesuai isi', function (): void {
    $kosong = kontenSitus();

    expect($kosong['nav'])->toBe(['profil' => false, 'fasilitas' => false, 'galeri' => false])
        ->and($kosong['pages'])->toBe([])
        ->and($kosong['downloads'])->toBe([]);

    Download::factory()->published()->create(['title' => 'Brosur', 'period_label' => '2026/2027', 'url' => 'https://drive.google.com/x']);
    Download::factory()->create(['title' => 'Brosur draf', 'url' => 'https://drive.google.com/y']);
    Page::factory()->published()->system()->create(['title' => 'Profil', 'slug' => 'profil']);
    Page::factory()->create(['title' => 'Halaman draf']);
    kontenFoto(Album::factory()->published()->create(), MediaCollection::ALBUM_GALLERY);

    $site = kontenSitus();

    expect($site['downloads'])->toBe([['title' => 'Brosur', 'period' => '2026/2027', 'url' => 'https://drive.google.com/x', 'unit' => null]])
        ->and($site['pages'])->toBe([['slug' => 'profil', 'title' => 'Profil']])
        ->and($site['nav'])->toBe(['profil' => true, 'fasilitas' => false, 'galeri' => true]);
});

it('tidak menambah query saat guru, prestasi, album, dan logo bertambah', function (): void {
    $unit = kontenUnit();
    $isi = static function () use ($unit): void {
        kontenFoto(Staff::factory()->published()->leader()->forUnits($unit)->create(), MediaCollection::STAFF_PHOTO);
        kontenFoto(Achievement::factory()->published()->create(['unit_id' => $unit->getKey()]), MediaCollection::ACHIEVEMENT_PHOTO);
        kontenFoto(Album::factory()->published()->create(['unit_id' => $unit->getKey()]), MediaCollection::ALBUM_GALLERY);
        kontenFoto(kontenBlok('partner', 'Mitra '.uniqid(), ['label_small' => 'ptn']), MediaCollection::BLOCK_IMAGE);
        kontenBlok('section', 'Seksi '.uniqid(), ['label_small' => 'faq', 'unit_id' => $unit->getKey()]);
    };
    $hitung = static function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(PageDataService::class)->build();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $isi();
    // Pemanasan: pembacaan pertama mengisi cache pengaturan.
    $hitung();
    $satu = $hitung();

    $isi();
    $isi();

    expect($hitung())->toBe($satu);
});

it('tidak memasukkan kepala lembaga terkait ke deretan kepala sekolah yayasan', function (): void {
    $sekolah = kontenUnit('sdit');
    $pesantren = kontenUnit('pesantren');
    Staff::factory()->published()->leader()->forUnits($sekolah)->create(['name' => 'Kepala SD']);
    Staff::factory()->published()->leader()->forUnits($pesantren)->create(['name' => 'Pimpinan Pesantren']);
    Staff::factory()->published()->leader()->forUnits($sekolah, $pesantren)->create(['name' => 'Kepala Rangkap']);

    expect(array_column(kontenSitus()['leaders'], 'name'))->toEqualCanonicalizing(['Kepala SD', 'Kepala Rangkap']);
});

it('menandai jenjang yang bernaung di yayasan lain', function (): void {
    kontenUnit('sdit');
    kontenUnit('pesantren');

    $units = collect(app(PageDataService::class)->build()['units'])->pluck('affiliated', 'id');

    expect($units->all())->toEqual(['sdit' => false, 'pesantren' => true]);
});

it('mengirim tautan dan teks tombol panel lembaga terkait', function (): void {
    kontenBlok('section', 'Daar', ['label_small' => 'lembaga-terkait', 'link_url' => 'https://contoh.sch.id', 'link_label' => 'Buka situsnya']);

    expect(kontenSitus()['sections']['lembaga-terkait'])
        ->toMatchArray(['title' => 'Daar', 'link' => 'https://contoh.sch.id', 'linkLabel' => 'Buka situsnya']);
});

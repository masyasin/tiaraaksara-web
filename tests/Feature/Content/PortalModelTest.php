<?php

declare(strict_types=1);

use App\Domain\Content\Enums\AlbumCategory;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\Achievement;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Event;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Services\PageCache;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

uses(RefreshDatabase::class);

function pmPhoto(Page|Album|Staff|Achievement|Event|Facility $model, string $collection, string $alt = 'Foto kegiatan'): Media
{
    $file = UploadedFile::fake()->image('foto.jpg', 640, 480);
    $info = app(MediaValidator::class)->inspect($file, $collection);

    return $model->storeValidatedPhoto($file, $collection, $info, $alt);
}

dataset('model baru', [
    'halaman' => [Page::class],
    'album' => [Album::class],
    'staf' => [Staff::class],
    'prestasi' => [Achievement::class],
    'agenda' => [Event::class],
    'unduhan' => [Download::class],
]);

it('menyimpan status, urutan, dan versi kunci', function (string $class): void {
    /** @var class-string<Page|Album|Staff|Achievement|Event|Download> $class */
    $record = $class::factory()->published()->create()->fresh();

    expect($record?->getAttribute('status'))->toBe(PublishStatus::Published)
        ->and($record?->getAttribute('sort_order'))->toBe(0)
        ->and($record?->getAttribute('lock_version'))->toBe(1)
        ->and($class::query()->published()->count())->toBe(1);

    $class::factory()->create();

    expect($class::query()->published()->count())->toBe(1);
})->with('model baru');

it('menaikkan content_version hanya bila konten tayang berubah (BR-010)', function (string $class): void {
    /** @var class-string<Page|Album|Staff|Achievement|Event|Download> $class */
    $version = static fn (): int => app(PageCache::class)->version();

    $before = $version();
    $draft = $class::factory()->create();
    $draft->setAttribute('sort_order', 5);
    $draft->save();

    expect($version())->toBe($before);

    $draft->setAttribute('status', PublishStatus::Published);
    $draft->save();

    expect($version())->toBeGreaterThan($before);

    $published = $version();
    $draft->delete();

    expect($version())->toBeGreaterThan($published);
})->with('model baru');

it('membuat slug unik dari judul atau nama', function (): void {
    $page = Page::factory()->create(['title' => 'Sejarah 2026/2027', 'slug' => null]);
    $again = Page::factory()->create(['title' => 'Sejarah 2026/2027', 'slug' => null]);
    $album = Album::factory()->create(['title' => 'Upacara Senin', 'slug' => '']);
    $facility = Facility::query()->create(['name' => 'Lab Komputer']);
    $second = Facility::query()->create(['name' => 'Lab Komputer']);

    expect($page->slug)->toBe('sejarah-2026-2027')
        ->and($again->slug)->toBe('sejarah-2026-2027-2')
        ->and($album->slug)->toBe('upacara-senin')
        ->and($facility->slug)->toBe('lab-komputer')
        ->and($second->slug)->toBe('lab-komputer-2');
});

it('merapikan slug yang diketik admin dan mempertahankannya saat judul berubah', function (): void {
    $album = Album::factory()->create(['title' => 'Upacara', 'slug' => 'Upacara Hari Santri']);

    expect($album->slug)->toBe('upacara-hari-santri');

    $album->update(['title' => 'Judul lain']);

    expect($album->fresh()?->slug)->toBe('upacara-hari-santri');
});

it('menyanitasi isi halaman saat disimpan (SEC-009)', function (): void {
    $page = Page::factory()->create([
        'body_html' => '<p>Aman</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>',
    ]);

    $html = (string) $page->fresh()?->body_html;

    expect($html)->toContain('<p>Aman</p>')
        ->and(str_contains($html, '<script'))->toBeFalse()
        ->and(str_contains($html, 'javascript:'))->toBeFalse();
});

it('melindungi halaman sistem dari penghapusan dan penggantian slug', function (): void {
    $page = Page::factory()->system()->create(['title' => 'Profil', 'slug' => 'profil']);

    expect(fn () => $page->update(['slug' => 'tentang']))->toThrow(ValidationException::class)
        ->and(fn () => $page->fresh()?->delete())->toThrow(ValidationException::class)
        ->and(Page::query()->where('slug', 'profil')->exists())->toBeTrue();

    $page->refresh()->update(['title' => 'Profil yayasan']);

    expect($page->fresh()?->title)->toBe('Profil yayasan');
});

it('tidak menerima is_system dari isian massal', function (): void {
    $page = Page::factory()->create();
    $page->fill(['is_system' => true])->save();

    expect($page->fresh()?->is_system)->toBeFalse();
});

it('menerima tautan unduhan https ke Drive, Docs, atau domain sendiri', function (string $url): void {
    config(['tiara.domain' => 'tiaraaksara.sch.id']);

    $download = Download::factory()->create(['url' => $url]);

    expect($download->fresh()?->url)->toBe($url);
})->with([
    'https://drive.google.com/file/d/abc/view?usp=sharing',
    'https://docs.google.com/document/d/abc/edit',
    'https://tiaraaksara.sch.id/brosur.pdf',
    'https://spmb.tiaraaksara.sch.id/brosur',
]);

it('menolak tautan unduhan lain', function (string $url): void {
    config(['tiara.domain' => 'tiaraaksara.sch.id']);

    expect(fn () => Download::factory()->create(['url' => $url]))->toThrow(ValidationException::class)
        ->and(Download::query()->count())->toBe(0);
})->with([
    'http://drive.google.com/file/d/abc',
    'https://drive.google.com.jahat.example/file',
    'https://eviltiaraaksara.sch.id/a.pdf',
    'https://pengguna@drive.google.com/file',
    'https://drive.google.com\\@jahat.example/file',
    'javascript:alert(1)',
    '//drive.google.com/file',
    '/brosur.pdf',
    '',
]);

it('menerima tautan blok berupa path internal atau https', function (?string $url): void {
    $block = ContentBlock::query()->create([
        'block_type' => 'partner', 'title' => 'Mitra', 'status' => 'draft',
        'link_url' => $url, 'link_label' => 'Buka',
    ]);

    expect($block->fresh()?->getAttribute('link_url'))->toBe($url);
})->with([null, '/profil', '/daftar?src=hero', 'https://ui.ac.id/']);

it('menolak tautan blok yang berbahaya', function (string $url): void {
    expect(fn () => ContentBlock::query()->create([
        'block_type' => 'hero', 'title' => 'Slide', 'status' => 'draft', 'link_url' => $url,
    ]))->toThrow(ValidationException::class);
})->with([
    'javascript:alert(1)',
    'data:text/html,x',
    '//jahat.example',
    'http://jahat.example',
    "/a\n.example",
    '/\\jahat.example',
    'profil',
]);

it('menolak agenda yang selesai sebelum mulai', function (): void {
    expect(fn () => Event::factory()->create(['starts_on' => '2027-03-10', 'ends_on' => '2027-03-09']))
        ->toThrow(ValidationException::class);
});

it('memisahkan agenda mendatang dan lewat menurut tanggal WIB', function (): void {
    /** @var TestCase $this */
    // 25 Des 2026 18.00 UTC = 26 Des 2026 01.00 WIB.
    $this->travelTo(CarbonImmutable::parse('2026-12-25 18:00:00', 'UTC'));

    Event::factory()->create(['title' => 'kemarin', 'starts_on' => '2026-12-25', 'ends_on' => null]);
    Event::factory()->create(['title' => 'berlangsung', 'starts_on' => '2026-12-24', 'ends_on' => '2026-12-26']);
    Event::factory()->create(['title' => 'hari ini', 'starts_on' => '2026-12-26', 'ends_on' => null]);
    Event::factory()->create(['title' => 'besok', 'starts_on' => '2026-12-27', 'ends_on' => null]);

    expect(Event::query()->upcoming()->pluck('title')->all())->toBe(['berlangsung', 'hari ini', 'besok'])
        ->and(Event::query()->past()->pluck('title')->all())->toBe(['kemarin']);
});

it('memberi label kategori album', function (): void {
    expect(array_map(static fn (AlbumCategory $c): string => $c->value, AlbumCategory::cases()))
        ->toBe(['kbm', 'munaqosyah', 'ekskul', 'upacara', 'outing', 'siswa', 'guru', 'lainnya'])
        ->and(Album::factory()->create(['category' => 'outing'])->fresh()?->category)->toBe(AlbumCategory::Outing);
});

it('menampilkan hanya staf, album, prestasi, agenda, dan unduhan terbit milik unit', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit']);
    $other = Unit::factory()->create(['slug' => 'tkit']);

    foreach ([$unit, $other] as $owner) {
        Staff::factory()->published()->forUnits($owner)->create(['name' => "Guru {$owner->slug}"]);
        Staff::factory()->forUnits($owner)->create();
        Album::factory()->published()->forUnit($owner)->create(['title' => "Album {$owner->slug}"]);
        Achievement::factory()->published()->forUnit($owner)->create(['title' => "Juara {$owner->slug}"]);
        Event::factory()->published()->forUnit($owner)->create(['title' => "Agenda {$owner->slug}"]);
        Download::factory()->published()->forUnit($owner)->create(['title' => "Brosur {$owner->slug}"]);
        Download::factory()->forUnit($owner)->create();
    }

    Staff::factory()->published()->leader()->forUnits($unit, $other)->create(['name' => 'Kepala', 'sort_order' => -1]);

    expect($unit->staff->pluck('name')->all())->toBe(['Kepala', 'Guru sdit'])
        ->and($unit->staff->first()?->is_leader)->toBeTrue()
        ->and($other->staff->pluck('name')->all())->toBe(['Kepala', 'Guru tkit'])
        ->and($unit->albums->pluck('title')->all())->toBe(['Album sdit'])
        ->and($unit->achievements->pluck('title')->all())->toBe(['Juara sdit'])
        ->and($unit->events->pluck('title')->all())->toBe(['Agenda sdit'])
        ->and($unit->downloads->pluck('title')->all())->toBe(['Brosur sdit']);
});

it('menyimpan isian jenjang baru sebagai daftar', function (): void {
    $unit = Unit::factory()->create([
        'head_greeting' => 'Assalamualaikum',
        'vision' => 'Visi',
        'missions' => ['Misi satu', 'Misi dua'],
        'graduate_profile' => ['Berakhlak'],
        'subjects' => ['Matematika'],
        'extracurriculars' => [['name' => 'Pramuka', 'type' => 'wajib']],
    ])->fresh();

    expect($unit?->missions)->toBe(['Misi satu', 'Misi dua'])
        ->and($unit?->graduate_profile)->toBe(['Berakhlak'])
        ->and($unit?->subjects)->toBe(['Matematika'])
        ->and($unit?->extracurriculars)->toBe([['name' => 'Pramuka', 'type' => 'wajib']])
        ->and($unit?->vision)->toBe('Visi')
        ->and($unit?->head_greeting)->toBe('Assalamualaikum')
        ->and(Unit::factory()->create()->fresh()?->missions)->toBeNull();
});

it('menyimpan banyak foto galeri dengan urutan, dan satu foto pada koleksi tunggal', function (): void {
    Storage::fake('public');

    $album = Album::factory()->create();
    $facility = Facility::query()->create(['name' => 'Perpustakaan']);

    foreach ([$album, $facility] as $owner) {
        pmPhoto($owner, MediaCollection::ALBUM_GALLERY, 'Foto pertama');
        pmPhoto($owner, MediaCollection::ALBUM_GALLERY, 'Foto kedua');

        $gallery = $owner->fresh()?->getMedia(MediaCollection::ALBUM_GALLERY);

        expect($gallery?->map(fn (Media $m): mixed => $m->getCustomProperty('alt'))->all())->toBe(['Foto pertama', 'Foto kedua'])
            ->and($gallery?->first()?->hasGeneratedConversion('w480'))->toBeTrue()
            ->and($gallery?->first()?->model_type)->toBe($owner->getMorphClass());
    }

    $singles = [
        [Staff::factory()->create(), MediaCollection::STAFF_PHOTO],
        [Achievement::factory()->create(), MediaCollection::ACHIEVEMENT_PHOTO],
        [Event::factory()->create(), MediaCollection::EVENT_PHOTO],
        [Page::factory()->create(), MediaCollection::PAGE_COVER],
        [$facility, MediaCollection::FACILITY_PHOTO],
    ];

    foreach ($singles as [$owner, $collection]) {
        pmPhoto($owner, $collection, 'Foto lama');
        pmPhoto($owner, $collection, 'Foto baru');

        expect($owner->fresh()?->getMedia($collection)->count())->toBe(1);
    }

    $page = Page::factory()->create();
    pmPhoto($page, MediaCollection::PAGE_INLINE);
    pmPhoto($page, MediaCollection::PAGE_INLINE);

    expect($page->fresh()?->getMedia(MediaCollection::PAGE_INLINE)->count())->toBe(2);
});

it('menaikkan content_version saat foto galeri konten tayang berubah', function (): void {
    Storage::fake('public');

    $album = Album::factory()->published()->create();
    $before = app(PageCache::class)->version();

    pmPhoto($album, MediaCollection::ALBUM_GALLERY);

    expect(app(PageCache::class)->version())->toBeGreaterThan($before);
});

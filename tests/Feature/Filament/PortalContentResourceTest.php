<?php

declare(strict_types=1);

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Access\Enums\Role;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\Achievement;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\Announcement;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Event;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Services\PageCache;
use App\Filament\Forms\Components\PhotoUpload;
use App\Filament\Resources\Achievements\AchievementResource;
use App\Filament\Resources\Achievements\Pages\CreateAchievement;
use App\Filament\Resources\Achievements\Pages\EditAchievement;
use App\Filament\Resources\Achievements\Pages\ListAchievements;
use App\Filament\Resources\Albums\AlbumResource;
use App\Filament\Resources\Albums\Pages\CreateAlbum;
use App\Filament\Resources\Albums\Pages\EditAlbum;
use App\Filament\Resources\Albums\Pages\ListAlbums;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Resources\Downloads\DownloadResource;
use App\Filament\Resources\Downloads\Pages\CreateDownload;
use App\Filament\Resources\Downloads\Pages\EditDownload;
use App\Filament\Resources\Downloads\Pages\ListDownloads;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Facilities\Pages\CreateFacility;
use App\Filament\Resources\Facilities\Pages\EditFacility;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Filament\Resources\Staff\Pages\ListStaff;
use App\Filament\Resources\Staff\StaffResource;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('public');

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

/**
 * Tanpa unit = pemegang `all_units`.
 */
function adminPortalUser(Role $role, Unit ...$units): User
{
    $user = User::factory()->create(['all_units' => $units === [], 'must_change_password' => false]);
    $user->assignRole($role->value);

    foreach ($units as $unit) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

/**
 * @return array{0: Unit, 1: Unit}
 */
function adminPortalUnits(): array
{
    return [
        Unit::factory()->create(['slug' => 'sdit']),
        Unit::factory()->create(['slug' => 'tkit']),
    ];
}

function adminPortalJpeg(string $name = 'foto.jpg'): UploadedFile
{
    return UploadedFile::fake()->image($name, 1200, 800);
}

function adminPortalStorePhoto(Staff|Album|Facility $record, string $collection, string $alt): void
{
    $file = adminPortalJpeg();
    $info = app(MediaValidator::class)->inspect($file, $collection);
    $record->storeValidatedPhoto($file, $collection, $info, $alt);
}

/**
 * @return list<string>
 */
function adminPortalAlts(Model $record, string $collection): array
{
    /** @var Staff|Album|Facility $fresh */
    $fresh = $record->newQueryWithoutScopes()->findOrFail($record->getKey());

    return $fresh->getMedia($collection)
        ->map(static fn ($media): string => (string) $media->getCustomProperty('alt'))
        ->values()
        ->all();
}

dataset('jenis konten baru', [
    'halaman' => [CreatePage::class, Page::class, ['title' => 'Kurikulum Merdeka', 'body_html' => '<p>Isi halaman.</p>']],
    'galeri' => [CreateAlbum::class, Album::class, ['title' => 'Outing TKIT', 'category' => 'outing']],
    'guru & staf' => [CreateStaff::class, Staff::class, ['name' => 'Ustazah Nur', 'position' => 'Guru']],
    'prestasi' => [CreateAchievement::class, Achievement::class, ['title' => 'Juara tahfiz', 'level' => 'Tingkat kota', 'year' => 2026]],
    'agenda' => [CreateEvent::class, Event::class, ['title' => 'Open house', 'starts_on' => '2027-01-10']],
    'unduhan' => [CreateDownload::class, Download::class, ['title' => 'Brosur', 'url' => 'https://drive.google.com/file/d/abc/view']],
]);

dataset('jenis berunit', [
    'galeri' => [CreateAlbum::class, ['title' => 'Album', 'category' => 'kbm']],
    'prestasi' => [CreateAchievement::class, ['title' => 'Prestasi']],
    'agenda' => [CreateEvent::class, ['title' => 'Agenda', 'starts_on' => '2027-01-10']],
    'unduhan' => [CreateDownload::class, ['title' => 'Brosur', 'url' => 'https://drive.google.com/file/d/abc/view']],
]);

it('menaruh menu jenis baru di grup Konten', function (string $resource, string $label): void {
    $registered = array_values(array_filter(
        Filament::getPanel('admin')->getResources(),
        static fn (string $class): bool => $class === $resource,
    ));

    expect(count($registered))->toBe(1);

    $class = $registered[0];

    expect($class::getNavigationLabel() === $label)->toBeTrue()
        ->and($class::getNavigationGroup() === NavigationGroup::Konten)->toBeTrue();
})->with([
    [PageResource::class, 'Halaman'],
    [AlbumResource::class, 'Galeri'],
    [StaffResource::class, 'Guru & staf'],
    [AchievementResource::class, 'Prestasi'],
    [EventResource::class, 'Agenda'],
    [DownloadResource::class, 'Unduhan'],
]);

it('penerbit membuat konten yang langsung terbit', function (string $create, string $model, array $data): void {
    $yayasan = adminPortalUser(Role::SuperAdmin);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test($create)
        ->fillForm([...$data, 'status' => 'published'])
        ->call('create')
        ->assertHasNoFormErrors();

    $published = [
        'status' => PublishStatus::Published->value,
        'created_by' => $yayasan->getKey(),
        'updated_by' => $yayasan->getKey(),
    ];

    expect(DB::table((new $model)->getTable())->where($published)->count())->toBe(1);
})->with('jenis konten baru');

it('editor selalu membuat draf', function (string $create, string $model, array $data): void {
    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::EditorKonten));

    Livewire::test($create)
        ->fillForm([...$data, 'status' => 'published'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(DB::table((new $model)->getTable())->pluck('status')->all())->toBe([PublishStatus::Draft->value]);
})->with('jenis konten baru');

it('menolak admin unit membuat konten unit lain atau konten yayasan', function (string $create, array $data): void {
    [$sdit, $tkit] = adminPortalUnits();

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::AdminUnit, $sdit));

    Livewire::test($create)
        ->fillForm([...$data, 'unit_id' => $tkit->getKey()])
        ->call('create')
        ->assertHasFormErrors(['unit_id']);

    Livewire::test($create)
        ->fillForm([...$data, 'unit_id' => null])
        ->call('create')
        ->assertHasFormErrors(['unit_id' => 'required']);

    Livewire::test($create)
        ->fillForm([...$data, 'unit_id' => $sdit->getKey()])
        ->call('create')
        ->assertHasNoFormErrors();
})->with('jenis berunit');

it('menolak admin unit memberi staf unit lain atau tanpa unit', function (): void {
    [$sdit, $tkit] = adminPortalUnits();

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::AdminUnit, $sdit));

    Livewire::test(CreateStaff::class)
        ->fillForm(['name' => 'Pak Ali', 'position' => 'Guru', 'units' => [$tkit->getKey()]])
        ->call('create')
        ->assertHasFormErrors(['units']);

    Livewire::test(CreateStaff::class)
        ->fillForm(['name' => 'Pak Ali', 'position' => 'Guru', 'units' => []])
        ->call('create')
        ->assertHasFormErrors(['units' => 'required']);

    Livewire::test(CreateStaff::class)
        ->fillForm(['name' => 'Pak Ali', 'position' => 'Guru', 'units' => [$sdit->getKey()]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Staff::query()->firstOrFail()->unitIds())->toBe([$sdit->getKey()]);
});

it('menutup halaman teks bagi admin unit', function (): void {
    [$sdit] = adminPortalUnits();

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::AdminUnit, $sdit));

    expect(PageResource::canViewAny())->toBeFalse()
        ->and(PageResource::canCreate())->toBeFalse();
});

it('hanya menampilkan dan membuka rekaman dalam scope', function (): void {
    [$sdit, $tkit] = adminPortalUnits();
    $milik = Achievement::factory()->create(['unit_id' => $sdit->getKey()]);
    $lain = Achievement::factory()->create(['unit_id' => $tkit->getKey()]);

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::AdminUnit, $sdit));

    Livewire::test(ListAchievements::class)
        ->assertCanSeeTableRecords([$milik])
        ->assertCanNotSeeTableRecords([$lain]);

    Livewire::test(EditAchievement::class, ['record' => $lain->getKey()])->assertStatus(404);
});

it('usulan editor tidak mengubah konten terbit', function (): void {
    $record = Achievement::factory()->create(['status' => 'published', 'title' => 'Judul terbit']);

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::EditorKonten));

    Livewire::test(EditAchievement::class, ['record' => $record->getRouteKey()])
        ->assertSee('Ajukan perubahan')
        ->fillForm(['title' => 'Usulan editor'])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()->forEntity('achievement', (int) $record->getKey())->firstOrFail();

    expect($record->refresh()->title)->toBe('Judul terbit')
        ->and($revision->status)->toBe(RevisionStatus::Submitted)
        ->and($revision->snapshotData()['attributes']['title'] ?? null)->toBe('Usulan editor');
});

it('penerbit menyimpan langsung dan tercatat sebagai revisi disetujui', function (): void {
    $yayasan = adminPortalUser(Role::SuperAdmin);
    $record = Download::factory()->create(['status' => 'published', 'title' => 'Brosur lama']);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(EditDownload::class, ['record' => $record->getRouteKey()])
        ->fillForm(['title' => 'Brosur baru'])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()->forEntity('download', (int) $record->getKey())->firstOrFail();

    expect($record->refresh()->title)->toBe('Brosur baru')
        ->and($record->getAttribute('updated_by'))->toBe($yayasan->getKey())
        ->and($revision->status)->toBe(RevisionStatus::Approved);
});

it('mengajukan pilihan unit staf tanpa mengubah pivot terbit', function (): void {
    [$sdit, $tkit] = adminPortalUnits();
    $staff = Staff::factory()->published()->create();
    $staff->units()->attach($sdit->getKey());

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::EditorKonten));

    Livewire::test(EditStaff::class, ['record' => $staff->getRouteKey()])
        ->fillForm(['units' => [$tkit->getKey()]])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()->forEntity('staff', (int) $staff->getKey())->firstOrFail();

    expect($staff->unitIds())->toBe([$sdit->getKey()])
        ->and(array_column((array) data_get($revision->snapshotData(), 'pivots.units'), 'id'))->toBe([$tkit->getKey()]);
});

it('mewajibkan alt untuk foto baru', function (): void {
    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    Livewire::test(CreateStaff::class)
        ->fillForm(['name' => 'Ustaz Hadi', 'position' => 'Guru', 'photo' => [adminPortalJpeg()]])
        ->call('create')
        ->assertHasFormErrors(['photo_alt' => 'required']);

    expect(Staff::query()->count())->toBe(0);

    Livewire::test(CreateStaff::class)
        ->fillForm(['name' => 'Ustaz Hadi', 'position' => 'Guru', 'photo' => [adminPortalJpeg()], 'photo_alt' => 'Potret Ustaz Hadi'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(adminPortalAlts(Staff::query()->firstOrFail(), MediaCollection::STAFF_PHOTO))->toBe(['Potret Ustaz Hadi']);
});

it('penerbit bisa menyunting alt foto tersimpan tanpa unggah ulang', function (): void {
    $staff = Staff::factory()->published()->create();
    adminPortalStorePhoto($staff, MediaCollection::STAFF_PHOTO, 'Alt lama');

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    $version = app(PageCache::class)->version();

    Livewire::test(EditStaff::class, ['record' => $staff->getRouteKey()])
        ->assertFormSet(['photo_alt' => 'Alt lama'])
        ->fillForm(['photo_alt' => 'Alt baru'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(adminPortalAlts($staff, MediaCollection::STAFF_PHOTO))->toBe(['Alt baru'])
        ->and(app(PageCache::class)->version())->toBeGreaterThan($version);
});

it('editor tidak bisa mengubah alt foto konten tayang', function (): void {
    $staff = Staff::factory()->published()->create();
    adminPortalStorePhoto($staff, MediaCollection::STAFF_PHOTO, 'Alt lama');

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::EditorKonten));

    Livewire::test(EditStaff::class, ['record' => $staff->getRouteKey()])
        ->set('data.photo_alt', 'Alt usulan')
        ->call('save')
        ->assertHasNoFormErrors();

    expect(adminPortalAlts($staff, MediaCollection::STAFF_PHOTO))->toBe(['Alt lama']);
});

dataset('galeri foto', [
    'album' => [CreateAlbum::class, Album::class, ['title' => 'Outing', 'category' => 'outing']],
    'fasilitas' => [CreateFacility::class, Facility::class, ['name' => 'Laboratorium']],
]);

it('mengunggah banyak foto galeri dengan alt bernomor', function (string $create, string $model, array $data): void {
    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    Livewire::test($create)
        ->fillForm([...$data, 'gallery' => [adminPortalJpeg('a.jpg'), adminPortalJpeg('b.jpg')]])
        ->call('create')
        ->assertHasFormErrors(['gallery_alt' => 'required']);

    Livewire::test($create)
        ->fillForm([...$data, 'gallery' => [adminPortalJpeg('a.jpg'), adminPortalJpeg('b.jpg')], 'gallery_alt' => 'Kegiatan'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(adminPortalAlts($model::query()->firstOrFail(), 'gallery'))->toBe(['Kegiatan, foto 1', 'Kegiatan, foto 2']);
})->with('galeri foto');

it('penerbit menyunting alt tiap foto galeri', function (): void {
    $album = Album::factory()->create(['status' => 'published']);
    adminPortalStorePhoto($album, MediaCollection::ALBUM_GALLERY, 'Satu');
    adminPortalStorePhoto($album, MediaCollection::ALBUM_GALLERY, 'Dua');
    $second = $album->fresh()?->getMedia(MediaCollection::ALBUM_GALLERY)->last();

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    Livewire::test(EditAlbum::class, ['record' => $album->getRouteKey()])
        ->set('data.gallery_alts.media-'.$second?->getKey().'.alt', 'Dua diperbaiki')
        ->call('save')
        ->assertHasNoFormErrors();

    expect(adminPortalAlts($album, MediaCollection::ALBUM_GALLERY))->toBe(['Satu', 'Dua diperbaiki']);
});

it('menolak alt kosong pada foto galeri tersimpan', function (): void {
    $album = Album::factory()->create(['status' => 'published']);
    adminPortalStorePhoto($album, MediaCollection::ALBUM_GALLERY, 'Satu');
    $media = $album->fresh()?->getFirstMedia(MediaCollection::ALBUM_GALLERY);

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    Livewire::test(EditAlbum::class, ['record' => $album->getRouteKey()])
        ->set('data.gallery_alts.media-'.$media?->getKey().'.alt', '')
        ->call('save')
        ->assertHasFormErrors(['gallery_alts.media-'.$media?->getKey().'.alt' => 'required']);
});

it('editor tidak bisa mengganti galeri album tayang', function (): void {
    $album = Album::factory()->create(['status' => 'published']);
    adminPortalStorePhoto($album, MediaCollection::ALBUM_GALLERY, 'Lama');

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::EditorKonten));

    Livewire::test(EditAlbum::class, ['record' => $album->getRouteKey()])
        ->set('data.gallery', [])
        ->fillForm(['title' => 'Usulan'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(adminPortalAlts($album, MediaCollection::ALBUM_GALLERY))->toBe(['Lama']);
});

it('menambah foto galeri fasilitas tanpa membuang foto utama', function (): void {
    $facility = Facility::query()->create([
        'name' => 'Masjid', 'description' => 'Ruang ibadah.', 'status' => 'published', 'sort_order' => 1,
    ]);
    adminPortalStorePhoto($facility, MediaCollection::FACILITY_PHOTO, 'Foto utama');

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    Livewire::test(EditFacility::class, ['record' => $facility->getRouteKey()])
        ->fillForm(['gallery' => [adminPortalJpeg('c.jpg')], 'gallery_alt' => 'Masjid'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(adminPortalAlts($facility, MediaCollection::FACILITY_GALLERY))->toBe(['Masjid, foto 1'])
        ->and(adminPortalAlts($facility, MediaCollection::FACILITY_PHOTO))->toBe(['Foto utama']);
});

it('menyerahkan alamat foto tersimpan yang satu asal dengan host admin', function (): void {
    // Admin berjalan di `admin.`, situs di apex, dan CSP admin hanya `'self'`:
    // foto beralamat apex diblokir dan kolom unggah tertahan di "Memuat".
    // `fake()` membuang `url` disk, jadi nilai dari konfigurasi dipasang kembali.
    Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
    $admin = 'https://admin.'.config('tiara.domain');
    URL::forceRootUrl($admin);
    // Skema harus ikut dipaksa: tanpa ini ia diambil dari `APP_URL` mesin yang menjalankan uji.
    URL::forceScheme('https');

    $staff = Staff::factory()->published()->create();
    adminPortalStorePhoto($staff, MediaCollection::STAFF_PHOTO, 'Foto');
    $album = Album::factory()->create(['status' => 'published']);
    adminPortalStorePhoto($album, MediaCollection::ALBUM_GALLERY, 'Satu');

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    // Alamat yang diambil komponen unggah lewat `fetch`.
    $page = Livewire::test(EditStaff::class, ['record' => $staff->getRouteKey()])->instance();
    $field = $page instanceof EditStaff ? ($page->getSchema('form')?->getFlatFields(withHidden: true)['photo'] ?? null) : null;
    $files = $field instanceof PhotoUpload ? array_values($field->getUploadedFiles() ?? []) : [];

    expect($files)->toHaveCount(1)
        ->and($files[0]['url'] ?? '')->toStartWith('/storage/');

    // Pratinjau pada daftar alt galeri.
    $previews = Livewire::test(EditAlbum::class, ['record' => $album->getRouteKey()])->get('data.gallery_alts');

    expect($previews)->toBeArray()->toHaveCount(1)
        ->and(array_values((array) $previews)[0]['url'])->toStartWith($admin.'/storage/');
});

it('menolak slug yang bentrok setelah dirapikan', function (string $create, Closure $existing, array $data): void {
    $existing();

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    Livewire::test($create)
        ->fillForm([...$data, 'slug' => 'Tentang Kami'])
        ->call('create')
        ->assertHasFormErrors(['slug']);
})->with([
    'halaman' => [CreatePage::class, fn () => Page::factory()->create(['slug' => 'tentang-kami']), ['title' => 'Baru', 'body_html' => '<p>x</p>']],
    'galeri' => [CreateAlbum::class, fn () => Album::factory()->create(['slug' => 'tentang-kami']), ['title' => 'Baru', 'category' => 'kbm']],
    'fasilitas' => [
        CreateFacility::class,
        fn () => Facility::query()->create(['name' => 'Lama', 'slug' => 'tentang-kami', 'status' => 'draft', 'sort_order' => 1]),
        ['name' => 'Baru'],
    ],
]);

it('menolak slug bentrok dengan album unit lain', function (): void {
    [$sdit, $tkit] = adminPortalUnits();
    Album::factory()->create(['slug' => 'outing', 'unit_id' => $tkit->getKey()]);

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::AdminUnit, $sdit));

    Livewire::test(CreateAlbum::class)
        ->fillForm(['title' => 'Outing', 'slug' => 'outing', 'category' => 'outing', 'unit_id' => $sdit->getKey()])
        ->call('create')
        ->assertHasFormErrors(['slug']);
});

it('menyimpan slug yang sudah dirapikan', function (): void {
    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    Livewire::test(CreatePage::class)
        ->fillForm(['title' => 'Profil', 'slug' => 'Profil Kami!', 'body_html' => '<p>x</p>'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Page::query()->firstOrFail()->slug)->toBe('profil-kami');
});

it('halaman bawaan tidak bisa diganti alamatnya atau dihapus', function (): void {
    $page = Page::factory()->create(['slug' => 'profil', 'status' => 'published']);
    $page->forceFill(['is_system' => true])->save();

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->assertFormFieldDisabled('slug')
        ->assertActionHidden('delete')
        ->fillForm(['title' => 'Profil yayasan'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->slug)->toBe('profil')
        ->and($page->title)->toBe('Profil yayasan');
});

it('menyanitasi isi halaman pada usulan editor', function (): void {
    $page = Page::factory()->create(['status' => 'published']);

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::EditorKonten));

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['body_html' => '<p>Aman</p><script>alert(1)</script>'])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()->forEntity('page', (int) $page->getKey())->firstOrFail();

    $body = (string) data_get($revision->snapshotData(), 'attributes.body_html');

    expect($body)->toContain('Aman');
    expect($body)->not->toContain('<script');
});

it('menolak tautan unduhan di luar daftar, juga pada usulan editor', function (): void {
    $record = Download::factory()->create(['status' => 'published']);

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::EditorKonten));

    Livewire::test(EditDownload::class, ['record' => $record->getRouteKey()])
        ->fillForm(['url' => 'https://contoh-jahat.example/brosur.pdf'])
        ->call('save')
        ->assertHasFormErrors(['url']);

    expect(ContentRevision::query()->count())->toBe(0);
});

it('menolak tanggal selesai sebelum mulai, juga pada usulan editor', function (): void {
    $record = Event::factory()->create(['status' => 'published', 'starts_on' => '2027-03-10']);

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::EditorKonten));

    Livewire::test(EditEvent::class, ['record' => $record->getRouteKey()])
        ->fillForm(['ends_on' => '2027-03-01'])
        ->call('save')
        ->assertHasFormErrors(['ends_on']);

    expect(ContentRevision::query()->count())->toBe(0);
});

dataset('halaman edit baru', [
    'halaman' => [EditPage::class, fn (): Model => Page::factory()->create(['status' => 'published'])],
    'galeri' => [EditAlbum::class, fn (): Model => Album::factory()->create(['status' => 'published'])],
    'guru & staf' => [EditStaff::class, fn (): Model => Staff::factory()->published()->create()],
    'prestasi' => [EditAchievement::class, fn (): Model => Achievement::factory()->create(['status' => 'published'])],
    'agenda' => [EditEvent::class, fn (): Model => Event::factory()->create(['status' => 'published'])],
    'unduhan' => [EditDownload::class, fn (): Model => Download::factory()->create(['status' => 'published'])],
]);

it('hanya penerbit yang bisa menghapus', function (string $edit, Model $record): void {
    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::EditorKonten));

    Livewire::test($edit, ['record' => $record->getRouteKey()])->assertActionHidden('delete');

    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    Livewire::test($edit, ['record' => $record->getRouteKey()])->callAction('delete');

    expect($record->newQueryWithoutScopes()->whereKey($record->getKey())->exists())->toBeFalse();
})->with('halaman edit baru');

it('urut-tarik oleh penerbit menaikkan versi konten', function (string $list, Closure $make): void {
    $first = $make(10);
    $second = $make(20);

    /** @var TestCase $this */
    $this->actingAs(adminPortalUser(Role::SuperAdmin));

    $version = app(PageCache::class)->version();

    Livewire::test($list)->call('reorderTable', [$second->getKey(), $first->getKey()]);

    expect((int) $second->refresh()->sort_order)->toBe(1)
        ->and((int) $first->refresh()->sort_order)->toBe(2)
        ->and(app(PageCache::class)->version())->toBeGreaterThan($version);
})->with([
    'halaman' => [ListPages::class, fn (int $order) => Page::factory()->create(['status' => 'published', 'sort_order' => $order])],
    'galeri' => [ListAlbums::class, fn (int $order) => Album::factory()->create(['status' => 'published', 'sort_order' => $order])],
    'guru & staf' => [ListStaff::class, fn (int $order) => Staff::factory()->published()->create(['sort_order' => $order])],
    'prestasi' => [ListAchievements::class, fn (int $order) => Achievement::factory()->create(['status' => 'published', 'sort_order' => $order])],
    'agenda' => [ListEvents::class, fn (int $order) => Event::factory()->create(['status' => 'published', 'sort_order' => $order])],
    'unduhan' => [ListDownloads::class, fn (int $order) => Download::factory()->create(['status' => 'published', 'sort_order' => $order])],
    'pengumuman' => [ListAnnouncements::class, fn (int $order) => Announcement::factory()->ticker()->published()->create(['sort_order' => $order])],
]);

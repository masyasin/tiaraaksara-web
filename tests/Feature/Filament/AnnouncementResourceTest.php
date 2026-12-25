<?php

declare(strict_types=1);

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Enums\AnnouncementState;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\Announcement;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Services\Announcements;
use App\Domain\Content\Services\PageDataService;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('public');

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
    // Sabtu 26 Desember 2026, 10.00 WIB.
    $this->travelTo('2026-12-26 03:00:00');
});

function annUser(Role $role, Unit ...$units): User
{
    $user = User::factory()->create(['all_units' => $units === [], 'must_change_password' => false]);
    $user->assignRole($role->value);

    foreach ($units as $unit) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function annLive(string $title, array $overrides = []): Announcement
{
    return Announcement::factory()->published()->create(['title' => $title, ...$overrides]);
}

function annEdit(Announcement $record): mixed
{
    return Livewire::test(EditAnnouncement::class, ['record' => $record->getRouteKey()]);
}

it('menaruh menu Pengumuman di grup Konten', function (): void {
    expect(Filament::getPanel('admin')->getResources())->toContain(AnnouncementResource::class)
        ->and(AnnouncementResource::getNavigationLabel())->toBe('Pengumuman')
        ->and(AnnouncementResource::getNavigationGroup())->toBe(NavigationGroup::Konten);
});

it('penerbit membuat popup bergambar yang langsung tampil', function (): void {
    /** @var TestCase $this */
    $this->actingAs(annUser(Role::AdminYayasan));

    Livewire::test(CreateAnnouncement::class)
        ->fillForm([
            'type' => 'popup',
            'title' => 'Selamat Tahun Baru',
            'body' => 'Semoga penuh berkah.',
            'photo' => [UploadedFile::fake()->image('ucapan.jpg', 1200, 800)],
            'photo_alt' => 'Kartu ucapan',
            'status' => 'published',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $popup = app(PageDataService::class)->build()['site']['popups'][0];

    expect($popup['title'])->toBe('Selamat Tahun Baru')
        ->and($popup['image']['alt'])->toBe('Kartu ucapan')
        ->and(Announcement::query()->sole()->is_active)->toBeTrue()
        ->and(Media::query()->sole()->collection_name)->toBe(MediaCollection::POPUP_IMAGE)
        ->and(Media::query()->sole()->model_type)->toBe('announcement');
});

it('editor selalu membuat draf', function (): void {
    /** @var TestCase $this */
    $this->actingAs(annUser(Role::EditorKonten));

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['type' => 'ticker', 'title' => 'Libur semester', 'status' => 'published'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Announcement::query()->sole()->status->value)->toBe('draft');
});

it('admin unit hanya membuat dan melihat pengumuman unitnya', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $tkit = Unit::factory()->create(['slug' => 'tkit']);
    $semua = annLive('semua situs');
    $lain = annLive('tkit', ['unit_id' => $tkit->getKey()]);

    /** @var TestCase $this */
    $this->actingAs(annUser(Role::AdminUnit, $sdit));

    $form = ['type' => 'ticker', 'title' => 'Libur semester'];

    Livewire::test(CreateAnnouncement::class)
        ->fillForm([...$form, 'unit_id' => $tkit->getKey()])
        ->call('create')
        ->assertHasFormErrors(['unit_id']);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm([...$form, 'unit_id' => null])
        ->call('create')
        ->assertHasFormErrors(['unit_id' => 'required']);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm([...$form, 'unit_id' => $sdit->getKey()])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(ListAnnouncements::class)
        ->assertCanSeeTableRecords([Announcement::query()->where('unit_id', $sdit->getKey())->sole()])
        ->assertCanNotSeeTableRecords([$semua, $lain]);
});

it('memvalidasi judul, tautan, urutan tanggal, dan alt foto', function (): void {
    /** @var TestCase $this */
    $this->actingAs(annUser(Role::AdminYayasan));

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['type' => 'popup', 'title' => ''])
        ->call('create')
        ->assertHasFormErrors(['title' => 'required']);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm([
            'type' => 'popup',
            'title' => 'Libur',
            'link_label' => 'Buka',
            'link_url' => 'javascript:alert(1)',
            'starts_on' => '2026-12-28',
            'ends_on' => '2026-12-27',
            'photo' => [UploadedFile::fake()->image('ucapan.jpg', 1200, 800)],
        ])
        ->call('create')
        ->assertHasFormErrors(['link_url', 'ends_on', 'photo_alt' => 'required']);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['type' => 'popup', 'title' => 'Libur', 'link_url' => '/agenda'])
        ->call('create')
        ->assertHasFormErrors(['link_label']);

    expect(Announcement::query()->count())->toBe(0);
});

it('menerima tanggal selesai tanpa tanggal mulai', function (): void {
    /** @var TestCase $this */
    $this->actingAs(annUser(Role::AdminYayasan));

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['type' => 'ticker', 'title' => 'Libur', 'ends_on' => '2026-12-31'])
        ->call('create')
        ->assertHasNoFormErrors();
});

it('perubahan editor pada pengumuman tayang menunggu persetujuan', function (): void {
    $item = annLive('Libur semester');
    $editor = annUser(Role::EditorKonten);
    $admin = annUser(Role::AdminYayasan);

    /** @var TestCase $this */
    $this->actingAs($editor);

    annEdit($item)->fillForm(['is_active' => false])->call('save')->assertHasNoFormErrors();

    expect($item->refresh()->is_active)->toBeTrue();

    $revision = ContentRevision::query()->sole();
    $this->actingAs($admin);
    app(ApproveRevision::class)->handle($revision, $admin);

    expect($item->refresh()->is_active)->toBeFalse();
});

it('mencatat riwayat saat penerbit menyimpan, dan menghapus tanpa membuang data', function (): void {
    $item = annLive('Libur semester');

    /** @var TestCase $this */
    $this->actingAs(annUser(Role::SuperAdmin));

    annEdit($item)->fillForm(['title' => 'Libur diperpanjang'])->call('save')->assertHasNoFormErrors();

    expect(ContentRevision::query()->where('revisable_type', 'announcement')->count())->toBe(1);

    annEdit($item)->callAction('delete');

    expect(Announcement::query()->count())->toBe(0)
        ->and(Announcement::withTrashed()->count())->toBe(1);
});

it('hanya penerbit yang bisa menghapus', function (): void {
    $item = annLive('Libur semester');

    /** @var TestCase $this */
    $this->actingAs(annUser(Role::EditorKonten));

    annEdit($item)->assertActionHidden('delete');
});

it('memberi label keadaan tiap pengumuman', function (array $attributes, AnnouncementState $state): void {
    $item = Announcement::factory()->published()->create($attributes);

    expect(app(Announcements::class)->state($item))->toBe($state);
})->with([
    'tayang' => [[], AnnouncementState::Live],
    'terjadwal' => [['starts_on' => '2027-01-01'], AnnouncementState::Scheduled],
    'berakhir' => [['ends_on' => '2026-12-25'], AnnouncementState::Ended],
    'nonaktif' => [['is_active' => false], AnnouncementState::Inactive],
    'draf' => [['status' => 'draft'], AnnouncementState::Draft],
]);

it('menandai popup yang tertutup popup lain', function (): void {
    $lama = annLive('lama', ['starts_on' => '2026-12-01']);
    $baru = annLive('baru', ['starts_on' => '2026-12-20']);
    $teks = annLive('teks', ['type' => 'ticker', 'starts_on' => '2026-12-01']);

    $service = app(Announcements::class);

    expect($service->state($lama))->toBe(AnnouncementState::Covered)
        ->and($service->state($baru))->toBe(AnnouncementState::Live)
        ->and($service->state($teks))->toBe(AnnouncementState::Live);
});

it('popup semua situs tetap tayang walau di satu unit tertutup popup unit', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $semua = annLive('semua', ['starts_on' => '2026-12-01']);
    annLive('sdit', ['unit_id' => $sdit->getKey(), 'starts_on' => '2026-12-20']);

    expect(app(Announcements::class)->state($semua))->toBe(AnnouncementState::Live);
});

it('memberi tahu di form bila ada popup lain yang aktif pada waktu yang sama', function (): void {
    annLive('Ucapan Tahun Baru', ['starts_on' => '2026-12-20']);
    $lama = annLive('Open House', ['starts_on' => '2026-12-01']);

    /** @var TestCase $this */
    $this->actingAs(annUser(Role::AdminYayasan));

    annEdit($lama)
        ->assertSee('Ada popup lain yang aktif pada waktu yang sama')
        ->assertSee('Ucapan Tahun Baru')
        ->assertSee('Yang muncul: popup «Ucapan Tahun Baru»')
        // Dimatikan: tidak bentrok lagi.
        ->fillForm(['is_active' => false])
        ->assertDontSee('Ada popup lain yang aktif');
});

it('memberi tahu di form pembuatan begitu jadwalnya bentrok', function (): void {
    annLive('Open House', ['starts_on' => '2026-12-01', 'ends_on' => '2026-12-31']);

    /** @var TestCase $this */
    $this->actingAs(annUser(Role::AdminYayasan));

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['type' => 'popup', 'starts_on' => '2027-01-05'])
        ->assertDontSee('Ada popup lain yang aktif')
        ->fillForm(['starts_on' => '2026-12-28'])
        ->assertSee('Ada popup lain yang aktif pada waktu yang sama')
        ->assertSee('Yang muncul: popup ini')
        ->fillForm(['type' => 'ticker'])
        ->assertDontSee('Ada popup lain yang aktif');
});

it('tidak menganggap bentrok popup dua unit yang berbeda', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $tkit = Unit::factory()->create(['slug' => 'tkit']);
    annLive('popup SDIT', ['unit_id' => $sdit->getKey()]);
    $item = annLive('popup TKIT', ['unit_id' => $tkit->getKey()]);

    /** @var TestCase $this */
    $this->actingAs(annUser(Role::AdminYayasan));

    annEdit($item)->assertDontSee('Ada popup lain yang aktif');

    Livewire::test(ListAnnouncements::class)->assertDontSee('popup aktif bersamaan');
});

it('admin unit diberi tahu bila popupnya bentrok dengan popup semua situs', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit', 'short_name' => 'SDIT']);
    annLive('Ucapan yayasan', ['starts_on' => '2026-12-20']);
    $item = annLive('Lomba SDIT', ['unit_id' => $sdit->getKey(), 'starts_on' => '2026-12-01']);

    /** @var TestCase $this */
    $this->actingAs(annUser(Role::AdminUnit, $sdit));

    annEdit($item)->assertSee('Yang muncul: popup «Ucapan yayasan»');

    Livewire::test(ListAnnouncements::class)
        ->assertSee('2 popup aktif bersamaan')
        ->assertSee('Di situs SDIT');
});

it('mengirim notifikasi peringatan setelah menyimpan popup yang bentrok', function (): void {
    annLive('Open House', ['starts_on' => '2026-12-01']);

    /** @var TestCase $this */
    $this->actingAs(annUser(Role::AdminYayasan));

    $judul = 'Ada popup lain yang aktif pada waktu yang sama';

    // Jadwal tidak bertumpuk: tidak ada peringatan.
    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['type' => 'popup', 'title' => 'Sudah lewat', 'ends_on' => '2026-11-30', 'status' => 'published'])
        ->call('create')
        ->assertNotNotified($judul);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['type' => 'popup', 'title' => 'Tahun Baru', 'starts_on' => '2026-12-20', 'status' => 'published'])
        ->call('create')
        ->assertNotified($judul);

    annEdit(Announcement::query()->where('title', 'Tahun Baru')->sole())
        ->fillForm(['title' => 'Tahun Baru 2027'])
        ->call('save')
        ->assertNotified($judul);

    annEdit(Announcement::query()->where('title', 'Tahun Baru 2027')->sole())
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertNotNotified($judul);
});

it('memberi tahu di daftar bila dua popup sedang tayang bersamaan', function (): void {
    annLive('Ucapan Tahun Baru', ['starts_on' => '2026-12-20']);

    /** @var TestCase $this */
    $this->actingAs(annUser(Role::AdminYayasan));

    Livewire::test(ListAnnouncements::class)->assertDontSee('popup aktif bersamaan');

    annLive('Open House', ['starts_on' => '2026-12-01']);

    Livewire::test(ListAnnouncements::class)
        ->assertSee('2 popup aktif bersamaan')
        ->assertSee('yang muncul «Ucapan Tahun Baru»')
        ->assertSee('Tertimpa');
});

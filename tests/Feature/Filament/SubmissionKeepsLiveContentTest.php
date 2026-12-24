<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\Testimonial;
use App\Filament\Resources\Facilities\Pages\EditFacility;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Units\Pages\EditUnit;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/*
 * BR-003, 06 §4: "Ajukan perubahan" tidak boleh menyentuh konten yang sudah
 * tayang. Foto, pilihan unit, dan program tersimpan lewat relasi form, jadi
 * diuji terpisah dari atribut biasa.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('public');

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

function liveEditor(): User
{
    $user = User::factory()->create(['all_units' => true]);
    $user->assignRole(Role::EditorKonten->value);

    return $user;
}

function livePhoto(Facility|Testimonial|Post|Unit $record, string $collection): void
{
    $file = UploadedFile::fake()->image('lama.jpg', 1200, 800);
    $info = app(MediaValidator::class)->inspect($file, $collection);
    $record->storeValidatedPhoto($file, $collection, $info, 'Foto lama');
}

/**
 * @return list<string>
 */
function livePhotoAlts(Facility|Testimonial|Post|Unit $record, string $collection): array
{
    return $record->fresh()
        ?->getMedia($collection)
        ->map(static fn ($media): string => (string) $media->getCustomProperty('alt'))
        ->values()
        ->all() ?? [];
}

/**
 * @return list<int>
 */
function liveUnitIds(Facility|Testimonial|Post $record): array
{
    return $record->units()->pluck('units.id')->map(static fn ($id): int => (int) $id)->sort()->values()->all();
}

dataset('konten tayang berfoto', [
    'fasilitas' => [
        fn (): Facility => Facility::query()->create([
            'name' => 'Perpustakaan', 'description' => 'Ruang baca.', 'status' => 'published', 'sort_order' => 1,
        ]),
        EditFacility::class, 'photo', 'photo_alt', MediaCollection::FACILITY_PHOTO,
    ],
    'testimoni' => [
        fn (): Testimonial => Testimonial::query()->create([
            'person_name' => 'Ibu Sari', 'person_role' => 'Wali murid', 'summary' => 'Nyaman.',
            'consent_on_file' => true, 'status' => 'published', 'sort_order' => 1,
        ]),
        EditTestimonial::class, 'photo', 'photo_alt', MediaCollection::TESTIMONIAL_PHOTO,
    ],
    'berita' => [
        fn (): Post => Post::factory()->create(['status' => 'published', 'published_at' => now()->subDay()]),
        EditPost::class, 'cover', 'cover_alt', MediaCollection::POST_COVER,
    ],
]);

it('tidak mengganti foto tayang saat editor mengajukan perubahan', function (
    Closure $make,
    string $page,
    string $field,
    string $altField,
    string $collection,
): void {
    $record = $make();
    livePhoto($record, $collection);

    /** @var TestCase $this */
    $this->actingAs(liveEditor());

    Livewire::test($page, ['record' => $record->getRouteKey()])
        ->fillForm([$altField => 'Foto usulan', $field => [UploadedFile::fake()->image('baru.jpg', 1200, 800)]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(livePhotoAlts($record, $collection))->toBe(['Foto lama'])
        ->and(ContentRevision::query()->where('status', 'submitted')->count())->toBe(1);
})->with('konten tayang berfoto');

it('tidak mengubah pilihan unit tayang, tetapi mengajukannya', function (
    Closure $make,
    string $page,
): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $tkit = Unit::factory()->create(['slug' => 'tkit']);
    $record = $make();
    $record->units()->sync([$sdit->getKey()]);

    /** @var TestCase $this */
    $this->actingAs(liveEditor());

    Livewire::test($page, ['record' => $record->getRouteKey()])
        ->fillForm(['units' => [$tkit->getKey()]])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()->where('status', 'submitted')->firstOrFail();

    expect(liveUnitIds($record))->toBe([$sdit->getKey()])
        ->and(array_column((array) data_get($revision->snapshotData(), 'pivots.units'), 'id'))->toBe([$tkit->getKey()]);

    $yayasan = User::factory()->create(['all_units' => true]);
    $yayasan->assignRole(Role::SuperAdmin->value);
    $this->actingAs($yayasan);
    app(ApproveRevision::class)->handle($revision, $yayasan);

    expect(liveUnitIds($record))->toBe([$tkit->getKey()]);
})->with('konten tayang berfoto');

it('tidak mengganti foto halaman unit saat editor mengajukan perubahan', function (): void {
    $unit = Unit::factory()->create(['slug' => 'smkit']);
    livePhoto($unit, MediaCollection::UNIT_HERO2);

    /** @var TestCase $this */
    $this->actingAs(liveEditor());

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(['hero2_alt' => 'Foto usulan', 'hero2_photo' => [UploadedFile::fake()->image('baru.jpg', 1200, 800)]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(livePhotoAlts($unit, MediaCollection::UNIT_HERO2))->toBe(['Foto lama']);
});

it('tidak menulis program unit saat editor mengajukan perubahan', function (): void {
    $unit = Unit::factory()->create(['slug' => 'smkit']);

    /** @var TestCase $this */
    $this->actingAs(liveEditor());

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(['programs' => [['title' => 'Program usulan', 'description' => 'Belum disetujui.']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($unit->programs()->count())->toBe(0);
});

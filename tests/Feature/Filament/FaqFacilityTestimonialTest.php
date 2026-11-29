<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Testimonial;
use App\Filament\Resources\Facilities\FacilityResource;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

/**
 * @return array{0: Unit, 1: Unit}
 */
function faqTestUnits(): array
{
    return [
        Unit::factory()->create(['slug' => 'sdit']),
        Unit::factory()->create(['slug' => 'tkit']),
    ];
}

function faqTestUser(Role $role, ?Unit $unit = null, bool $allUnits = false): User
{
    $user = User::factory()->create(['all_units' => $allUnits, 'must_change_password' => false]);
    $user->assignRole($role->value);

    if ($unit !== null) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

it('menolak menerbitkan testimoni tanpa izin publikasi', function (): void {
    [$sdit] = faqTestUnits();

    $testimonial = Testimonial::query()->create([
        'person_name' => 'Ibu Aisyah',
        'person_role' => 'Wali murid SDIT',
        'summary' => 'Sekolahnya nyaman dan gurunya ramah.',
        'consent_on_file' => false,
        'status' => PublishStatus::Draft->value,
        'sort_order' => 1,
    ]);
    $testimonial->units()->attach($sdit->getKey());

    $yayasan = faqTestUser(Role::SuperAdmin, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(EditTestimonial::class, ['record' => $testimonial->getRouteKey()])
        ->fillForm(['status' => PublishStatus::Published->value])
        ->call('save')
        ->assertHasFormErrors(['consent_on_file']);

    expect($testimonial->refresh()->status)->toBe(PublishStatus::Draft)
        ->and(ContentRevision::query()->forEntity('testimonial', (int) $testimonial->getKey())->count())->toBe(0);
});

it('menerbitkan testimoni setelah izin publikasi tersimpan', function (): void {
    [$sdit] = faqTestUnits();

    $testimonial = Testimonial::query()->create([
        'person_name' => 'Bapak Hasan',
        'person_role' => 'Alumni SMKIT',
        'summary' => 'Bekal keagamaan dan keterampilannya terasa saat bekerja.',
        'consent_on_file' => true,
        'status' => PublishStatus::Draft->value,
        'sort_order' => 2,
    ]);
    $testimonial->units()->attach($sdit->getKey());

    $yayasan = faqTestUser(Role::SuperAdmin, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(EditTestimonial::class, ['record' => $testimonial->getRouteKey()])
        ->fillForm(['status' => PublishStatus::Published->value])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()
        ->forEntity('testimonial', (int) $testimonial->getKey())
        ->first();

    expect($testimonial->refresh()->status)->toBe(PublishStatus::Published)
        ->and($revision)->not->toBeNull()
        ->and($revision?->status)->toBe(RevisionStatus::Approved);
});

it('hanya mengizinkan admin unit melihat fasilitas milik unit lain', function (): void {
    [$sdit, $tkit] = faqTestUnits();

    $shared = Facility::query()->create([
        'name' => 'Masjid bersama',
        'description' => 'Dipakai SDIT dan TKIT.',
        'is_featured' => true,
        'status' => PublishStatus::Published->value,
        'sort_order' => 1,
    ]);
    $shared->units()->attach([
        $sdit->getKey() => ['sort_order' => 1],
        $tkit->getKey() => ['sort_order' => 2],
    ]);

    $tkitOnly = Facility::query()->create([
        'name' => 'Ruang bermain TKIT',
        'description' => 'Khusus TKIT.',
        'is_featured' => false,
        'status' => PublishStatus::Published->value,
        'sort_order' => 2,
    ]);
    $tkitOnly->units()->attach($tkit->getKey());

    $adminSdit = faqTestUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    expect($adminSdit->can('view', $shared))->toBeTrue()
        ->and($adminSdit->can('update', $shared))->toBeFalse()
        ->and(FacilityResource::canEdit($shared))->toBeFalse()
        ->and(Facility::query()->whereKey($shared->getKey())->exists())->toBeTrue()
        ->and(Facility::query()->whereKey($tkitOnly->getKey())->exists())->toBeFalse()
        ->and($adminSdit->can('view', $tkitOnly))->toBeFalse();
});

it('membatasi FAQ pada unit scope dan mengajukan revisi tanpa mengubah konten', function (): void {
    [$sdit, $tkit] = faqTestUnits();

    $sditFaq = Faq::factory()->forUnit($sdit)->create(['question' => 'Jam berapa masuk SDIT?']);
    $tkitFaq = Faq::factory()->forUnit($tkit)->create(['question' => 'Jam berapa masuk TKIT?']);
    $umumFaq = Faq::factory()->create(['question' => 'Kapan pendaftaran dibuka?']);

    $editor = faqTestUser(Role::EditorKonten, $sdit);

    /** @var TestCase $this */
    $this->actingAs($editor);

    $visibleIds = Faq::query()->pluck('id')->all();

    expect($visibleIds)->toContain($sditFaq->getKey())
        ->and($visibleIds)->not->toContain($tkitFaq->getKey())
        ->and($visibleIds)->not->toContain($umumFaq->getKey())
        ->and($editor->can('view', $tkitFaq))->toBeFalse()
        ->and($editor->can('view', $umumFaq))->toBeFalse();

    Livewire::test(EditFaq::class, ['record' => $sditFaq->getRouteKey()])
        ->fillForm(['question' => 'Jam berapa masuk SDIT dan TKIT?'])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()
        ->forEntity('faq', (int) $sditFaq->getKey())
        ->first();
    $snapshot = $revision?->snapshotData();

    expect($sditFaq->refresh()->question)->toBe('Jam berapa masuk SDIT?')
        ->and($revision)->not->toBeNull()
        ->and($revision?->status)->toBe(RevisionStatus::Submitted)
        ->and($snapshot['attributes']['question'] ?? null)->toBe('Jam berapa masuk SDIT dan TKIT?');
});

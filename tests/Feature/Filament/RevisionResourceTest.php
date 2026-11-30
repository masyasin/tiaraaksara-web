<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\SiteSetting;
use App\Filament\Resources\Revisions\RevisionResource;
use App\Filament\Resources\Revisions\Tables\RevisionsTable;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
function revisionTestUnits(): array
{
    return [
        Unit::factory()->create(['slug' => 'sdit']),
        Unit::factory()->create(['slug' => 'tkit']),
    ];
}

function revisionTestUser(Role $role, ?Unit $unit = null, bool $allUnits = false): User
{
    $user = User::factory()->create(['all_units' => $allUnits, 'must_change_password' => false]);
    $user->assignRole($role->value);

    if ($unit !== null) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

function revisionFor(Unit $unit, ?User $submitter = null): ContentRevision
{
    $faq = Faq::factory()->forUnit($unit)->create();

    return ContentRevision::query()->create([
        'revisable_type' => 'faq',
        'revisable_id' => $faq->getKey(),
        'unit_id' => $unit->getKey(),
        'action' => RevisionAction::Update,
        'status' => RevisionStatus::Submitted,
        'snapshot' => ['attributes' => ['question' => 'Usulan?'], 'pivots' => [], 'media' => []],
        'submitted_by' => ($submitter ?? User::factory()->create())->getKey(),
    ]);
}

it('admin SDIT membuka antrean hanya melihat revisi SDIT', function (): void {
    [$sdit, $tkit] = revisionTestUnits();

    $sditRevision = revisionFor($sdit);
    $tkitRevision = revisionFor($tkit);

    $adminSdit = revisionTestUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    $visibleIds = RevisionResource::getEloquentQuery()->pluck('id')->all();

    expect($visibleIds)->toContain($sditRevision->getKey())
        ->and($visibleIds)->not->toContain($tkitRevision->getKey());
});

it('editor tanpa content.publish hanya melihat revisi yang ia ajukan sendiri', function (): void {
    [$sdit] = revisionTestUnits();

    $editorA = revisionTestUser(Role::EditorKonten, $sdit);
    $editorB = revisionTestUser(Role::EditorKonten, $sdit);

    $ownRevision = revisionFor($sdit, $editorA);
    $otherRevision = revisionFor($sdit, $editorB);

    /** @var TestCase $this */
    $this->actingAs($editorA);

    $visibleIds = RevisionResource::getEloquentQuery()->pluck('id')->all();

    expect($visibleIds)->toContain($ownRevision->getKey())
        ->and($visibleIds)->not->toContain($otherRevision->getKey());
});

it('admin unit melihat semua revisi dalam scope, bukan hanya miliknya', function (): void {
    [$sdit] = revisionTestUnits();

    $editor = revisionTestUser(Role::EditorKonten, $sdit);
    $admin = revisionTestUser(Role::AdminUnit, $sdit);

    $revision = revisionFor($sdit, $editor);

    /** @var TestCase $this */
    $this->actingAs($admin);

    expect(RevisionResource::getEloquentQuery()->pluck('id')->all())->toContain($revision->getKey())
        ->and($admin->can('review', $revision))->toBeTrue();
});

it('four-eyes aktif: aksi tinjau tidak tersedia saat admin menyetujui revisinya sendiri', function (): void {
    [$sdit] = revisionTestUnits();

    SiteSetting::query()->create([
        'unit_id' => null,
        'setting_key' => SiteSetting::FOUR_EYES,
        'value' => true,
    ]);

    $admin = revisionTestUser(Role::AdminUnit, $sdit);
    $revision = revisionFor($sdit, $admin);

    expect($admin->can('review', $revision))->toBeFalse();
});

it('four-eyes tidak aktif: admin boleh meninjau revisinya sendiri', function (): void {
    [$sdit] = revisionTestUnits();

    $admin = revisionTestUser(Role::AdminUnit, $sdit);
    $revision = revisionFor($sdit, $admin);

    expect($admin->can('review', $revision))->toBeTrue();
});

it('badge tab menunggu hanya menghitung revisi dalam scope, tidak membocorkan unit lain', function (): void {
    [$sdit, $tkit] = revisionTestUnits();

    revisionFor($sdit);
    revisionFor($sdit);
    revisionFor($tkit);

    $adminSdit = revisionTestUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    expect(RevisionsTable::tabs()['menunggu']->getBadge())->toBe('2');
});

it('admin unit lain tidak dapat meninjau revisi di luar scope', function (): void {
    [$sdit, $tkit] = revisionTestUnits();

    $adminSdit = revisionTestUser(Role::AdminUnit, $sdit);
    $tkitRevision = revisionFor($tkit);

    expect($adminSdit->can('review', $tkitRevision))->toBeFalse()
        ->and($adminSdit->can('view', $tkitRevision))->toBeFalse();
});

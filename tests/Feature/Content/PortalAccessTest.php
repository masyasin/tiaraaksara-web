<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Actions\RollbackRevision;
use App\Domain\Content\Actions\SubmitRevision;
use App\Domain\Content\Models\Achievement;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Event;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Staff;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
});

function pmUser(Role $role, ?Unit $unit = null): User
{
    $user = User::factory()->create(['all_units' => $unit === null, 'must_change_password' => false]);
    $user->assignRole($role->value);

    if ($unit !== null) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

/**
 * @return array{0: Unit, 1: Unit}
 */
function pmUnits(): array
{
    return [Unit::factory()->create(['slug' => 'sdit']), Unit::factory()->create(['slug' => 'tkit'])];
}

dataset('konten satu unit', [
    'album' => [Album::class],
    'prestasi' => [Achievement::class],
    'agenda' => [Event::class],
    'unduhan' => [Download::class],
]);

it('membatasi konten satu unit pada scope pengguna (06 §1.3)', function (string $class): void {
    /** @var class-string<Album|Achievement|Event|Download> $class */
    /** @var TestCase $this */
    [$sdit, $tkit] = pmUnits();
    $own = $class::factory()->forUnit($sdit)->create();
    $foreign = $class::factory()->forUnit($tkit)->create();
    $foundation = $class::factory()->create();

    $admin = pmUser(Role::AdminUnit, $sdit);
    $this->actingAs($admin);

    expect($class::query()->pluck('id')->all())->toBe([$own->getKey()])
        ->and($admin->can('update', $own))->toBeTrue()
        ->and($admin->can('publish', $own))->toBeTrue()
        ->and($admin->can('delete', $own))->toBeTrue()
        ->and($admin->can('view', $foreign))->toBeFalse()
        ->and($admin->can('update', $foreign))->toBeFalse()
        ->and($admin->can('view', $foundation))->toBeFalse()
        ->and($admin->can('publish', $foundation))->toBeFalse();

    $editor = pmUser(Role::EditorKonten, $sdit);

    expect($editor->can('create', $class))->toBeTrue()
        ->and($editor->can('update', $own))->toBeTrue()
        ->and($editor->can('publish', $own))->toBeFalse()
        ->and($editor->can('delete', $own))->toBeFalse()
        ->and($editor->can('deleteAny', $class))->toBeFalse()
        ->and($editor->can('reorder', $class))->toBeFalse();

    $central = pmUser(Role::AdminYayasan);
    $this->actingAs($central);

    expect($class::query()->count())->toBe(3)
        ->and($central->can('publish', $foundation))->toBeTrue();
})->with('konten satu unit');

it('memperlakukan staf sebagai konten multi-unit (BR-014)', function (): void {
    /** @var TestCase $this */
    [$sdit, $tkit] = pmUnits();
    $own = Staff::factory()->forUnits($sdit)->create();
    $shared = Staff::factory()->forUnits($sdit, $tkit)->create();
    $foreign = Staff::factory()->forUnits($tkit)->create();
    $foundation = Staff::factory()->create();

    $admin = pmUser(Role::AdminUnit, $sdit);
    $this->actingAs($admin);

    expect(Staff::query()->orderBy('id')->pluck('id')->all())->toBe([$own->getKey(), $shared->getKey()])
        ->and($admin->can('update', $own))->toBeTrue()
        ->and($admin->can('view', $shared))->toBeTrue()
        ->and($admin->can('update', $shared))->toBeFalse()
        ->and($admin->can('publish', $shared))->toBeFalse()
        ->and($admin->can('delete', $shared))->toBeFalse()
        ->and($admin->can('view', $foreign))->toBeFalse()
        ->and($admin->can('view', $foundation))->toBeFalse()
        ->and($admin->can('reorder', Staff::class))->toBeFalse();
});

it('membuka halaman hanya untuk pemegang all_units (06 §1.4)', function (): void {
    /** @var TestCase $this */
    [$sdit] = pmUnits();
    $page = Page::factory()->create();
    $system = Page::factory()->system()->create();

    $unitAdmin = pmUser(Role::AdminUnit, $sdit);
    $this->actingAs($unitAdmin);

    expect(Page::query()->count())->toBe(0)
        ->and($unitAdmin->can('viewAny', Page::class))->toBeFalse()
        ->and($unitAdmin->can('create', Page::class))->toBeFalse()
        ->and($unitAdmin->can('update', $page))->toBeFalse();

    $central = pmUser(Role::AdminYayasan);
    $this->actingAs($central);

    expect(Page::query()->count())->toBe(2)
        ->and($central->can('update', $page))->toBeTrue()
        ->and($central->can('delete', $page))->toBeTrue()
        ->and($central->can('update', $system))->toBeTrue()
        ->and($central->can('delete', $system))->toBeFalse();

    $editor = pmUser(Role::EditorKonten);

    expect($editor->can('update', $page))->toBeTrue()
        ->and($editor->can('publish', $page))->toBeFalse()
        ->and($editor->can('delete', $page))->toBeFalse();
});

it('mengizinkan teks seksi per jenjang hanya disunting pemegang all_units', function (): void {
    [$sdit] = pmUnits();
    $section = ContentBlock::query()->create(['unit_id' => $sdit->getKey(), 'block_type' => 'section', 'title' => 'Sambutan', 'status' => 'published']);
    $other = ContentBlock::query()->create(['unit_id' => $sdit->getKey(), 'block_type' => 'hero', 'title' => 'Slide', 'status' => 'draft']);

    $central = pmUser(Role::AdminYayasan);
    $unitAdmin = pmUser(Role::AdminUnit, $sdit);

    expect($central->can('view', $section))->toBeTrue()
        ->and($central->can('update', $section))->toBeTrue()
        ->and($central->can('publish', $section))->toBeTrue()
        ->and($central->can('update', $other))->toBeFalse()
        ->and($unitAdmin->can('view', $section))->toBeFalse()
        ->and($unitAdmin->can('update', $section))->toBeFalse();

    // Revisinya konten yayasan: admin unit tidak boleh meninjaunya.
    $revision = app(SubmitRevision::class)->handle($section, pmUser(Role::EditorKonten));

    expect($revision->unit_id)->toBeNull()
        ->and($unitAdmin->can('review', $revision))->toBeFalse()
        ->and($central->can('review', $revision))->toBeTrue();
});

dataset('model berevisi', [
    'halaman' => [Page::class, 'title', 'page'],
    'album' => [Album::class, 'title', 'album'],
    'staf' => [Staff::class, 'name', 'staff'],
    'prestasi' => [Achievement::class, 'title', 'achievement'],
    'agenda' => [Event::class, 'title', 'event'],
    'unduhan' => [Download::class, 'title', 'download'],
]);

it('menjalankan ajukan, setujui, dan pulihkan tanpa mengubah situs sebelum disetujui', function (string $class, string $field, string $alias): void {
    /** @var class-string<Page|Album|Staff|Achievement|Event|Download> $class */
    $record = $class::factory()->published()->create([$field => 'Versi terbit']);
    $editor = pmUser(Role::EditorKonten);
    $reviewer = pmUser(Role::AdminYayasan);

    $snapshot = $record->buildSubmissionSnapshot([$field => 'Versi usulan']);
    $revision = app(SubmitRevision::class)->handle($record, $editor, snapshot: $snapshot);

    expect($revision->revisable_type)->toBe($alias)
        ->and($record->fresh()?->getAttribute($field))->toBe('Versi terbit');

    app(ApproveRevision::class)->handle($revision, $reviewer);

    expect($record->fresh()?->getAttribute($field))->toBe('Versi usulan')
        ->and($record->fresh()?->getAttribute('lock_version'))->toBe(2)
        ->and(ContentRevision::query()->forEntity($alias, (int) $record->getKey())->count())->toBe(1);

    app(RollbackRevision::class)->handle($revision->refresh(), $reviewer);

    expect($record->fresh()?->getAttribute('lock_version'))->toBe(3)
        ->and(ContentRevision::query()->forEntity($alias, (int) $record->getKey())->count())->toBe(2);
})->with('model berevisi');

it('mengikutkan pilihan jenjang staf dalam snapshot tanpa mengubah pivot terbit', function (): void {
    [$sdit, $tkit] = pmUnits();
    $staff = Staff::factory()->published()->forUnits($sdit)->create();

    $snapshot = $staff->buildSubmissionSnapshot([], ['units' => [(int) $sdit->getKey(), (int) $tkit->getKey()]]);
    $revision = app(SubmitRevision::class)->handle($staff, pmUser(Role::EditorKonten), snapshot: $snapshot);

    expect($staff->fresh()?->unitIds())->toBe([(int) $sdit->getKey()]);

    app(ApproveRevision::class)->handle($revision, pmUser(Role::AdminYayasan));

    expect($staff->fresh()?->unitIds())->toBe([(int) $sdit->getKey(), (int) $tkit->getKey()]);
});

it('tidak meng-encode ulang isian JSON jenjang saat revisi disetujui atau dipulihkan', function (): void {
    $unit = Unit::factory()->create([
        'slug' => 'sdit',
        'missions' => ['Misi lama'],
        'extracurriculars' => [['name' => 'Pramuka', 'type' => 'wajib']],
    ])->refresh();
    $facts = $unit->facts;

    // Form hanya mengirim `missions`; kolom JSON lain berasal dari snapshot.
    $snapshot = $unit->buildSubmissionSnapshot(['missions' => ['Misi baru']]);
    $revision = app(SubmitRevision::class)->handle($unit, pmUser(Role::EditorKonten), snapshot: $snapshot);
    $reviewer = pmUser(Role::AdminYayasan);

    app(ApproveRevision::class)->handle($revision, $reviewer);

    expect($unit->fresh()?->missions)->toBe(['Misi baru'])
        ->and($unit->fresh()?->facts)->toBe($facts)
        ->and($unit->fresh()?->extracurriculars)->toBe([['name' => 'Pramuka', 'type' => 'wajib']]);

    app(RollbackRevision::class)->handle($revision->refresh(), $reviewer);

    expect($unit->fresh()?->facts)->toBe($facts)
        ->and($unit->fresh()?->missions)->toBe(['Misi baru']);
});

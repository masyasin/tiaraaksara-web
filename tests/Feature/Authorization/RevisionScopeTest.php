<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Actions\RejectRevision;
use App\Domain\Content\Actions\RollbackRevision;
use App\Domain\Content\Actions\SubmitRevision;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Exceptions\RevisionException;
use App\Domain\Content\Models\Achievement;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Event;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Models\Testimonial;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
});

/**
 * Pengguna dengan role tertentu; tanpa unit = `all_units`.
 */
function scopeUser(Role $role, ?Unit $unit = null): User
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
function scopeUnitPair(): array
{
    return [Unit::factory()->create(['slug' => 'sdit']), Unit::factory()->create(['slug' => 'tkit'])];
}

/**
 * Konten multi-unit terbit pada unit yang diberikan.
 *
 * @param  class-string<Staff|Facility|Post|Testimonial>  $class
 */
function scopeMultiUnit(string $class, Unit ...$units): Staff|Facility|Post|Testimonial
{
    $entity = match ($class) {
        Staff::class => Staff::factory()->published()->create(),
        Post::class => Post::factory()->published()->create(),
        Facility::class => Facility::query()->create(['name' => 'Perpustakaan', 'status' => 'published', 'lock_version' => 1]),
        Testimonial::class => Testimonial::query()->create([
            'person_name' => 'Wali murid',
            'person_role' => 'Orang tua',
            'summary' => 'Anak kami senang belajar.',
            'consent_on_file' => true,
            'status' => 'published',
            'lock_version' => 1,
        ]),
    };

    $entity->units()->sync(array_map(static fn (Unit $unit): int => (int) $unit->getKey(), $units));

    return $entity->refresh();
}

/**
 * @param  list<Unit>  $units
 */
function scopeUnitsRevision(Staff|Facility|Post|Testimonial $entity, User $submitter, array $units): ContentRevision
{
    $snapshot = $entity->buildSubmissionSnapshot([], [
        'units' => array_map(static fn (Unit $unit): int => (int) $unit->getKey(), $units),
    ]);

    return app(SubmitRevision::class)->handle($entity, $submitter, snapshot: $snapshot);
}

/**
 * Ketiga tindakan tinjauan ditolak dan revisinya tetap menunggu.
 */
function expectReviewRefused(ContentRevision $revision, User $reviewer): void
{
    Auth::setUser($reviewer);

    expect(Gate::forUser($reviewer)->allows('review', $revision))->toBeFalse()
        ->and(fn () => app(ApproveRevision::class)->handle($revision, $reviewer))->toThrow(RevisionException::class, 'di luar scope')
        ->and(fn () => app(RollbackRevision::class)->handle($revision, $reviewer))->toThrow(RevisionException::class, 'di luar scope')
        ->and(fn () => app(RejectRevision::class)->handle($revision, $reviewer, 'Tidak sesuai.'))->toThrow(RevisionException::class, 'di luar scope');

    expect($revision->fresh()?->status)->toBe(RevisionStatus::Submitted);
}

/**
 * @return list<int>
 */
function scopeUnitIdsOf(Staff|Facility|Post|Testimonial $entity): array
{
    $ids = $entity->units()->orderBy('units.id')->pluck('units.id')->all();

    return array_values(array_map(static fn (mixed $id): int => (int) $id, $ids));
}

dataset('konten multi-unit', [
    'guru dan staf' => [Staff::class],
    'fasilitas' => [Facility::class],
    'berita' => [Post::class],
    'testimoni' => [Testimonial::class],
]);

dataset('konten berkolom unit', [
    'album' => [Album::class],
    'prestasi' => [Achievement::class],
    'agenda' => [Event::class],
    'unduhan' => [Download::class],
    'faq' => [Faq::class],
]);

it('menolak peninjau bila salah satu unit konten saat ini di luar scope (BR-014)', function (string $class): void {
    /** @var class-string<Staff|Facility|Post|Testimonial> $class */
    [$sdit, $tkit] = scopeUnitPair();
    $entity = scopeMultiUnit($class, $sdit, $tkit);
    $revision = scopeUnitsRevision($entity, scopeUser(Role::EditorKonten), [$sdit]);

    expectReviewRefused($revision, scopeUser(Role::AdminUnit, $sdit));

    expect(scopeUnitIdsOf($entity))->toBe([$sdit->id, $tkit->id]);
})->with('konten multi-unit');

it('menolak peninjau bila snapshot memuat unit di luar scope', function (string $class): void {
    /** @var class-string<Staff|Facility|Post|Testimonial> $class */
    [$sdit, $tkit] = scopeUnitPair();
    $entity = scopeMultiUnit($class, $sdit);
    $revision = scopeUnitsRevision($entity, scopeUser(Role::EditorKonten), [$sdit, $tkit]);

    expectReviewRefused($revision, scopeUser(Role::AdminUnit, $sdit));

    expect(scopeUnitIdsOf($entity))->toBe([$sdit->id]);
})->with('konten multi-unit');

it('mensyaratkan all_units bila snapshot mengosongkan daftar unit', function (string $class): void {
    /** @var class-string<Staff|Facility|Post|Testimonial> $class */
    [$sdit] = scopeUnitPair();
    $entity = scopeMultiUnit($class, $sdit);
    $revision = scopeUnitsRevision($entity, scopeUser(Role::EditorKonten), []);

    expectReviewRefused($revision, scopeUser(Role::AdminUnit, $sdit));
})->with('konten multi-unit');

it('mengizinkan peninjau yang mencakup keadaan sekarang dan snapshot', function (string $class): void {
    /** @var class-string<Staff|Facility|Post|Testimonial> $class */
    /** @var TestCase $this */
    [$sdit, $tkit] = scopeUnitPair();
    $editor = scopeUser(Role::EditorKonten);

    // Dibuat sebelum login: penjaga pivot menolak unit admin membuat data unit lain.
    $own = scopeMultiUnit($class, $sdit);
    $ownRevision = scopeUnitsRevision($own, $editor, [$sdit]);
    $shared = scopeMultiUnit($class, $sdit, $tkit);
    $sharedRevision = scopeUnitsRevision($shared, $editor, [$tkit]);

    $unitAdmin = scopeUser(Role::AdminUnit, $sdit);
    $this->actingAs($unitAdmin);
    app(ApproveRevision::class)->handle($ownRevision, $unitAdmin);

    $foundationAdmin = scopeUser(Role::AdminYayasan);
    $this->actingAs($foundationAdmin);
    app(ApproveRevision::class)->handle($sharedRevision, $foundationAdmin);

    expect($ownRevision->fresh()?->status)->toBe(RevisionStatus::Approved)
        ->and($sharedRevision->fresh()?->status)->toBe(RevisionStatus::Approved)
        ->and(scopeUnitIdsOf($shared))->toBe([$tkit->id]);
})->with(['guru dan staf' => [Staff::class], 'fasilitas' => [Facility::class], 'testimoni' => [Testimonial::class]]);

it('menolak peninjau bila revisi memindahkan konten dari unit lain ke unitnya', function (string $class): void {
    /** @var class-string<Album|Achievement|Event|Download|Faq> $class */
    [$sdit, $tkit] = scopeUnitPair();
    $entity = $class::factory()->published()->forUnit($tkit)->create();
    $entity->setAttribute('unit_id', $sdit->id);
    $revision = app(SubmitRevision::class)->handle($entity, scopeUser(Role::EditorKonten));

    expectReviewRefused($revision, scopeUser(Role::AdminUnit, $sdit));

    expect($class::query()->withoutGlobalScopes()->findOrFail($entity->getKey())->getAttribute('unit_id'))->toBe($tkit->id);
})->with('konten berkolom unit');

it('menolak peninjau bila snapshot memindahkan konten ke unit lain atau ke yayasan', function (string $class): void {
    /** @var class-string<Album|Achievement|Event|Download|Faq> $class */
    [$sdit, $tkit] = scopeUnitPair();
    $editor = scopeUser(Role::EditorKonten);
    $reviewer = scopeUser(Role::AdminUnit, $sdit);

    foreach ([$tkit->id, null] as $target) {
        $entity = $class::factory()->published()->forUnit($sdit)->create();
        $snapshot = $entity->buildSubmissionSnapshot(['unit_id' => $target]);
        $revision = app(SubmitRevision::class)->handle($entity, $editor, snapshot: $snapshot);

        expectReviewRefused($revision, $reviewer);
    }
})->with('konten berkolom unit');

it('menolak rollback bila konten sekarang sudah milik unit lain', function (string $class): void {
    /** @var class-string<Album|Achievement|Event|Download|Faq> $class */
    /** @var TestCase $this */
    [$sdit, $tkit] = scopeUnitPair();
    $entity = $class::factory()->published()->forUnit($sdit)->create();
    $reviewer = scopeUser(Role::AdminUnit, $sdit);
    $old = app(SubmitRevision::class)->handle($entity, scopeUser(Role::EditorKonten));
    $entity->forceFill(['unit_id' => $tkit->id])->save();

    $this->actingAs($reviewer);

    expect(fn () => app(RollbackRevision::class)->handle($old, $reviewer))->toThrow(RevisionException::class, 'di luar scope')
        ->and($class::query()->withoutGlobalScopes()->findOrFail($entity->getKey())->getAttribute('unit_id'))->toBe($tkit->id);
})->with('konten berkolom unit');

it('menolak penerbit unit memindahkan konten ke luar scope pada simpan langsung', function (string $class): void {
    /** @var class-string<Album|Achievement|Event|Download|Faq> $class */
    /** @var TestCase $this */
    [$sdit, $tkit] = scopeUnitPair();
    $own = $class::factory()->forUnit($sdit)->create();
    $foreign = $class::factory()->forUnit($tkit)->create();

    $this->actingAs(scopeUser(Role::AdminUnit, $sdit));

    expect(fn () => $own->fill(['unit_id' => $tkit->id])->save())->toThrow(ValidationException::class)
        ->and(fn () => $own->fill(['unit_id' => null])->save())->toThrow(ValidationException::class)
        ->and(fn () => $foreign->fill(['unit_id' => $sdit->id])->save())->toThrow(ValidationException::class)
        ->and(fn (): mixed => $class::factory()->forUnit($tkit)->create())->toThrow(ValidationException::class)
        ->and(fn (): mixed => $class::factory()->create())->toThrow(ValidationException::class);

    expect($class::query()->withoutGlobalScopes()->findOrFail($own->getKey())->getAttribute('unit_id'))->toBe($sdit->id)
        ->and($class::factory()->forUnit($sdit)->create())->toBeInstanceOf(Model::class);
})->with('konten berkolom unit');

it('menolak penerbit unit menambah atau melepas unit di luar scope pada simpan langsung', function (string $class): void {
    /** @var class-string<Staff|Facility|Post|Testimonial> $class */
    /** @var TestCase $this */
    [$sdit, $tkit] = scopeUnitPair();
    $own = scopeMultiUnit($class, $sdit);
    $shared = scopeMultiUnit($class, $sdit, $tkit);

    $this->actingAs(scopeUser(Role::AdminUnit, $sdit));

    expect(fn () => $own->units()->attach($tkit->id))->toThrow(ValidationException::class)
        ->and(fn () => $own->units()->sync([$sdit->id, $tkit->id]))->toThrow(ValidationException::class)
        ->and(fn () => $shared->units()->detach($tkit->id))->toThrow(ValidationException::class)
        ->and(fn () => $shared->units()->sync([$sdit->id]))->toThrow(ValidationException::class)
        // Melepas semua tautan menghapus baris satu per satu, jadi atomik hanya di dalam transaksi.
        ->and(fn (): mixed => DB::transaction(fn (): mixed => $shared->units()->detach()))->toThrow(ValidationException::class);

    expect(scopeUnitIdsOf($own))->toBe([$sdit->id])
        ->and(scopeUnitIdsOf($shared))->toBe([$sdit->id, $tkit->id]);
})->with('konten multi-unit');

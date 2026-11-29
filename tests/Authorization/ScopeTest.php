<?php

declare(strict_types=1);

use App\Domain\Access\Concerns\HasUnitScope;
use App\Domain\Access\Enums\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(RefreshDatabase::class);

/**
 * Model uji minimal: satu-satunya perilaku yang diuji adalah trait
 * HasUnitScope, sehingga tidak perlu menunggu Resource konten T-015.
 */
final class ScopeRecord extends Model
{
    use HasUnitScope;

    protected $table = 'scope_records';

    /** @var list<string> */
    protected $guarded = [];

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['unit_id' => 'integer'];
    }
}

/**
 * @return array{0: Unit, 1: Unit}
 */
function scopeUnits(): array
{
    return [
        Unit::factory()->create(['slug' => 'sdit']),
        Unit::factory()->create(['slug' => 'tkit']),
    ];
}

function scopedUser(Role $role, ?Unit $unit = null, bool $allUnits = false): User
{
    $user = User::factory()->create(['all_units' => $allUnits, 'must_change_password' => false]);
    $user->assignRole($role->value);

    if ($unit !== null) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

beforeEach(function (): void {
    Schema::create('scope_records', function (Blueprint $table): void {
        $table->id();
        $table->unsignedSmallInteger('unit_id')->nullable();
        $table->string('label');
    });

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
});

it('membatasi query ke unit dalam scope dan menyembunyikan konten yayasan', function (): void {
    [$sdit, $tkit] = scopeUnits();

    ScopeRecord::create(['unit_id' => $sdit->getKey(), 'label' => 'sdit']);
    ScopeRecord::create(['unit_id' => $tkit->getKey(), 'label' => 'tkit']);
    ScopeRecord::create(['unit_id' => null, 'label' => 'yayasan']);

    $editor = scopedUser(Role::EditorKonten, $sdit);

    expect(ScopeRecord::query()->count())->toBe(3);

    /** @var TestCase $this */
    $this->actingAs($editor);

    expect(ScopeRecord::query()->pluck('label')->all())->toBe(['sdit'])
        ->and(ScopeRecord::withoutUnitScope()->count())->toBe(3);

    $admin = scopedUser(Role::SuperAdmin, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($admin);

    expect(ScopeRecord::query()->count())->toBe(3);
});

it('menolak akses unit di luar scope lewat Policy', function (): void {
    [$sdit, $tkit] = scopeUnits();

    $adminUnit = scopedUser(Role::AdminUnit, $sdit);

    expect(Gate::forUser($adminUnit)->allows('view', $sdit))->toBeTrue()
        ->and(Gate::forUser($adminUnit)->allows('update', $sdit))->toBeTrue()
        ->and(Gate::forUser($adminUnit)->allows('view', $tkit))->toBeFalse()
        ->and(Gate::forUser($adminUnit)->allows('update', $tkit))->toBeFalse()
        ->and(Gate::forUser($adminUnit)->allows('delete', $sdit))->toBeFalse()
        ->and(Gate::forUser($adminUnit)->allows('create', Unit::class))->toBeFalse();

    $yayasan = scopedUser(Role::AdminYayasan, allUnits: true);

    expect(Gate::forUser($yayasan)->allows('delete', $tkit))->toBeTrue()
        ->and(Gate::forUser($yayasan)->allows('create', Unit::class))->toBeTrue();

    $editor = scopedUser(Role::EditorKonten, $sdit);

    expect(Gate::forUser($editor)->allows('publish', $sdit))->toBeFalse()
        ->and(Gate::forUser($editor)->allows('viewAny', Unit::class))->toBeTrue();
});

it('membatasi daftar pengguna pada unit yang sama', function (): void {
    [$sdit, $tkit] = scopeUnits();

    $adminUnit = scopedUser(Role::AdminUnit, $sdit);
    $editorSdit = scopedUser(Role::EditorKonten, $sdit);
    $editorTkit = scopedUser(Role::EditorKonten, $tkit);
    $yayasan = scopedUser(Role::AdminYayasan, allUnits: true);

    expect(Gate::forUser($adminUnit)->allows('view', $editorSdit))->toBeTrue()
        ->and(Gate::forUser($adminUnit)->allows('view', $editorTkit))->toBeFalse()
        ->and(Gate::forUser($adminUnit)->allows('view', $yayasan))->toBeFalse()
        ->and(Gate::forUser($adminUnit)->allows('update', $editorSdit))->toBeTrue()
        ->and(Gate::forUser($adminUnit)->allows('update', $editorTkit))->toBeFalse();
});

it('tidak mengizinkan pengguna mengubah dirinya sendiri', function (): void {
    [$sdit] = scopeUnits();

    $adminUnit = scopedUser(Role::AdminUnit, $sdit);

    expect(Gate::forUser($adminUnit)->allows('update', $adminUnit))->toBeFalse()
        ->and(Gate::forUser($adminUnit)->allows('delete', $adminUnit))->toBeFalse();
});

it('tidak membatasi query di luar konteks panel', function (): void {
    [$sdit] = scopeUnits();
    ScopeRecord::create(['unit_id' => $sdit->getKey(), 'label' => 'sdit']);
    ScopeRecord::create(['unit_id' => null, 'label' => 'yayasan']);

    expect(ScopeRecord::query()->count())->toBe(2);
});

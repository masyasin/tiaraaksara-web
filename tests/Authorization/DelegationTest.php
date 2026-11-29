<?php

declare(strict_types=1);

use App\Domain\Access\Actions\AssignRoles;
use App\Domain\Access\Enums\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

uses(RefreshDatabase::class);

/**
 * @return array{0: Unit, 1: Unit}
 */
function delegationUnits(): array
{
    return [
        Unit::factory()->create(['slug' => 'sdit']),
        Unit::factory()->create(['slug' => 'tkit']),
    ];
}

function delegationUser(Role $role, ?Unit $unit = null, bool $allUnits = false): User
{
    $user = User::factory()->create(['all_units' => $allUnits, 'must_change_password' => false]);
    $user->assignRole($role->value);

    if ($unit !== null) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
});

it('mengizinkan admin_unit memberi role lebih rendah di unitnya', function (): void {
    [$sdit] = delegationUnits();

    $actor = delegationUser(Role::AdminUnit, $sdit);
    $target = delegationUser(Role::EditorKonten, $sdit);

    app(AssignRoles::class)->handle($actor, $target, Role::EditorKonten, [(int) $sdit->getKey()]);

    $target->refresh();

    expect($target->hasRole(Role::EditorKonten->value))->toBeTrue()
        ->and($target->all_units)->toBeFalse()
        ->and($target->scopeUnitIds())->toBe([(int) $sdit->getKey()]);

    expect(DB::table('user_units')->where([
        'user_id' => $target->getKey(),
        'unit_id' => $sdit->getKey(),
        'created_by' => $actor->getKey(),
    ])->exists())->toBeTrue();
});

it('menolak admin_unit memberi role setara atau lebih tinggi', function (): void {
    [$sdit] = delegationUnits();

    $actor = delegationUser(Role::AdminUnit, $sdit);
    $target = delegationUser(Role::EditorKonten, $sdit);

    expect(fn () => app(AssignRoles::class)->handle($actor, $target, Role::AdminUnit, [(int) $sdit->getKey()]))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(AssignRoles::class)->handle($actor, $target, Role::AdminYayasan, [(int) $sdit->getKey()]))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(AssignRoles::class)->handle($actor, $target, Role::SuperAdmin, [(int) $sdit->getKey()]))
        ->toThrow(AuthorizationException::class);

    expect($target->fresh()?->hasRole(Role::EditorKonten->value))->toBeTrue();
});

it('menolak role pada unit di luar scope pemberi', function (): void {
    [$sdit, $tkit] = delegationUnits();

    $actor = delegationUser(Role::AdminUnit, $sdit);
    $target = delegationUser(Role::EditorKonten, $sdit);

    expect(fn () => app(AssignRoles::class)->handle($actor, $target, Role::EditorKonten, [(int) $tkit->getKey()]))
        ->toThrow(AuthorizationException::class);

    expect($target->fresh()?->scopeUnitIds())->toBe([(int) $sdit->getKey()]);
});

it('menolak pemberian all_units oleh admin_unit', function (): void {
    [$sdit] = delegationUnits();

    $actor = delegationUser(Role::AdminUnit, $sdit);
    $target = delegationUser(Role::EditorKonten, $sdit);

    expect(fn () => app(AssignRoles::class)->handle($actor, $target, Role::EditorKonten, [], true))
        ->toThrow(AuthorizationException::class);

    expect($target->fresh()?->all_units)->toBeFalse();
});

it('mengizinkan admin_yayasan memberi all_units dengan role lebih rendah', function (): void {
    $actor = delegationUser(Role::AdminYayasan, allUnits: true);
    $target = delegationUser(Role::EditorKonten);

    app(AssignRoles::class)->handle($actor, $target, Role::AdminUnit, [], true);

    $target->refresh();

    expect($target->all_units)->toBeTrue()
        ->and($target->hasRole(Role::AdminUnit->value))->toBeTrue();

    expect(fn () => app(AssignRoles::class)->handle($actor, $target, Role::AdminYayasan, [], true))
        ->toThrow(AuthorizationException::class);
});

it('hanya super_admin yang membuat super_admin', function (): void {
    $superAdmin = delegationUser(Role::SuperAdmin, allUnits: true);
    $yayasan = delegationUser(Role::AdminYayasan, allUnits: true);
    $target = delegationUser(Role::EditorKonten);

    expect(fn () => app(AssignRoles::class)->handle($yayasan, $target, Role::SuperAdmin, [], true))
        ->toThrow(AuthorizationException::class);

    app(AssignRoles::class)->handle($superAdmin, $target, Role::SuperAdmin, [], true);

    expect($target->fresh()?->hasRole(Role::SuperAdmin->value))->toBeTrue();
});

it('menolak pengguna mengubah akses dirinya sendiri', function (): void {
    [, $tkit] = delegationUnits();

    $superAdmin = delegationUser(Role::SuperAdmin, allUnits: true);

    expect(fn () => app(AssignRoles::class)->handle($superAdmin, $superAdmin, Role::SuperAdmin, [], true))
        ->toThrow(AuthorizationException::class);

    expect($superAdmin->fresh()?->hasRole(Role::SuperAdmin->value))->toBeTrue();

    $adminUnit = delegationUser(Role::AdminUnit, $tkit);

    expect(fn () => app(AssignRoles::class)->handle($adminUnit, $adminUnit, Role::EditorKonten, [(int) $tkit->getKey()]))
        ->toThrow(AuthorizationException::class);
});

it('menolak editor memberi akses dan mengelola pengguna luar scope', function (): void {
    [$sdit, $tkit] = delegationUnits();

    $editor = delegationUser(Role::EditorKonten, $sdit);
    $target = delegationUser(Role::EditorKonten, $sdit);

    expect(fn () => app(AssignRoles::class)->handle($editor, $target, Role::EditorKonten, [(int) $sdit->getKey()]))
        ->toThrow(AuthorizationException::class);

    $adminUnit = delegationUser(Role::AdminUnit, $sdit);
    $outside = delegationUser(Role::EditorKonten, $tkit);

    expect(fn () => app(AssignRoles::class)->handle($adminUnit, $outside, Role::EditorKonten, [(int) $sdit->getKey()]))
        ->toThrow(AuthorizationException::class);

    expect($outside->fresh()?->scopeUnitIds())->toBe([(int) $tkit->getKey()]);
});

it('membatasi reset MFA ke super_admin', function (): void {
    $superAdmin = delegationUser(Role::SuperAdmin, allUnits: true);
    $yayasan = delegationUser(Role::AdminYayasan, allUnits: true);
    $target = delegationUser(Role::AdminUnit, allUnits: true);

    expect(Gate::forUser($superAdmin)->allows('resetMultiFactorAuthentication', $target))->toBeTrue()
        ->and(Gate::forUser($yayasan)->allows('resetMultiFactorAuthentication', $target))->toBeFalse()
        ->and(Gate::forUser($superAdmin)->allows('resetMultiFactorAuthentication', $superAdmin))->toBeFalse();
});

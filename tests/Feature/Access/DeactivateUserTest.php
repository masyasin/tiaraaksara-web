<?php

declare(strict_types=1);

use App\Domain\Access\Actions\DeactivateUser;
use App\Domain\Access\Actions\ReactivateUser;
use App\Domain\Access\Enums\Role;
use App\Domain\Audit\Models\AuditLog;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
});

it('menonaktifkan pengguna dan mencatat audit user.suspended', function (): void {
    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    $target = User::factory()->create(['must_change_password' => false]);
    $target->assignRole(Role::EditorKonten->value);

    app(DeactivateUser::class)->handle($superAdmin, $target);

    expect($target->refresh()->status)->toBe('suspended')
        ->and(AuditLog::query()->where('action', 'user.suspended')->where('actor_id', $superAdmin->getKey())->where('entity_id', $target->getKey())->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.sessions_revoked')->exists())->toBeTrue();
});

it('menolak pengguna menonaktifkan dirinya sendiri (06 §7.4)', function (): void {
    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    expect(fn () => app(DeactivateUser::class)->handle($superAdmin, $superAdmin))
        ->toThrow(AuthorizationException::class);

    expect($superAdmin->refresh()->status)->toBe('active');
});

it('menolak menonaktifkan super_admin aktif non-vendor terakhir (06 §7.3)', function (): void {
    $lastSuperAdmin = User::factory()->create(['all_units' => true, 'is_vendor' => false, 'must_change_password' => false]);
    $lastSuperAdmin->assignRole(Role::SuperAdmin->value);

    $yayasan = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $yayasan->assignRole(Role::AdminYayasan->value);

    expect(fn () => app(DeactivateUser::class)->handle($yayasan, $lastSuperAdmin))
        ->toThrow(AuthorizationException::class);

    expect($lastSuperAdmin->refresh()->status)->toBe('active');
});

it('mengizinkan menonaktifkan super_admin bila masih ada super_admin aktif lain', function (): void {
    $superAdminA = User::factory()->create(['all_units' => true, 'is_vendor' => false, 'must_change_password' => false]);
    $superAdminA->assignRole(Role::SuperAdmin->value);

    $superAdminB = User::factory()->create(['all_units' => true, 'is_vendor' => false, 'must_change_password' => false]);
    $superAdminB->assignRole(Role::SuperAdmin->value);

    app(DeactivateUser::class)->handle($superAdminA, $superAdminB);

    expect($superAdminB->refresh()->status)->toBe('suspended');
});

it('admin_unit hanya dapat menonaktifkan editor_konten di unitnya sendiri (06 §4 catatan 5)', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $tkit = Unit::factory()->create(['slug' => 'tkit']);

    $adminSdit = User::factory()->create(['must_change_password' => false]);
    $adminSdit->assignRole(Role::AdminUnit->value);
    $adminSdit->units()->attach($sdit->getKey(), ['created_by' => null, 'created_at' => now()]);

    $editorSdit = User::factory()->create(['must_change_password' => false]);
    $editorSdit->assignRole(Role::EditorKonten->value);
    $editorSdit->units()->attach($sdit->getKey(), ['created_by' => null, 'created_at' => now()]);

    $editorTkit = User::factory()->create(['must_change_password' => false]);
    $editorTkit->assignRole(Role::EditorKonten->value);
    $editorTkit->units()->attach($tkit->getKey(), ['created_by' => null, 'created_at' => now()]);

    app(DeactivateUser::class)->handle($adminSdit, $editorSdit);
    expect($editorSdit->refresh()->status)->toBe('suspended');

    expect(fn () => app(DeactivateUser::class)->handle($adminSdit, $editorTkit))
        ->toThrow(AuthorizationException::class);
});

it('mengaktifkan kembali pengguna yang nonaktif', function (): void {
    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    $target = User::factory()->create(['status' => 'suspended', 'must_change_password' => false]);
    $target->assignRole(Role::EditorKonten->value);

    app(ReactivateUser::class)->handle($superAdmin, $target);

    expect($target->refresh()->status)->toBe('active');
});

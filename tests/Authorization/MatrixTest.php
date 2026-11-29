<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Enums\Role;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

uses(RefreshDatabase::class);

/**
 * Matriks 06 §4. ✅ dan 🔸 sama-sama diberikan; batasan 🔸 diuji di
 * ScopeTest/PanelCoverageTest, bukan dengan mencabut permission.
 *
 * @return array<string, array<string, bool>>
 */
function accessMatrix(): array
{
    return [
        Role::SuperAdmin->value => [
            'dashboard.view' => true,
            'content.view' => true,
            'content.create' => true,
            'content.update' => true,
            'content.delete' => true,
            'content.publish' => true,
            'setting.view' => true,
            'setting.update' => true,
            'redirect.manage' => true,
            'user.view' => true,
            'user.create' => true,
            'user.update' => true,
            'user.delete' => true,
            'role.view' => true,
            'audit.view' => true,
        ],
        Role::AdminYayasan->value => [
            'dashboard.view' => true,
            'content.view' => true,
            'content.create' => true,
            'content.update' => true,
            'content.delete' => true,
            'content.publish' => true,
            'setting.view' => true,
            'setting.update' => true,
            'redirect.manage' => true,
            'user.view' => true,
            'user.create' => true,
            'user.update' => true,
            'user.delete' => false,
            'role.view' => true,
            'audit.view' => true,
        ],
        Role::AdminUnit->value => [
            'dashboard.view' => true,
            'content.view' => true,
            'content.create' => true,
            'content.update' => true,
            'content.delete' => true,
            'content.publish' => true,
            'setting.view' => true,
            'setting.update' => true,
            'redirect.manage' => false,
            'user.view' => true,
            'user.create' => true,
            'user.update' => true,
            'user.delete' => false,
            'role.view' => false,
            'audit.view' => true,
        ],
        Role::EditorKonten->value => [
            'dashboard.view' => true,
            'content.view' => true,
            'content.create' => true,
            'content.update' => true,
            'content.delete' => true,
            'content.publish' => false,
            'setting.view' => false,
            'setting.update' => false,
            'redirect.manage' => false,
            'user.view' => false,
            'user.create' => false,
            'user.update' => false,
            'user.delete' => false,
            'role.view' => false,
            'audit.view' => false,
        ],
    ];
}

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
});

it('menyediakan tepat 15 permission dan 4 role', function (): void {
    expect(Permission::cases())->toHaveCount(15)
        ->and(Role::cases())->toHaveCount(4);

    foreach (Permission::cases() as $permission) {
        expect(DB::table('permissions')->where(['name' => $permission->value, 'guard_name' => 'web'])->exists())->toBeTrue();
    }

    foreach (Role::cases() as $role) {
        expect(DB::table('roles')->where(['name' => $role->value, 'guard_name' => 'web'])->exists())->toBeTrue();
    }
});

it('mencocokkan 4×15 kombinasi matriks 06 §4', function (): void {
    $matrix = accessMatrix();

    expect($matrix)->toHaveCount(4);

    foreach (Role::cases() as $role) {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        expect($matrix[$role->value])->toHaveCount(15);

        foreach (Permission::cases() as $permission) {
            expect($user->can($permission->value))
                ->toBe(
                    $matrix[$role->value][$permission->value],
                    "{$role->value} × {$permission->value} tidak sesuai 06 §4",
                );
        }
    }
});

it('menyimpan relasi role–permission di database sesuai matriks', function (): void {
    $total = array_sum(array_map(
        static fn (array $permissions): int => count(array_filter($permissions)),
        accessMatrix(),
    ));

    expect($total)->toBe(46);

    expect(DB::table('permissions')->count())->toBe(15)
        ->and(DB::table('roles')->count())->toBe(4)
        ->and(DB::table('role_has_permissions')->count())->toBe(46);

    foreach (Role::cases() as $role) {
        expect($role->permissionNames())->toBe(
            array_values(array_map(
                static fn (Permission $permission): string => $permission->value,
                array_filter(
                    Permission::cases(),
                    static fn (Permission $permission): bool => accessMatrix()[$role->value][$permission->value],
                ),
            )),
        );
    }
});

it('idempoten saat seeder dijalankan ulang', function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->seed(AccessSeeder::class);

    expect(DB::table('permissions')->count())->toBe(15)
        ->and(DB::table('roles')->count())->toBe(4)
        ->and(DB::table('role_has_permissions')->count())->toBe(46);

    $user = User::factory()->create();
    $user->assignRole(Role::AdminUnit->value);

    expect($user->can('content.publish'))->toBeTrue()
        ->and($user->can('redirect.manage'))->toBeFalse();
});

it('berhasil pada database kosong dengan cache permission kosong', function (): void {
    // Regresi gate T-010: `migrate:fresh --seed` pada MariaDB gagal karena
    // cache permission Spatie terisi sebelum baris ditulis. `DatabaseSeeder`
    // dipanggil pada keadaan benar-benar kosong agar jalur itu teruji.
    DB::table('role_has_permissions')->delete();
    DB::table('roles')->delete();
    DB::table('permissions')->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    /** @var TestCase $this */
    $this->seed(DatabaseSeeder::class);

    expect(DB::table('permissions')->count())->toBe(15)
        ->and(DB::table('roles')->count())->toBe(4)
        ->and(DB::table('role_has_permissions')->count())->toBe(46);
})->skip(
    fn (): bool => ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true),
    'Perilaku cache Spatie diuji pada MariaDB.',
);

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Access\Enums\Permission as PermissionEnum;
use App\Domain\Access\Enums\Role as RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menyinkronkan 15 permission & 4 role dari enum ke tabel Spatie (06 §3–§4).
 * Idempoten: aman dijalankan berulang dan menjadi satu-satunya jalur
 * perubahan matriks (06 §7.6).
 */
final class AccessSeeder extends Seeder
{
    public function run(): void
    {
        $guard = 'web';

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionEnum::cases() as $permission) {
            Permission::findOrCreate($permission->value, $guard);
        }

        foreach (RoleEnum::cases() as $role) {
            $model = Role::findOrCreate($role->value, $guard);
            $model->syncPermissions($role->permissionNames());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

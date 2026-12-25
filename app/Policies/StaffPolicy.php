<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Support\MultiUnitScopeGuard;
use App\Domain\Content\Models\Staff;
use App\Models\User;

/**
 * Guru dan staf multi-unit (BR-014, 06 §1.5): bila ada unit relasi di luar
 * scope, baris hanya bisa dilihat.
 */
final class StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value);
    }

    public function view(User $user, Staff $staff): bool
    {
        return $user->can(Permission::ContentView->value)
            && MultiUnitScopeGuard::anyInScope($user, $staff);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value);
    }

    public function update(User $user, Staff $staff): bool
    {
        return $user->can(Permission::ContentUpdate->value)
            && MultiUnitScopeGuard::allInScope($user, $staff);
    }

    public function delete(User $user, Staff $staff): bool
    {
        return $this->deleteAny($user) && MultiUnitScopeGuard::allInScope($user, $staff);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && $user->can(Permission::ContentPublish->value);
    }

    public function publish(User $user, Staff $staff): bool
    {
        return $user->can(Permission::ContentPublish->value)
            && MultiUnitScopeGuard::allInScope($user, $staff);
    }

    /**
     * Urutan berlaku untuk seluruh situs dan daftar admin unit memuat baris
     * bersama unit lain yang tidak boleh ia ubah (06 §1.5).
     */
    public function reorder(User $user): bool
    {
        return $user->can(Permission::ContentPublish->value) && $user->all_units;
    }
}

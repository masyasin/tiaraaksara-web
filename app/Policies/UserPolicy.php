<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Enums\Role;
use App\Models\User;

/**
 * Policy pengguna. Selain permission, aturan delegasi 06 §7 ditegakkan:
 * pengguna tidak mengubah dirinya sendiri dan hanya mengelola pengguna
 * dengan role lebih rendah di unit yang sama cakupannya.
 */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::UserView->value);
    }

    public function view(User $user, User $target): bool
    {
        return $user->can(Permission::UserView->value) && $this->withinScope($user, $target);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::UserCreate->value);
    }

    public function update(User $user, User $target): bool
    {
        return $user->can(Permission::UserUpdate->value)
            && $this->canManage($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return $user->can(Permission::UserDelete->value)
            && $this->canManage($user, $target);
    }

    public function forceDelete(User $user, User $target): bool
    {
        return $this->delete($user, $target);
    }

    public function restore(User $user, User $target): bool
    {
        return $user->can(Permission::UserUpdate->value)
            && $this->canManage($user, $target);
    }

    /**
     * 06 §7.5: reset MFA pengguna lain hanya super_admin, dan tidak untuk
     * akun sendiri.
     */
    public function resetMultiFactorAuthentication(User $user, User $target): bool
    {
        return $user->highestRole() === Role::SuperAdmin
            && ! $user->is($target)
            && $this->withinScope($user, $target);
    }

    /**
     * 06 §7.4: role, scope, dan status sendiri tidak boleh diubah sendiri.
     */
    private function canManage(User $user, User $target): bool
    {
        if ($user->is($target) || ! $this->withinScope($user, $target)) {
            return false;
        }

        $actorRank = $user->highestRole()?->rank();
        $targetRank = $target->highestRole()?->rank();

        if ($actorRank === null) {
            return false;
        }

        return $targetRank === null || $actorRank > $targetRank;
    }

    private function withinScope(User $user, User $target): bool
    {
        if ($user->all_units) {
            return true;
        }

        if ($target->all_units) {
            return false;
        }

        return array_diff($target->scopeUnitIds(), $user->scopeUnitIds()) === [];
    }
}

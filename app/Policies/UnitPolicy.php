<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Models\Unit;
use App\Models\User;

/**
 * Policy halaman unit. Permission menentukan aksi, scope menentukan unit
 * mana (06 §1.2). Unit baru dan penghapusan unit adalah keputusan
 * yayasan, jadi hanya pemegang `all_units` (06 §1.4).
 */
final class UnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value);
    }

    public function view(User $user, Unit $unit): bool
    {
        return $user->can(Permission::ContentView->value) && $user->inScope((int) $unit->getKey());
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value) && $user->all_units;
    }

    public function update(User $user, Unit $unit): bool
    {
        return $user->can(Permission::ContentUpdate->value) && $user->inScope((int) $unit->getKey());
    }

    public function delete(User $user, Unit $unit): bool
    {
        return $user->can(Permission::ContentDelete->value) && $user->all_units;
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ContentDelete->value) && $user->all_units;
    }

    public function publish(User $user, Unit $unit): bool
    {
        return $user->can(Permission::ContentPublish->value) && $user->inScope((int) $unit->getKey());
    }
}

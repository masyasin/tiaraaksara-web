<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Models\Achievement;
use App\Models\User;

/**
 * Prestasi: satu unit per baris; `unit_id` NULL = konten yayasan, hanya untuk
 * pemegang `all_units` (06 §1.4). Hapus dan urut-tarik langsung mengubah situs
 * tanpa jalur revisi, jadi hanya untuk penerbit.
 */
final class AchievementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value);
    }

    public function view(User $user, Achievement $achievement): bool
    {
        return $user->can(Permission::ContentView->value)
            && $user->inScope($achievement->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value);
    }

    public function update(User $user, Achievement $achievement): bool
    {
        return $user->can(Permission::ContentUpdate->value)
            && $user->inScope($achievement->unit_id);
    }

    public function delete(User $user, Achievement $achievement): bool
    {
        return $this->deleteAny($user) && $user->inScope($achievement->unit_id);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && $user->can(Permission::ContentPublish->value);
    }

    public function publish(User $user, Achievement $achievement): bool
    {
        return $user->can(Permission::ContentPublish->value)
            && $user->inScope($achievement->unit_id);
    }

    public function reorder(User $user): bool
    {
        return $user->can(Permission::ContentPublish->value);
    }
}

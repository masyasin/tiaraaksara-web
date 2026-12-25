<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Models\Announcement;
use App\Models\User;

/**
 * Pengumuman: satu unit per baris; `unit_id` NULL = semua situs, hanya untuk
 * pemegang `all_units` (06 §1.4). Hapus dan urut-tarik langsung mengubah situs
 * tanpa jalur revisi, jadi hanya untuk penerbit.
 */
final class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value);
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return $user->can(Permission::ContentView->value)
            && $user->inScope($announcement->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $user->can(Permission::ContentUpdate->value)
            && $user->inScope($announcement->unit_id);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->deleteAny($user) && $user->inScope($announcement->unit_id);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && $user->can(Permission::ContentPublish->value);
    }

    public function publish(User $user, Announcement $announcement): bool
    {
        return $user->can(Permission::ContentPublish->value)
            && $user->inScope($announcement->unit_id);
    }

    public function reorder(User $user): bool
    {
        return $user->can(Permission::ContentPublish->value);
    }
}

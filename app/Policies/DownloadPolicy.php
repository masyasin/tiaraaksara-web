<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Models\Download;
use App\Models\User;

/**
 * Unduhan: satu unit per baris; `unit_id` NULL = konten yayasan, hanya untuk
 * pemegang `all_units` (06 §1.4). Hapus dan urut-tarik langsung mengubah situs
 * tanpa jalur revisi, jadi hanya untuk penerbit.
 */
final class DownloadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value);
    }

    public function view(User $user, Download $download): bool
    {
        return $user->can(Permission::ContentView->value)
            && $user->inScope($download->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value);
    }

    public function update(User $user, Download $download): bool
    {
        return $user->can(Permission::ContentUpdate->value)
            && $user->inScope($download->unit_id);
    }

    public function delete(User $user, Download $download): bool
    {
        return $this->deleteAny($user) && $user->inScope($download->unit_id);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && $user->can(Permission::ContentPublish->value);
    }

    public function publish(User $user, Download $download): bool
    {
        return $user->can(Permission::ContentPublish->value)
            && $user->inScope($download->unit_id);
    }

    public function reorder(User $user): bool
    {
        return $user->can(Permission::ContentPublish->value);
    }
}

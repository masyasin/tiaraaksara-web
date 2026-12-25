<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Models\Page;
use App\Models\User;

/**
 * Halaman teks adalah konten yayasan: seluruh aksi mensyaratkan `all_units`
 * (06 §1.4). Hapus dan urut-tarik langsung mengubah situs, jadi hanya untuk
 * penerbit. Halaman bawaan tidak bisa dihapus.
 */
final class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value) && $user->all_units;
    }

    public function view(User $user, Page $page): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value) && $user->all_units;
    }

    public function update(User $user, Page $page): bool
    {
        return $user->can(Permission::ContentUpdate->value) && $user->all_units;
    }

    public function delete(User $user, Page $page): bool
    {
        return $this->deleteAny($user) && ! $page->is_system;
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && $user->can(Permission::ContentPublish->value)
            && $user->all_units;
    }

    public function publish(User $user, Page $page): bool
    {
        return $user->can(Permission::ContentPublish->value) && $user->all_units;
    }

    public function reorder(User $user): bool
    {
        return $user->can(Permission::ContentPublish->value) && $user->all_units;
    }
}

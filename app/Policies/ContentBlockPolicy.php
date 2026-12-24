<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Models\ContentBlock;
use App\Models\User;

/**
 * Blok portal (`content_blocks.unit_id` NULL) adalah konten yayasan, jadi
 * seluruh aksi mensyaratkan `all_units` (05 §3.1, 06 §1.4). Admin unit tidak
 * melihat menu maupun URL resource ini.
 *
 * Tanpa `content.publish`, perubahan hanya diajukan sebagai revisi (06 §4
 * catatan 1). Hapus dan urut-tarik langsung mengubah situs tanpa jalur
 * revisi, sehingga keduanya hanya untuk penerbit.
 */
final class ContentBlockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value) && $user->all_units;
    }

    public function view(User $user, ContentBlock $block): bool
    {
        return $this->viewAny($user) && $block->getAttribute('unit_id') === null;
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value) && $user->all_units;
    }

    public function update(User $user, ContentBlock $block): bool
    {
        return $user->can(Permission::ContentUpdate->value)
            && $user->all_units
            && $block->getAttribute('unit_id') === null;
    }

    public function delete(User $user, ContentBlock $block): bool
    {
        return $this->deleteAny($user) && $block->getAttribute('unit_id') === null;
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && $user->can(Permission::ContentPublish->value)
            && $user->all_units;
    }

    public function publish(User $user, ContentBlock $block): bool
    {
        return $user->can(Permission::ContentPublish->value)
            && $user->all_units
            && $block->getAttribute('unit_id') === null;
    }

    public function reorder(User $user): bool
    {
        return $user->can(Permission::ContentPublish->value) && $user->all_units;
    }
}

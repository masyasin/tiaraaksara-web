<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Models\Faq;
use App\Models\User;

/**
 * FAQ (05 §3.2, FR-017). `unit_id` NULL = FAQ umum yayasan, sehingga hanya
 * pemegang `all_units` yang melihat dan mengubahnya (06 §1.4).
 */
final class FaqPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value);
    }

    public function view(User $user, Faq $faq): bool
    {
        return $user->can(Permission::ContentView->value)
            && $user->inScope($this->unitId($faq));
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value);
    }

    public function update(User $user, Faq $faq): bool
    {
        return $user->can(Permission::ContentUpdate->value)
            && $user->inScope($this->unitId($faq));
    }

    /**
     * Hapus langsung mengubah situs, jadi hanya untuk penerbit; editor hanya
     * boleh lewat revisi yang diajukan (06 §4 catatan 1).
     */
    public function delete(User $user, Faq $faq): bool
    {
        return $this->deleteAny($user) && $user->inScope($this->unitId($faq));
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && $user->can(Permission::ContentPublish->value);
    }

    public function publish(User $user, Faq $faq): bool
    {
        return $user->can(Permission::ContentPublish->value)
            && $user->inScope($this->unitId($faq));
    }

    /**
     * Urut-tarik langsung mengubah situs tanpa jalur revisi, jadi hanya untuk
     * penerbit. Baris yang ikut terurut sudah dibatasi `UnitScope`.
     */
    public function reorder(User $user): bool
    {
        return $user->can(Permission::ContentPublish->value);
    }

    private function unitId(Faq $faq): ?int
    {
        $unitId = $faq->getAttribute('unit_id');

        return $unitId === null ? null : (int) $unitId;
    }
}

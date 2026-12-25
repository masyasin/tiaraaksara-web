<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Support\MultiUnitScopeGuard;
use App\Domain\Content\Models\Facility;
use App\Models\User;

/**
 * Fasilitas multi-unit (05 §3.2, FR-018). 06 §1.5: bila ada unit relasi di
 * luar scope, fasilitas hanya bisa dilihat — tidak bisa diubah, dihapus,
 * atau diterbitkan.
 */
final class FacilityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value);
    }

    public function view(User $user, Facility $facility): bool
    {
        return $user->can(Permission::ContentView->value)
            && MultiUnitScopeGuard::anyInScope($user, $facility);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value);
    }

    public function update(User $user, Facility $facility): bool
    {
        return $user->can(Permission::ContentUpdate->value)
            && MultiUnitScopeGuard::allInScope($user, $facility);
    }

    /**
     * Hapus langsung mengubah situs, jadi hanya untuk penerbit (06 §4 catatan 1).
     */
    public function delete(User $user, Facility $facility): bool
    {
        return $this->deleteAny($user) && MultiUnitScopeGuard::allInScope($user, $facility);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && $user->can(Permission::ContentPublish->value);
    }

    public function publish(User $user, Facility $facility): bool
    {
        return $user->can(Permission::ContentPublish->value)
            && MultiUnitScopeGuard::allInScope($user, $facility);
    }

    /**
     * Urutan berlaku untuk seluruh situs dan daftar admin unit memuat baris
     * bersama unit lain yang tidak boleh ia ubah (06 §1.5), jadi urut-tarik
     * mensyaratkan hak terbit dan `all_units`.
     */
    public function reorder(User $user): bool
    {
        return $user->can(Permission::ContentPublish->value) && $user->all_units;
    }
}

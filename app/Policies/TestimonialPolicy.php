<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Support\MultiUnitScopeGuard;
use App\Domain\Content\Models\Testimonial;
use App\Models\User;

/**
 * Testimoni multi-unit (05 §3.2, FR-019). Scope mengikuti 06 §1.5; syarat
 * izin publikasi (BR-004) ditegakkan terpisah di model dan DB.
 */
final class TestimonialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value);
    }

    public function view(User $user, Testimonial $testimonial): bool
    {
        return $user->can(Permission::ContentView->value)
            && MultiUnitScopeGuard::anyInScope($user, $testimonial);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value);
    }

    public function update(User $user, Testimonial $testimonial): bool
    {
        return $user->can(Permission::ContentUpdate->value)
            && MultiUnitScopeGuard::allInScope($user, $testimonial);
    }

    /**
     * Hapus langsung mengubah situs, jadi hanya untuk penerbit (06 §4 catatan 1).
     */
    public function delete(User $user, Testimonial $testimonial): bool
    {
        return $this->deleteAny($user) && MultiUnitScopeGuard::allInScope($user, $testimonial);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && $user->can(Permission::ContentPublish->value);
    }

    public function publish(User $user, Testimonial $testimonial): bool
    {
        return $user->can(Permission::ContentPublish->value)
            && MultiUnitScopeGuard::allInScope($user, $testimonial);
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

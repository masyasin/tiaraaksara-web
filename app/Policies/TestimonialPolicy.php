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

    public function delete(User $user, Testimonial $testimonial): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && MultiUnitScopeGuard::allInScope($user, $testimonial);
    }

    public function publish(User $user, Testimonial $testimonial): bool
    {
        return $user->can(Permission::ContentPublish->value)
            && MultiUnitScopeGuard::allInScope($user, $testimonial);
    }
}

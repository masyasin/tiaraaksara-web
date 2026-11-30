<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Support\MultiUnitScopeGuard;
use App\Domain\Content\Models\Post;
use App\Models\User;

/**
 * Berita multi-unit (05 §3.3, FR-020). Scope mengikuti 06 §1.5.
 */
final class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value);
    }

    public function view(User $user, Post $post): bool
    {
        return $user->can(Permission::ContentView->value)
            && MultiUnitScopeGuard::anyInScope($user, $post);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ContentCreate->value);
    }

    public function update(User $user, Post $post): bool
    {
        return $user->can(Permission::ContentUpdate->value)
            && MultiUnitScopeGuard::allInScope($user, $post);
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->can(Permission::ContentDelete->value)
            && MultiUnitScopeGuard::allInScope($user, $post);
    }

    public function publish(User $user, Post $post): bool
    {
        return $user->can(Permission::ContentPublish->value)
            && MultiUnitScopeGuard::allInScope($user, $post);
    }
}

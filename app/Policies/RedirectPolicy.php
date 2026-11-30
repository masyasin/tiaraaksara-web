<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Models\Redirect;
use App\Models\User;

/**
 * Kelola redirect (05 §3.2, FR-025). Tanpa scope unit — `redirects` global.
 */
final class RedirectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::RedirectManage->value);
    }

    public function view(User $user, Redirect $redirect): bool
    {
        return $user->can(Permission::RedirectManage->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::RedirectManage->value);
    }

    public function update(User $user, Redirect $redirect): bool
    {
        return $user->can(Permission::RedirectManage->value);
    }

    public function delete(User $user, Redirect $redirect): bool
    {
        return $user->can(Permission::RedirectManage->value);
    }
}

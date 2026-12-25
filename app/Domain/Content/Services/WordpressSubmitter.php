<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Access\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Akun yang tercatat sebagai pengaju revisi hasil impor: email yang diminta,
 * atau Super Admin aktif tertua.
 */
final class WordpressSubmitter
{
    public static function resolve(?string $email = null): ?User
    {
        $query = User::query()->where('status', 'active')->orderBy('id');

        if ($email !== null && $email !== '') {
            return $query->where('email', $email)->first();
        }

        return $query
            ->whereHas('roles', static fn (Builder $role) => $role->where('name', Role::SuperAdmin->value))
            ->first();
    }
}

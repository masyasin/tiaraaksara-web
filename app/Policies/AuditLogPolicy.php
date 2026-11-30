<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Audit\Models\AuditLog;
use App\Models\User;

/**
 * Penampil audit baca-saja (05 §2, FR-030). Scope per baris (06 §4 catatan
 * 6) ditegakkan di `AuditLogResource::getEloquentQuery()`.
 */
final class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::AuditView->value);
    }

    public function view(User $user, AuditLog $log): bool
    {
        if (! $user->can(Permission::AuditView->value)) {
            return false;
        }

        if ($user->all_units) {
            return true;
        }

        if (str_starts_with($log->action, 'auth.')) {
            return $log->actor_id === $user->getKey();
        }

        return $log->unit_id !== null && $user->inScope((int) $log->unit_id);
    }
}

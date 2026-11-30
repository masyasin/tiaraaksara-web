<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Enums\Role;
use App\Domain\Audit\Services\Audit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Mengaktifkan kembali pengguna yang nonaktif. Delegasi sama dengan
 * `DeactivateUser` (bukan `UserPolicy::update()` — lihat penjelasan di sana).
 */
final class ReactivateUser
{
    public function __construct(private readonly Audit $audit) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(User $actor, User $target): void
    {
        $this->authorize($actor, $target);

        $target->forceFill(['status' => 'active'])->save();

        $this->audit->record(
            action: 'user.updated',
            actorId: (int) $actor->getKey(),
            entityType: 'user',
            entityId: (int) $target->getKey(),
            before: ['status' => 'suspended'],
            after: ['status' => 'active'],
        );
    }

    /**
     * @throws AuthorizationException
     */
    private function authorize(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw new AuthorizationException('Anda tidak dapat mengubah akun sendiri (06 §7.4).');
        }

        if (! $actor->can(Permission::UserUpdate->value)) {
            throw new AuthorizationException('Anda tidak berhak mengaktifkan pengguna ini.');
        }

        $actorRole = $actor->highestRole();
        $targetRole = $target->highestRole();

        if ($actorRole === null) {
            throw new AuthorizationException('Akun Anda tidak memiliki role.');
        }

        if ($actorRole !== Role::SuperAdmin && $targetRole !== null && $targetRole->rank() >= $actorRole->rank()) {
            throw new AuthorizationException('Anda hanya dapat mengaktifkan pengguna berperingkat lebih rendah.');
        }

        if ($actor->all_units) {
            return;
        }

        if ($target->all_units || array_diff($target->scopeUnitIds(), $actor->scopeUnitIds()) !== []) {
            throw new AuthorizationException('Pengguna tersebut berada di luar scope Anda.');
        }
    }
}

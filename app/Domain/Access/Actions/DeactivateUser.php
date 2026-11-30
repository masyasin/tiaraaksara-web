<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Enums\Role;
use App\Domain\Access\Services\SessionRevoker;
use App\Domain\Audit\Services\Audit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Menonaktifkan pengguna (06 §7, SEC-024).
 *
 * Delegasi **tidak** memakai `UserPolicy::update()` langsung: Policy itu
 * mewajibkan peringkat role aktor **lebih tinggi** dari target, cocok untuk
 * CRUD umum, tetapi terlalu ketat untuk menonaktifkan — `super_admin` harus
 * bisa menonaktifkan `super_admin` lain (mis. akun terkompromi, 09 §9),
 * sama seperti pengecualian `AssignRoles` untuk pemberian role setara
 * (06 §7.2). Aturan di sini karena itu menyalin pola `AssignRoles`, bukan
 * memanggil Policy.
 *
 * 06 §7.3: minimal satu `super_admin` aktif non-vendor — menonaktifkan yang
 * terakhir **ditolak** (bukan sekadar peringatan seperti pergantian role di
 * `AssignRoles`, karena di sini akunnya benar-benar berhenti bisa login).
 */
final class DeactivateUser
{
    public function __construct(
        private readonly Audit $audit,
        private readonly SessionRevoker $sessions,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(User $actor, User $target): void
    {
        $this->authorize($actor, $target);

        if ($target->highestRole() === Role::SuperAdmin && ! $target->is_vendor && $this->activeSuperAdmins() <= 1) {
            throw new AuthorizationException('Minimal satu Super Admin aktif non-vendor harus tetap ada (06 §7.3).');
        }

        DB::transaction(function () use ($target): void {
            $target->forceFill(['status' => 'suspended'])->save();
        });

        $this->audit->record(
            action: 'user.suspended',
            actorId: (int) $actor->getKey(),
            entityType: 'user',
            entityId: (int) $target->getKey(),
        );

        $revoked = $this->sessions->forUser((int) $target->getKey());

        $this->audit->record(
            action: 'user.sessions_revoked',
            actorId: (int) $actor->getKey(),
            entityType: 'user',
            entityId: (int) $target->getKey(),
            after: ['count' => $revoked],
        );
    }

    /**
     * @throws AuthorizationException
     */
    private function authorize(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw new AuthorizationException('Anda tidak dapat menonaktifkan akun sendiri (06 §7.4).');
        }

        if (! $actor->can(Permission::UserUpdate->value)) {
            throw new AuthorizationException('Anda tidak berhak menonaktifkan pengguna ini.');
        }

        $actorRole = $actor->highestRole();
        $targetRole = $target->highestRole();

        if ($actorRole === null) {
            throw new AuthorizationException('Akun Anda tidak memiliki role.');
        }

        // 06 §7.1/§7.2: super_admin boleh menonaktifkan siapa pun termasuk
        // super_admin lain; role lain hanya target berperingkat lebih rendah.
        if ($actorRole !== Role::SuperAdmin && $targetRole !== null && $targetRole->rank() >= $actorRole->rank()) {
            throw new AuthorizationException('Anda hanya dapat menonaktifkan pengguna berperingkat lebih rendah.');
        }

        if ($actor->all_units) {
            return;
        }

        if ($target->all_units || array_diff($target->scopeUnitIds(), $actor->scopeUnitIds()) !== []) {
            throw new AuthorizationException('Pengguna tersebut berada di luar scope Anda.');
        }
    }

    private function activeSuperAdmins(): int
    {
        return User::query()
            ->where('status', 'active')
            ->where('is_vendor', false)
            ->role(Role::SuperAdmin->value)
            ->count();
    }
}

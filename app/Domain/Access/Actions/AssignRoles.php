<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Enums\Role;
use App\Domain\Audit\Services\Audit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Memberi role + scope unit kepada pengguna sesuai aturan delegasi 06 §7.
 *
 * Seluruh aturan diperiksa sebelum satu baris pun diubah, lalu penulisan
 * dilakukan dalam satu transaksi. Perubahan langsung berlaku karena cache
 * permission dibersihkan (06 §1.7).
 */
final class AssignRoles
{
    public function __construct(private readonly Audit $audit) {}

    /**
     * @param  list<int>  $unitIds
     *
     * @throws AuthorizationException
     */
    public function handle(User $actor, User $target, Role $role, array $unitIds = [], bool $allUnits = false): void
    {
        $unitIds = array_values(array_unique(array_map(static fn (mixed $id): int => (int) $id, $unitIds)));
        $actorRole = $this->authorize($actor, $target, $role, $unitIds, $allUnits);

        $before = [
            'roles' => $target->getRoleNames()->values()->all(),
            'unit_ids' => $target->scopeUnitIds(),
            'all_units' => (bool) $target->all_units,
        ];

        DB::transaction(function () use ($actor, $target, $role, $unitIds, $allUnits): void {
            $target->syncRoles([$role->value]);
            $target->all_units = $allUnits;

            if ($allUnits) {
                $target->units()->detach();
            } else {
                $target->units()->syncWithPivotValues($unitIds, [
                    'created_by' => $actor->getKey(),
                    'created_at' => now(),
                ]);
            }

            $target->updated_by = $actor->getKey();
            $target->save();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $target->unsetRelation('roles')->unsetRelation('permissions');
        $target->flushScopeCache();

        $after = [
            'roles' => [$role->value],
            'unit_ids' => $allUnits ? [] : $unitIds,
            'all_units' => $allUnits,
        ];

        // SEC-022: perubahan role/scope memicu email peringatan & audit.
        $this->audit->record(
            action: $before['roles'] === $after['roles'] ? 'user.scope_changed' : 'user.roles_changed',
            actorId: (int) $actor->getKey(),
            entityType: 'user',
            entityId: (int) $target->getKey(),
            before: $before,
            after: $after,
        );

        // Peringatan 06 §7.3 bila super_admin aktif non-vendor tinggal satu.
        if ($role === Role::SuperAdmin && $this->activeSuperAdmins() < 2) {
            logger()->warning('Hanya satu super_admin aktif non-vendor tersisa.', [
                'actor_id' => $actor->getKey(),
                'target_id' => $target->getKey(),
            ]);
        }
    }

    /**
     * @param  list<int>  $unitIds
     */
    private function authorize(User $actor, User $target, Role $role, array $unitIds, bool $allUnits): Role
    {
        // 06 §7.4: tidak ada perubahan akses untuk diri sendiri.
        if ($actor->is($target)) {
            throw new AuthorizationException('Anda tidak dapat mengubah role, scope, atau status akun sendiri.');
        }

        if (! $actor->can(Permission::UserUpdate->value)) {
            throw new AuthorizationException('Anda tidak berhak mengubah akses pengguna.');
        }

        $actorRole = $actor->highestRole();

        if ($actorRole === null) {
            throw new AuthorizationException('Akun Anda tidak memiliki role.');
        }

        // 06 §7.2: role yayasan hanya dari super_admin.
        if ($role->requiresSuperAdmin() && $actorRole !== Role::SuperAdmin) {
            throw new AuthorizationException('Hanya Super Admin yang dapat memberi role '.$role->label().'.');
        }

        // 06 §7.1: role yang diberikan harus lebih rendah, kecuali super_admin
        // yang juga boleh memberi role setara (06 §7.2).
        if ($actorRole !== Role::SuperAdmin && $role->rank() >= $actorRole->rank()) {
            throw new AuthorizationException('Anda hanya dapat memberi role yang lebih rendah dari role Anda.');
        }

        // 06 §7.2: hanya super_admin & admin_yayasan yang memberi all_units.
        if ($allUnits && ! $actorRole->isYayasanWide()) {
            throw new AuthorizationException('Hanya Admin Yayasan atau Super Admin yang dapat memberi akses semua unit.');
        }

        if (! $allUnits && $unitIds === []) {
            throw new AuthorizationException('Pilih minimal satu unit untuk role ini.');
        }

        $outsideScope = array_diff($unitIds, $actor->scopeUnitIds());

        if ($outsideScope !== []) {
            throw new AuthorizationException('Unit yang dipilih berada di luar scope Anda.');
        }

        // Target harus berada dalam jangkauan aktor (06 §7.1).
        if (! $actor->all_units) {
            if ($target->all_units) {
                throw new AuthorizationException('Pengguna tersebut memiliki akses semua unit.');
            }

            if (array_diff($target->scopeUnitIds(), $actor->scopeUnitIds()) !== []) {
                throw new AuthorizationException('Pengguna tersebut berada di luar scope Anda.');
            }
        }

        return $actorRole;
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

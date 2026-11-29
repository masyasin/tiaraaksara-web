<?php

declare(strict_types=1);

namespace App\Domain\Access\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Scope unit untuk konten multi-unit (06 §1.3, 06 §1.5): baris terlihat bila
 * paling sedikit satu unit relasinya dalam scope pengguna, atau bila tidak
 * punya unit sama sekali dan pengguna memegang `all_units` (konten yayasan).
 *
 * Model yang memakai scope ini wajib punya relasi `units()`. Sama seperti
 * `UnitScope`, scope hanya aktif saat ada pengguna panel yang login.
 *
 * @implements Scope<Model>
 */
final class MultiUnitScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $unitIds = $user->scopeUnitIds();
        $includeFoundation = $user->all_units;

        $builder->where(function (Builder $query) use ($unitIds, $includeFoundation): void {
            $query->whereHas('units', function (Builder $relation) use ($unitIds): void {
                $unitIds === []
                    ? $relation->whereRaw('1 = 0')
                    : $relation->whereIn('units.id', $unitIds);
            });

            if ($includeFoundation) {
                $query->orWhereDoesntHave('units');
            }
        });
    }
}

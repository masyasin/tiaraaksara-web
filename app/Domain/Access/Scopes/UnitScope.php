<?php

declare(strict_types=1);

namespace App\Domain\Access\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Scope unit global 06 §1.3: query hanya melihat baris dengan `unit_id`
 * dalam scope pengguna, ditambah konten yayasan (`unit_id IS NULL`) bila
 * pengguna memegang `all_units`.
 *
 * Scope hanya aktif bila ada pengguna panel yang login; proses konsol,
 * job, dan situs publik membaca seluruh data. Rekaman di luar scope yang
 * diakses lewat route binding tidak ditemukan → 404.
 *
 * @implements Scope<Model>
 */
final class UnitScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $column = $model->qualifyColumn('unit_id');
        $unitIds = $user->scopeUnitIds();
        $includeFoundation = $user->all_units;

        $builder->where(function (Builder $query) use ($column, $unitIds, $includeFoundation): void {
            if ($unitIds === []) {
                // Pemegang all_units tanpa unit terpasang tetap melihat konten
                // yayasan; tanpa itu tidak ada yang boleh dilihat.
                $includeFoundation
                    ? $query->whereNull($column)
                    : $query->whereRaw('1 = 0');

                return;
            }

            $query->whereIn($column, $unitIds);

            if ($includeFoundation) {
                $query->orWhereNull($column);
            }
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Access\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Konten yayasan tanpa kolom unit (06 §1.4): pengguna tanpa `all_units` tidak
 * melihat satu baris pun, sehingga route binding menghasilkan 404. Sama seperti
 * `UnitScope`, hanya aktif saat ada pengguna panel yang login.
 *
 * @implements Scope<Model>
 */
final class FoundationScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if ($user instanceof User && ! $user->all_units) {
            $builder->whereRaw('1 = 0');
        }
    }
}

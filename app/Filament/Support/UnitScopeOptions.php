<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\Unit;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Pilihan unit pada form konten yang dibatasi scope pengguna (BR-014,
 * 06 §1.5). Admin unit hanya melihat unitnya; pemegang `all_units` melihat
 * semua unit.
 */
final class UnitScopeOptions
{
    /**
     * @return array<int, string>
     */
    public static function labels(): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return [];
        }

        $query = Unit::query()->orderBy('sort_order');

        if (! $user->all_units) {
            $query->whereKey($user->scopeUnitIds());
        }

        $options = [];

        foreach ($query->pluck('short_name', 'id')->all() as $id => $label) {
            $options[(int) $id] = (string) $label;
        }

        return $options;
    }

    /**
     * Batasi query relasi `units` pada konten multi-unit.
     *
     * @param  Builder<Unit>  $query
     */
    public static function limitRelation(Builder $query): void
    {
        $user = Auth::user();

        if ($user instanceof User && ! $user->all_units) {
            $query->whereKey($user->scopeUnitIds());
        }
    }

    /**
     * Aturan validasi pilihan unit: semua unit terpilih wajib dalam scope.
     *
     * Dikembalikan sebagai objek `ValidationRule`, bukan `Closure`, karena
     * Filament mengevaluasi closure rule dengan dependency injection sehingga
     * parameter `$attribute` milik Laravel dianggap tidak dapat diselesaikan.
     */
    public static function rule(): ValidationRule
    {
        return new class implements ValidationRule
        {
            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                $user = Auth::user();

                if (! $user instanceof User) {
                    return;
                }

                foreach ((array) $value as $id) {
                    if ($id === null || $id === '') {
                        continue;
                    }

                    if (! $user->inScope((int) $id)) {
                        $fail('Anda hanya dapat memilih unit dalam scope Anda.');

                        return;
                    }
                }
            }
        };
    }
}

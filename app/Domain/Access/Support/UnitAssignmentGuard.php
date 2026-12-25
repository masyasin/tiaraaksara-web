<?php

declare(strict_types=1);

namespace App\Domain\Access\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Pengguna panel hanya boleh menautkan atau melepas konten dari unit dalam
 * scope-nya (BR-014, 06 §1.3), juga bila form dilewati. Konsol, job, dan
 * seeder (tanpa pengguna login) tidak dibatasi.
 */
final class UnitAssignmentGuard
{
    private const string MESSAGE = 'Anda hanya dapat memilih unit dalam scope Anda.';

    /**
     * Kolom `unit_id`: nilai baru, dan nilai lama bila baris sudah ada.
     */
    public static function assertColumn(Model $model): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $allowed = $user->inScope(self::unitId($model->getAttribute('unit_id')))
            && (! $model->exists || $user->inScope(self::unitId($model->getOriginal('unit_id'))));

        if (! $allowed) {
            throw ValidationException::withMessages(['data.unit_id' => self::MESSAGE]);
        }
    }

    /**
     * Satu baris pivot konten multi-unit.
     */
    public static function assertLink(int $unitId): void
    {
        $user = Auth::user();

        if ($user instanceof User && ! $user->inScope($unitId)) {
            throw ValidationException::withMessages(['data.units' => self::MESSAGE]);
        }
    }

    private static function unitId(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}

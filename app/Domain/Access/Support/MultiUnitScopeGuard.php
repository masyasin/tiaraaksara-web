<?php

declare(strict_types=1);

namespace App\Domain\Access\Support;

use App\Domain\Access\Contracts\MultiUnitContent;
use App\Models\User;

/**
 * Pemeriksaan scope untuk konten multi-unit di Policy (06 §1.5, BR-014).
 *
 * `view` cukup satu unit dalam scope; `update`/`delete`/`publish` wajib
 * seluruh unit relasinya dalam scope. Konten tanpa unit = konten yayasan,
 * hanya untuk pemegang `all_units` (06 §1.4).
 */
final class MultiUnitScopeGuard
{
    public static function anyInScope(User $user, MultiUnitContent $record): bool
    {
        return self::check($user, $record, requireAll: false);
    }

    public static function allInScope(User $user, MultiUnitContent $record): bool
    {
        return self::check($user, $record, requireAll: true);
    }

    private static function check(User $user, MultiUnitContent $record, bool $requireAll): bool
    {
        $unitIds = $record->unitIds();

        if ($unitIds === []) {
            return $user->all_units;
        }

        foreach ($unitIds as $unitId) {
            $inScope = $user->inScope($unitId);

            if ($requireAll && ! $inScope) {
                return false;
            }

            if (! $requireAll && $inScope) {
                return true;
            }
        }

        return $requireAll;
    }
}

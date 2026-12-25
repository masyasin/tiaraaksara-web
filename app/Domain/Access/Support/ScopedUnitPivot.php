<?php

declare(strict_types=1);

namespace App\Domain\Access\Support;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot `units()` konten multi-unit: menambah atau melepas unit di luar scope
 * pengguna ditolak (BR-014).
 */
final class ScopedUnitPivot extends Pivot
{
    protected static function booted(): void
    {
        $guard = static function (self $pivot): void {
            UnitAssignmentGuard::assertLink((int) $pivot->getAttribute('unit_id'));
        };

        self::creating($guard);
        self::deleting($guard);
    }
}

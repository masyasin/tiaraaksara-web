<?php

declare(strict_types=1);

namespace App\Domain\Access\Concerns;

use App\Domain\Access\Scopes\MultiUnitScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dipakai model konten multi-unit (fasilitas, testimoni) yang unitnya lewat
 * pivot `units()` (06 §1.3).
 */
trait HasMultiUnitScope
{
    public static function bootHasMultiUnitScope(): void
    {
        static::addGlobalScope(new MultiUnitScope);
    }

    /**
     * Query tanpa batasan unit — untuk konsol, seeder, dan pemeriksaan
     * otorisasi yang memang perlu melihat di luar scope.
     *
     * @return Builder<*>
     */
    public static function withoutUnitScope(): Builder
    {
        return static::query()->withoutGlobalScope(MultiUnitScope::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Access\Concerns;

use App\Domain\Access\Scopes\UnitScope;
use App\Domain\Access\Support\UnitAssignmentGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Dipakai model konten yang memiliki kolom `unit_id` (langsung atau lewat
 * relasi unit tunggal). Model multi-unit (fasilitas, testimoni, berita)
 * memakai scope relasi masing-masing di T-017/T-018.
 */
trait HasUnitScope
{
    public static function bootHasUnitScope(): void
    {
        static::addGlobalScope(new UnitScope);

        static::saving(static function (Model $model): void {
            if (! $model->exists || $model->isDirty('unit_id')) {
                UnitAssignmentGuard::assertColumn($model);
            }
        });
    }

    /**
     * Query tanpa batasan unit — hanya untuk proses konsol, seeder, dan
     * pemeriksaan otorisasi yang memang perlu melihat di luar scope.
     *
     * @return Builder<*>
     */
    public static function withoutUnitScope(): Builder
    {
        return static::query()->withoutGlobalScope(UnitScope::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Access\Concerns;

use App\Domain\Access\Scopes\FoundationScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dipakai model konten yang selalu milik yayasan (halaman).
 */
trait HasFoundationScope
{
    public static function bootHasFoundationScope(): void
    {
        static::addGlobalScope(new FoundationScope);
    }

    /**
     * @return Builder<*>
     */
    public static function withoutUnitScope(): Builder
    {
        return static::query()->withoutGlobalScope(FoundationScope::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Content\Concerns;

use App\Domain\Content\Services\PageCache;
use Illuminate\Support\Facades\DB;

/**
 * BR-010 untuk model tanpa kolom status publikasi sendiri — visibilitasnya
 * bergantung sepenuhnya pada induk (mis. `unit_programs` tampil selalu bila
 * `units.is_active`, BR-007) atau selalu tampil begitu ada (`site_settings`,
 * `redirects`). Setiap simpan/hapus menaikkan versi cache tanpa syarat.
 *
 * Tanpa pendaftaran `restored`: model pemakai trait ini tidak memakai
 * `SoftDeletes`, dan `restored` bukan event bawaan `Model` — memanggilnya
 * lewat `static::restored()` akan jatuh ke `__callStatic` (`new static`),
 * yang memicu `bootIfNotBooted()` lagi saat model ini masih dalam proses
 * boot.
 */
trait BumpsPageCacheOnSave
{
    use BumpsPageCacheOnMediaChange;

    protected static function bootBumpsPageCacheOnSave(): void
    {
        $bump = static function (): void {
            DB::afterCommit(static fn () => app(PageCache::class)->bump());
        };

        static::created($bump);
        static::updated($bump);
        static::deleted($bump);
    }
}

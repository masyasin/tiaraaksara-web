<?php

declare(strict_types=1);

namespace App\Domain\Content\Concerns;

use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Services\PageCache;
use Illuminate\Support\Facades\DB;

/**
 * BR-010 untuk model dengan kolom `status` sederhana (`PublishStatus`) —
 * versi cache naik hanya bila baris tampil sebelum atau sesudah perubahan,
 * sama seperti `Post::flushPageCache()`. Draf-ke-draf tidak menyentuh cache.
 *
 * Tanpa pendaftaran `restored`: model pemakai trait ini tidak memakai
 * `SoftDeletes`, dan `restored` bukan event bawaan `Model` — memanggilnya
 * lewat `static::restored()` akan jatuh ke `__callStatic` (`new static`),
 * yang memicu `bootIfNotBooted()` lagi saat model ini masih dalam proses
 * boot.
 */
trait BumpsPageCacheOnPublish
{
    use BumpsPageCacheOnMediaChange;

    protected static function bootBumpsPageCacheOnPublish(): void
    {
        static::created(static function (self $model): void {
            $model->maybeBumpPageCacheOnPublish();
        });
        static::updated(static function (self $model): void {
            $model->maybeBumpPageCacheOnPublish();
        });
        static::deleted(static function (self $model): void {
            $model->maybeBumpPageCacheOnPublish();
        });
    }

    private function maybeBumpPageCacheOnPublish(): void
    {
        $wasPublished = $this->getOriginal('status') === PublishStatus::Published;
        $isPublished = $this->getAttribute('status') === PublishStatus::Published;

        if (! $wasPublished && ! $isPublished) {
            return;
        }

        DB::afterCommit(static fn () => app(PageCache::class)->bump());
    }
}

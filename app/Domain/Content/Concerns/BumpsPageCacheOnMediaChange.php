<?php

declare(strict_types=1);

namespace App\Domain\Content\Concerns;

use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Services\PageCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * BR-010 untuk foto: mengganti atau menghapus berkas media tidak mengubah
 * kolom apa pun pada pemiliknya, sehingga event model pemilik tidak menyala.
 *
 * Listener dipasang **sekali** per aplikasi dan melayani semua pemilik media,
 * termasuk `Post` yang tidak memakai trait cache: di jalur panel, revisi, dan
 * seeder, model ber-trait (minimal `Unit`, lewat relasi `units`) sudah di-boot
 * sebelum sampul berita ditulis.
 */
trait BumpsPageCacheOnMediaChange
{
    protected static function bootBumpsPageCacheOnMediaChange(): void
    {
        if (app()->bound('tiara.page-cache.media-listener')) {
            return;
        }

        app()->instance('tiara.page-cache.media-listener', true);

        $bump = static function (Media $media): void {
            $owner = $media->model;

            if (! $owner instanceof Model) {
                return;
            }

            // Pemilik tanpa kolom `status` (unit, program unit) selalu dianggap tampil.
            $status = $owner->getAttribute('status');

            if ($status !== null && $status !== PublishStatus::Published && $status !== PostStatus::Published) {
                return;
            }

            DB::afterCommit(static fn () => app(PageCache::class)->bump());
        };

        Media::saved($bump);
        Media::deleted($bump);
    }
}

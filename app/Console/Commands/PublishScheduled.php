<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Access\Scopes\MultiUnitScope;
use App\Domain\Audit\Services\Audit;
use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menerbitkan berita terjadwal yang sudah jatuh tempo (BR-009).
 *
 * Dijalankan setiap 5 menit oleh scheduler. `withoutOverlapping()` mencegah
 * dua proses berjalan bersamaan bila cron sebelumnya masih aktif.
 *
 * Cache halaman naik via event `saved` di model Post (BR-010) setelah
 * setiap transaksi commit.
 */
final class PublishScheduled extends Command
{
    protected $signature = 'tiara:publish-scheduled';

    protected $description = 'Terbitkan berita terjadwal yang sudah jatuh tempo';

    public function handle(Audit $audit): int
    {
        Post::query()
            ->withoutGlobalScope(MultiUnitScope::class)
            ->where('status', PostStatus::Scheduled->value)
            ->where('published_at', '<=', now())
            ->chunkById(50, function (iterable $posts) use ($audit): void {
                foreach ($posts as $post) {
                    DB::transaction(function () use ($post, $audit): void {
                        /** @var Post $locked */
                        $locked = Post::query()
                            ->withoutGlobalScope(MultiUnitScope::class)
                            ->lockForUpdate()
                            ->findOrFail($post->getKey());

                        if ($locked->status !== PostStatus::Scheduled || $locked->published_at === null || $locked->published_at->isFuture()) {
                            return;
                        }

                        $locked->status = PostStatus::Published->value;
                        $locked->lock_version = $locked->lock_version + 1;
                        $locked->save();

                        $audit->record(
                            action: 'content.saved',
                            actorId: null,
                            entityType: 'post',
                            entityId: $locked->getKey(),
                            unitId: $locked->revisionUnitId(),
                            after: ['status' => PostStatus::Published->value, 'source' => 'scheduler'],
                        );
                    });
                }
            });

        return self::SUCCESS;
    }
}

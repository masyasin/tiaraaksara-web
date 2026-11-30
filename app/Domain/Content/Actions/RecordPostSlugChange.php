<?php

declare(strict_types=1);

namespace App\Domain\Content\Actions;

use App\Domain\Content\Models\Redirect;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat redirect 301 dari slug berita terbit yang lama ke yang baru
 * (BR-011), mengikuti aturan BR-008:
 *
 *  - rantai ditolak: redirect lama yang menuju slug sebelumnya diarahkan
 *    langsung ke slug terbaru;
 *  - siklus dicegah: bila slug dikembalikan ke slug yang pernah dialihkan,
 *    redirect dari slug itu dihapus.
 *
 * Berita ditampilkan di host portal (05 §2 `/berita/{slug}`), sehingga
 * redirect dicatat untuk host apex `tiara.domain`.
 */
final class RecordPostSlugChange
{
    public function handle(string $oldSlug, string $newSlug): void
    {
        if ($oldSlug === $newSlug) {
            return;
        }

        $host = (string) config('tiara.domain');
        $oldTarget = '/berita/'.$oldSlug;
        $newTarget = '/berita/'.$newSlug;

        DB::transaction(function () use ($host, $oldSlug, $newSlug, $oldTarget, $newTarget): void {
            Redirect::query()
                ->where('from_host', $host)
                ->where('from_path', Redirect::normalizePath('/berita/'.$newSlug))
                ->delete();

            Redirect::query()
                ->where('to_url', $oldTarget)
                ->update(['to_url' => $newTarget]);

            Redirect::query()->updateOrCreate(
                [
                    'from_host' => $host,
                    'from_path' => Redirect::normalizePath('/berita/'.$oldSlug),
                ],
                [
                    'to_url' => $newTarget,
                    'status_code' => 301,
                    'created_by' => auth()->id(),
                ],
            );
        });
    }
}

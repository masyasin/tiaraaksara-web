<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Models\Post;
use Illuminate\Support\Str;

/**
 * Slug berita (BR-011): huruf kecil, `-`, tanpa diakritik, maksimal 160;
 * bentrok → akhiran `-2`, `-3`, …
 *
 * Berita terhapus lunak tetap dihitung karena unique key `uq_posts_slug`
 * mencakup seluruh baris.
 */
final class PostSlugger
{
    public const MAX_LENGTH = 160;

    private const FALLBACK = 'berita';

    public function unique(string $source, ?int $ignoreId = null): string
    {
        $base = $this->base($source);

        if (! $this->taken($base, $ignoreId)) {
            return $base;
        }

        for ($suffix = 2; ; $suffix++) {
            $tail = '-'.$suffix;
            $candidate = rtrim(mb_substr($base, 0, self::MAX_LENGTH - strlen($tail)), '-').$tail;

            if (! $this->taken($candidate, $ignoreId)) {
                return $candidate;
            }
        }
    }

    private function base(string $source): string
    {
        // `Str::slug` membuang `/` dan `\` tanpa menggantinya dengan `-`
        // (hanya spasi yang diganti), sehingga "2026/2027" jadi "20262027".
        $normalized = str_replace(['/', '\\'], '-', $source);
        $slug = rtrim(mb_substr(Str::slug($normalized), 0, self::MAX_LENGTH), '-');

        return $slug === '' ? self::FALLBACK : $slug;
    }

    private function taken(string $slug, ?int $ignoreId): bool
    {
        return Post::query()
            ->withoutGlobalScopes()
            ->withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }
}

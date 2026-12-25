<?php

declare(strict_types=1);

namespace App\Domain\Content\Concerns;

use App\Domain\Content\Actions\RecordSlugChange;
use App\Domain\Content\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Slug alamat publik (halaman, album, fasilitas), aturannya sama dengan BR-011:
 * huruf kecil, `-`, tanpa diakritik. Slug kosong dibuat unik dari judul; slug
 * ketikan admin hanya dirapikan (bentrok ditolak form dan unique key). Judul
 * yang berubah tidak mengubah slug, agar alamat yang sudah dibagikan tetap ada.
 *
 * @phpstan-require-extends Model
 */
trait HasSlug
{
    /**
     * Kolom sumber slug (`title` atau `name`).
     */
    abstract protected function slugSource(): string;

    abstract protected function slugMaxLength(): int;

    /**
     * Awalan alamat publik berakhiran `/`, untuk redirect saat slug diganti.
     */
    abstract protected function slugPathPrefix(): string;

    protected static function bootHasSlug(): void
    {
        static::saving(static function (self $model): void {
            $model->fillSlug();
        });

        static::updated(static function (self $model): void {
            $model->recordSlugChange();
        });
    }

    public function normalizeSlug(string $source): string
    {
        return $this->slugify($source);
    }

    /**
     * Apakah alamat ketikan admin, setelah dirapikan, sudah dipakai baris lain
     * (termasuk baris di luar scope pengguna).
     */
    public function slugConflicts(string $given): bool
    {
        return $this->slugTaken($this->slugify($given));
    }

    /**
     * BR-011: hanya alamat yang sedang terbit yang dialihkan.
     */
    private function recordSlugChange(): void
    {
        if (! $this->wasChanged('slug') || $this->getOriginal('status') !== PublishStatus::Published) {
            return;
        }

        app(RecordSlugChange::class)->handle(
            $this->slugPathPrefix(),
            (string) $this->getOriginal('slug'),
            (string) $this->getAttribute('slug'),
        );
    }

    private function fillSlug(): void
    {
        $given = trim((string) $this->getAttribute('slug'));

        if ($given === '') {
            $this->setAttribute('slug', $this->uniqueSlug((string) $this->getAttribute($this->slugSource())));

            return;
        }

        if ($this->isDirty('slug')) {
            $this->setAttribute('slug', $this->slugify($given));
        }
    }

    private function uniqueSlug(string $source): string
    {
        $base = $this->slugify($source);
        $candidate = $base;

        for ($suffix = 2; $this->slugTaken($candidate); $suffix++) {
            $tail = '-'.$suffix;
            $candidate = rtrim(substr($base, 0, $this->slugMaxLength() - strlen($tail)), '-').$tail;
        }

        return $candidate;
    }

    private function slugify(string $source): string
    {
        // `Str::slug` membuang `/` tanpa menggantinya dengan `-`.
        $slug = Str::slug(str_replace(['/', '\\'], '-', $source));
        $slug = rtrim(substr($slug, 0, $this->slugMaxLength()), '-');

        return $slug === '' ? $this->getMorphClass() : $slug;
    }

    private function slugTaken(string $slug): bool
    {
        return static::query()
            ->withoutGlobalScopes()
            ->where('slug', $slug)
            ->when($this->exists, fn ($query) => $query->whereKeyNot($this->getKey()))
            ->exists();
    }
}

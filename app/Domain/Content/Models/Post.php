<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasMultiUnitScope;
use App\Domain\Access\Contracts\MultiUnitContent;
use App\Domain\Access\Support\ScopedUnitPivot;
use App\Domain\Content\Actions\RecordSlugChange;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Domain\Content\Services\HtmlSanitizer;
use App\Domain\Content\Services\PageCache;
use App\Domain\Content\Services\PostSlugger;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;

/**
 * Berita (04 §5.2 `posts`). Multi-unit lewat `post_units`, soft delete.
 *
 * Invarian ditegakkan di model agar berlaku untuk semua jalur tulis (form,
 * persetujuan revisi, rollback, scheduler):
 *  - `body_html` selalu disanitasi sebelum tersimpan (SEC-009);
 *  - `slug` dibuat dari judul bila kosong dan tidak pernah berubah sendiri;
 *    perubahan slug berita terbit membuat redirect 301 (BR-011);
 *  - berita terbit/terjadwal wajib punya `published_at` (CHECK DB, BR-009);
 *  - berita yang tampil di situs berubah → versi cache halaman naik (BR-010).
 */
#[Fillable([
    'public_id',
    'slug',
    'title',
    'excerpt',
    'body_html',
    'status',
    'published_at',
    'seo_title',
    'seo_description',
    'legacy_wp_id',
    'legacy_path',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Post extends Model implements HasMedia, MultiUnitContent, RevisionableModel
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    use HasMultiUnitScope;
    use Revisionable;
    use SoftDeletes;
    use UsesPhotoCollections;

    /**
     * Id admin memakai ULID (04 §1), bukan id autoincrement.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected static function newFactory(): PostFactory
    {
        return PostFactory::new();
    }

    /**
     * Sampul + gambar dalam isi (05 §3.3).
     *
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::POST_COVER, MediaCollection::POST_INLINE];
    }

    /**
     * @return list<int>
     */
    protected function photoWidths(): array
    {
        return [480, 960, 1600];
    }

    /**
     * @return list<string>
     */
    protected function revisionMediaRelations(): array
    {
        return [MediaCollection::POST_COVER, MediaCollection::POST_INLINE];
    }

    public static function revisionAlias(): string
    {
        return 'post';
    }

    /**
     * @return BelongsToMany<Unit, $this, ScopedUnitPivot>
     */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'post_units')->using(ScopedUnitPivot::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PostStatus::Published->value);
    }

    /**
     * @return list<int>
     */
    public function unitIds(): array
    {
        $ids = $this->units()->orderBy('units.id')->pluck('units.id')->all();

        return array_values(array_map(static fn (mixed $id): int => (int) $id, $ids));
    }

    public function revisionUnitId(): ?int
    {
        return $this->unitIds()[0] ?? null;
    }

    /**
     * Berita sedang tampil di situs (08 §4): terbit dan `published_at`
     * sudah lewat.
     */
    public function isLive(): bool
    {
        return $this->status === PostStatus::Published
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now());
    }

    protected static function booted(): void
    {
        self::creating(function (Post $post): void {
            if (! is_string($post->getAttribute('public_id')) || $post->getAttribute('public_id') === '') {
                $post->setAttribute('public_id', (string) Str::ulid());
            }

            if (! is_string($post->getAttribute('slug')) || trim($post->getAttribute('slug')) === '') {
                $post->setAttribute('slug', app(PostSlugger::class)->unique((string) $post->getAttribute('title')));
            }
        });

        self::saving(function (Post $post): void {
            $post->setAttribute(
                'body_html',
                app(HtmlSanitizer::class)->clean((string) $post->getAttribute('body_html')),
            );

            $post->guardSchedule();
        });

        self::created(function (Post $post): void {
            $post->flushPageCache();
        });

        self::updated(function (Post $post): void {
            $post->recordSlugChange();
            $post->flushPageCache();
        });

        self::deleted(function (Post $post): void {
            $post->flushPageCache();
        });

        self::restored(function (Post $post): void {
            $post->flushPageCache();
        });
    }

    /**
     * Waktu disimpan UTC, ditampilkan WIB (CLAUDE.md §5). Cast `datetime`
     * bawaan Eloquent men-stringify Carbon lewat `format()` tepat saat
     * atribut di-set (bukan saat simpan), tanpa mengonversi zona waktu —
     * Carbon WIB akan tersimpan sebagai wall-clock WIB pada kolom yang
     * seharusnya UTC. Accessor/mutator ini memastikan nilai apa pun yang
     * di-set (dari factory, form, atau rollback revisi) dikonversi ke UTC
     * terlebih dahulu.
     *
     * @return Attribute<?CarbonImmutable, CarbonInterface|string|null>
     */
    protected function publishedAt(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?CarbonImmutable => $value === null ? null : CarbonImmutable::parse($value, 'UTC'),
            set: fn (CarbonInterface|string|null $value): ?string => $value === null ? null : CarbonImmutable::parse($value)->utc()->toDateTimeString(),
        );
    }

    /**
     * BR-009 + CHECK `ck_posts_schedule`: terbit tanpa tanggal memakai
     * waktu sekarang; terjadwal tanpa tanggal ditolak dengan pesan pada
     * field form, bukan galat DB. "Terbit" berwaktu masa depan disimpan
     * sebagai terjadwal, agar `tiara:publish-scheduled` menaikkan versi cache
     * saat waktunya tiba (BR-010).
     */
    private function guardSchedule(): void
    {
        if ($this->getAttribute('published_at') !== null) {
            if ($this->status === PostStatus::Published && $this->published_at?->isFuture() === true) {
                $this->setAttribute('status', PostStatus::Scheduled);
            }

            return;
        }

        if ($this->status === PostStatus::Published) {
            $this->setAttribute('published_at', now());

            return;
        }

        if ($this->status === PostStatus::Scheduled) {
            throw ValidationException::withMessages([
                'data.published_at' => 'Tanggal terbit wajib diisi untuk berita terjadwal (BR-009).',
            ]);
        }
    }

    /**
     * BR-011: hanya slug yang pernah terbit (status asal `published`) yang
     * dialihkan. Slug draf atau terjadwal belum pernah diakses publik.
     */
    private function recordSlugChange(): void
    {
        if (! $this->wasChanged('slug')) {
            return;
        }

        if ($this->getOriginal('status') !== PostStatus::Published) {
            return;
        }

        app(RecordSlugChange::class)->handle(
            '/berita/',
            (string) $this->getOriginal('slug'),
            (string) $this->getAttribute('slug'),
        );
    }

    /**
     * BR-010: versi cache naik bila berita tampil sebelum atau sesudah
     * perubahan. Perubahan draf/terjadwal tidak menyentuh cache. Dijalankan
     * setelah commit agar halaman tidak tersaji ulang dari data lama.
     */
    private function flushPageCache(): void
    {
        $wasPublished = $this->getOriginal('status') === PostStatus::Published;

        if ($this->status !== PostStatus::Published && ! $wasPublished) {
            return;
        }

        DB::afterCommit(static fn () => app(PageCache::class)->bump());
    }

    /**
     * @return array<string, list<string>>
     */
    protected function revisionPivotRelations(): array
    {
        return ['units' => []];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'legacy_wp_id' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }
}

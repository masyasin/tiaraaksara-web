<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

/**
 * Berita (04 §5.2 `posts`). Multi-unit lewat `post_units`, soft delete.
 *
 * `body_html` disanitasi saat simpan dan render (SEC-009) — sanitasi
 * dijalankan di T-018 saat rich editor dibuat, bukan di model ini.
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
final class Post extends Model implements HasMedia, RevisionableModel
{
    use Revisionable;
    use SoftDeletes;
    use UsesPhotoCollections;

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
     * @return BelongsToMany<Unit, $this>
     */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'post_units');
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PostStatus::Published->value);
    }

    public function revisionUnitId(): ?int
    {
        $first = $this->units()->orderBy('units.id')->value('units.id');

        return $first === null ? null : (int) $first;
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
            'published_at' => 'datetime',
            'legacy_wp_id' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }
}

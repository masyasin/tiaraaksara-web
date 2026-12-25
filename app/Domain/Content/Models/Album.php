<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasUnitScope;
use App\Domain\Content\Concerns\BumpsPageCacheOnPublish;
use App\Domain\Content\Concerns\HasSlug;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\AlbumCategory;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Database\Factories\AlbumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;

/**
 * Album foto kegiatan (04 §5.2 `albums`). `unit_id` NULL = milik yayasan.
 * Foto ada di koleksi media `gallery`.
 *
 * @property int|null $unit_id
 * @property string $slug
 * @property string $title
 * @property string|null $description
 * @property AlbumCategory $category
 * @property CarbonImmutable|null $event_date
 */
#[Fillable([
    'unit_id',
    'slug',
    'title',
    'description',
    'category',
    'event_date',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Album extends Model implements HasMedia, RevisionableModel
{
    use BumpsPageCacheOnPublish;

    /** @use HasFactory<AlbumFactory> */
    use HasFactory;

    use HasSlug;
    use HasUnitScope;
    use Revisionable;
    use UsesPhotoCollections;

    public static function revisionAlias(): string
    {
        return 'album';
    }

    protected static function newFactory(): AlbumFactory
    {
        return AlbumFactory::new();
    }

    protected function slugSource(): string
    {
        return 'title';
    }

    protected function slugMaxLength(): int
    {
        return 160;
    }

    protected function slugPathPrefix(): string
    {
        return '/galeri/';
    }

    /**
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::ALBUM_GALLERY];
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
        return [MediaCollection::ALBUM_GALLERY];
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'category' => AlbumCategory::class,
            'event_date' => 'immutable_date',
            'unit_id' => 'integer',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

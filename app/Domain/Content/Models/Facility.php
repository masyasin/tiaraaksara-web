<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasMultiUnitScope;
use App\Domain\Access\Contracts\MultiUnitContent;
use App\Domain\Access\Support\ScopedUnitPivot;
use App\Domain\Content\Concerns\BumpsPageCacheOnPublish;
use App\Domain\Content\Concerns\HasSlug;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\MediaLibrary\HasMedia;

/**
 * Fasilitas (04 §5.2 `facilities`). Tidak punya `unit_id` langsung: unit
 * dihubungkan lewat pivot `unit_facilities` (06 §1.3, model multi-unit).
 */
#[Fillable([
    'name',
    'slug',
    'description',
    'is_featured',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Facility extends Model implements HasMedia, MultiUnitContent, RevisionableModel
{
    use BumpsPageCacheOnPublish;
    use HasMultiUnitScope;
    use HasSlug;
    use Revisionable;
    use UsesPhotoCollections;

    protected function slugSource(): string
    {
        return 'name';
    }

    protected function slugMaxLength(): int
    {
        return 100;
    }

    protected function slugPathPrefix(): string
    {
        return '/fasilitas/';
    }

    /**
     * Sampul dan galeri fasilitas (05 §3.3).
     *
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::FACILITY_PHOTO, MediaCollection::FACILITY_GALLERY];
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
        return [MediaCollection::FACILITY_PHOTO, MediaCollection::FACILITY_GALLERY];
    }

    public static function revisionAlias(): string
    {
        return 'facility';
    }

    /**
     * @return BelongsToMany<Unit, $this, ScopedUnitPivot>
     */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'unit_facilities')
            ->withPivot('sort_order')
            ->using(ScopedUnitPivot::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value);
    }

    /**
     * @return list<int>
     */
    public function unitIds(): array
    {
        $ids = $this->units()->orderBy('units.id')->pluck('units.id')->all();

        return array_values(array_map(static fn (mixed $id): int => (int) $id, $ids));
    }

    /**
     * Fasilitas bersifat multi-unit; revisi dianggap yayasan bila tidak
     * terhubung ke unit mana pun.
     */
    public function revisionUnitId(): ?int
    {
        return $this->unitIds()[0] ?? null;
    }

    /**
     * @return array<string, list<string>>
     */
    protected function revisionPivotRelations(): array
    {
        return ['units' => ['sort_order']];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

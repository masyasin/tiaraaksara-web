<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasMultiUnitScope;
use App\Domain\Access\Contracts\MultiUnitContent;
use App\Domain\Access\Support\ScopedUnitPivot;
use App\Domain\Content\Concerns\BumpsPageCacheOnPublish;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Models\Unit;
use Database\Factories\StaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\MediaLibrary\HasMedia;

/**
 * Guru dan staf (04 §5.2 `staff`). Multi-unit lewat `staff_units`; tanpa unit
 * = staf yayasan. `is_leader` menandai kepala jenjang (atau ketua yayasan).
 *
 * Sengaja tanpa NUPTK serta tempat dan tanggal lahir (data pribadi).
 *
 * @property string $name
 * @property string $position
 * @property bool $is_leader
 */
#[Fillable([
    'name',
    'position',
    'is_leader',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Staff extends Model implements HasMedia, MultiUnitContent, RevisionableModel
{
    use BumpsPageCacheOnPublish;

    /** @use HasFactory<StaffFactory> */
    use HasFactory;

    use HasMultiUnitScope;
    use Revisionable;
    use UsesPhotoCollections;

    protected $table = 'staff';

    public static function revisionAlias(): string
    {
        return 'staff';
    }

    protected static function newFactory(): StaffFactory
    {
        return StaffFactory::new();
    }

    /**
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::STAFF_PHOTO];
    }

    /**
     * @return list<int>
     */
    protected function photoWidths(): array
    {
        return [240, 480, 960];
    }

    /**
     * @return list<string>
     */
    protected function revisionMediaRelations(): array
    {
        return [MediaCollection::STAFF_PHOTO];
    }

    /**
     * @return BelongsToMany<Unit, $this, ScopedUnitPivot>
     */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'staff_units')->using(ScopedUnitPivot::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value);
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeLeaders(Builder $query): void
    {
        $query->where('is_leader', true);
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
            'status' => PublishStatus::class,
            'is_leader' => 'boolean',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

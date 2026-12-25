<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasUnitScope;
use App\Domain\Content\Concerns\BumpsPageCacheOnPublish;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Models\Unit;
use Database\Factories\AchievementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;

/**
 * Prestasi (04 §5.2 `achievements`). `unit_id` NULL = milik yayasan.
 * `level` teks bebas (mis. "Tingkat kota").
 *
 * @property int|null $unit_id
 * @property string $title
 * @property string|null $description
 * @property string|null $level
 * @property int|null $year
 */
#[Fillable([
    'unit_id',
    'title',
    'description',
    'level',
    'year',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Achievement extends Model implements HasMedia, RevisionableModel
{
    use BumpsPageCacheOnPublish;

    /** @use HasFactory<AchievementFactory> */
    use HasFactory;

    use HasUnitScope;
    use Revisionable;
    use UsesPhotoCollections;

    public static function revisionAlias(): string
    {
        return 'achievement';
    }

    protected static function newFactory(): AchievementFactory
    {
        return AchievementFactory::new();
    }

    /**
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::ACHIEVEMENT_PHOTO];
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
        return [MediaCollection::ACHIEVEMENT_PHOTO];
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
            'unit_id' => 'integer',
            'year' => 'integer',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

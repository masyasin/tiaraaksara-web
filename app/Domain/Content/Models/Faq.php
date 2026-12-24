<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasUnitScope;
use App\Domain\Content\Concerns\BumpsPageCacheOnPublish;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\PublishStatus;
use App\Models\Unit;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Pertanyaan umum per unit atau yayasan (04 §5.2 `faqs`).
 * `unit_id` NULL = FAQ umum portal.
 */
#[Fillable([
    'unit_id',
    'question',
    'answer',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Faq extends Model implements RevisionableModel
{
    use BumpsPageCacheOnPublish;

    /** @use HasFactory<FaqFactory> */
    use HasFactory;

    use HasUnitScope;
    use Revisionable;

    public static function revisionAlias(): string
    {
        return 'faq';
    }

    /**
     * FAQ tidak punya foto (05 §3.3).
     *
     * @return list<string>
     */
    protected function revisionMediaRelations(): array
    {
        return [];
    }

    /**
     * @param  list<string>  $relations
     * @return array<string, EloquentCollection<int, Media>>
     */
    public function revisionMediaRecords(array $relations): array
    {
        return array_fill_keys($relations, new EloquentCollection);
    }

    /**
     * @param  array<string, mixed>  $media
     */
    public function syncRevisionMedia(array $media): void
    {
        // FAQ tanpa media.
    }

    /**
     * Factory berada di `Database\Factories`, bukan mengikuti namespace model
     * domain, sehingga harus disebut eksplisit.
     */
    protected static function newFactory(): FaqFactory
    {
        return FaqFactory::new();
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
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

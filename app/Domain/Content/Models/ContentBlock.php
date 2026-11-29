<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasUnitScope;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\PublishStatus;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Blok halaman portal yayasan (04 §5.2 `content_blocks`).
 * `unit_id` NULL = blok portal.
 */
#[Fillable([
    'unit_id',
    'block_type',
    'title',
    'body',
    'value_num',
    'value_suffix',
    'label_small',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class ContentBlock extends Model implements RevisionableModel
{
    use HasUnitScope;
    use Revisionable;

    /**
     * Nilai `block_type` 04 §5.2.
     *
     * @var list<string>
     */
    public const TYPES = ['hero', 'ribbon', 'stat', 'milestone', 'activity', 'reason'];

    public static function revisionAlias(): string
    {
        return 'content_block';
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
            'value_num' => 'integer',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

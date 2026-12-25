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
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;

/**
 * Agenda (04 §5.2 `events`). `unit_id` NULL = milik yayasan. `starts_on` dan
 * `ends_on` adalah tanggal kalender WIB; `ends_on` NULL = acara satu hari.
 *
 * @property int|null $unit_id
 * @property string $title
 * @property string|null $description
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable|null $ends_on
 * @property string|null $location
 */
#[Fillable([
    'unit_id',
    'title',
    'description',
    'starts_on',
    'ends_on',
    'location',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Event extends Model implements HasMedia, RevisionableModel
{
    use BumpsPageCacheOnPublish;

    /** @use HasFactory<EventFactory> */
    use HasFactory;

    use HasUnitScope;
    use Revisionable;
    use UsesPhotoCollections;

    public static function revisionAlias(): string
    {
        return 'event';
    }

    protected static function newFactory(): EventFactory
    {
        return EventFactory::new();
    }

    /**
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::EVENT_PHOTO];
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
        return [MediaCollection::EVENT_PHOTO];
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
     * Belum selesai menurut tanggal WIB, yang terdekat lebih dulu.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $today = self::todayWib();

        $query->where(static function (Builder $inner) use ($today): void {
            $inner->whereDate('starts_on', '>=', $today)
                ->orWhereDate('ends_on', '>=', $today);
        })->orderBy('starts_on')->orderBy('id');
    }

    /**
     * Sudah selesai menurut tanggal WIB, yang terbaru lebih dulu.
     *
     * @param  Builder<$this>  $query
     */
    public function scopePast(Builder $query): void
    {
        $today = self::todayWib();

        $query->whereDate('starts_on', '<', $today)
            ->where(static function (Builder $inner) use ($today): void {
                $inner->whereNull('ends_on')->orWhereDate('ends_on', '<', $today);
            })
            ->orderByDesc('starts_on')
            ->orderByDesc('id');
    }

    private static function todayWib(): string
    {
        return CarbonImmutable::now('Asia/Jakarta')->toDateString();
    }

    protected static function booted(): void
    {
        self::saving(function (Event $event): void {
            $start = $event->starts_on;
            $end = $event->ends_on;

            if ($end !== null && $end->toDateString() < $start->toDateString()) {
                throw ValidationException::withMessages([
                    'data.ends_on' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
                ]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'unit_id' => 'integer',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

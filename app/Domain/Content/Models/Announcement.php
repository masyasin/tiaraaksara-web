<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasUnitScope;
use App\Domain\Content\Concerns\BumpsPageCacheOnPublish;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\AnnouncementType;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;

/**
 * Pengumuman situs publik (04 §5.2 `announcements`). `unit_id` NULL = semua
 * situs. `starts_on` dan `ends_on` adalah tanggal kalender WIB; kosong berarti
 * tanpa batas. `is_active` menyembunyikan tanpa mengubah status terbit.
 *
 * @property int|null $unit_id
 * @property AnnouncementType $type
 * @property string $title
 * @property string|null $body
 * @property string|null $link_label
 * @property string|null $link_url
 * @property CarbonImmutable|null $starts_on
 * @property CarbonImmutable|null $ends_on
 * @property bool $is_active
 * @property PublishStatus $status
 */
#[Fillable([
    'unit_id',
    'type',
    'title',
    'body',
    'link_label',
    'link_url',
    'starts_on',
    'ends_on',
    'is_active',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Announcement extends Model implements HasMedia, RevisionableModel
{
    use BumpsPageCacheOnPublish;

    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    use HasUnitScope;
    use Revisionable;
    use SoftDeletes;
    use UsesPhotoCollections;

    public static function revisionAlias(): string
    {
        return 'announcement';
    }

    protected static function newFactory(): AnnouncementFactory
    {
        return AnnouncementFactory::new();
    }

    /**
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::POPUP_IMAGE];
    }

    /**
     * @return list<int>
     */
    protected function photoWidths(): array
    {
        return [480, 960];
    }

    /**
     * @return list<string>
     */
    protected function revisionMediaRelations(): array
    {
        return [MediaCollection::POPUP_IMAGE];
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    protected static function booted(): void
    {
        self::saving(function (Announcement $announcement): void {
            $start = $announcement->starts_on;
            $end = $announcement->ends_on;

            if ($start !== null && $end !== null && $end->toDateString() < $start->toDateString()) {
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
            'type' => AnnouncementType::class,
            'status' => PublishStatus::class,
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'is_active' => 'boolean',
            'unit_id' => 'integer',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }
}

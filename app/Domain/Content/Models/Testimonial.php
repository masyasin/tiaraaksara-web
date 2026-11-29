<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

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
 * Testimoni (04 §5.2 `testimonials`). Multi-unit lewat `testimonial_units`.
 *
 * BR-004: testimoni hanya terbit bila `consent_on_file = 1`. Ditegakkan dua
 * lapis — CHECK constraint `ck_testimonials_publish` di DB dan validasi di
 * domain — agar tidak bisa dilewati lewat jalur mana pun.
 */
#[Fillable([
    'person_name',
    'person_role',
    'summary',
    'consent_on_file',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Testimonial extends Model implements HasMedia, RevisionableModel
{
    use Revisionable;
    use UsesPhotoCollections;

    /**
     * 05 §3.3: foto testimoni cukup 240 & 480 px.
     *
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::TESTIMONIAL_PHOTO];
    }

    /**
     * @return list<int>
     */
    protected function photoWidths(): array
    {
        return [240, 480];
    }

    /**
     * @return list<string>
     */
    protected function revisionMediaRelations(): array
    {
        return [MediaCollection::TESTIMONIAL_PHOTO];
    }

    public static function revisionAlias(): string
    {
        return 'testimonial';
    }

    /**
     * @return BelongsToMany<Unit, $this>
     */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'testimonial_units');
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value);
    }

    /**
     * BR-004: tanpa izin tertulis, tidak boleh terbit.
     */
    public function canBePublished(): bool
    {
        return (bool) $this->consent_on_file;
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
            'status' => PublishStatus::class,
            'consent_on_file' => 'boolean',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

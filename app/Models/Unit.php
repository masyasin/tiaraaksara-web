<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Content\Concerns\BumpsPageCacheOnSave;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\UnitProgram;
use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

#[Fillable([
    'slug',
    'short_name',
    'name',
    'full_name',
    'arabic_name',
    'level',
    'age_label',
    'tagline',
    'intro',
    'program_title',
    'day_title',
    'theme',
    'facts',
    'pillars',
    'schedule',
    'whatsapp_e164',
    'spmb_status',
    'spmb_period_label',
    'spmb_url',
    'seo_title',
    'seo_description',
    'is_active',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
class Unit extends Model implements HasMedia, RevisionableModel
{
    use BumpsPageCacheOnSave;

    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    use Revisionable;
    use UsesPhotoCollections;

    public static function revisionAlias(): string
    {
        return 'unit';
    }

    /**
     * Revisi unit memakai id unit itu sendiri sebagai scope.
     */
    public function revisionUnitId(): ?int
    {
        return (int) $this->getKey();
    }

    /**
     * @return list<string>
     */
    protected function revisionMediaRelations(): array
    {
        return [MediaCollection::UNIT_MODEL, MediaCollection::UNIT_HERO2, MediaCollection::UNIT_HERO3];
    }

    /**
     * Foto unit: cutout model + dua foto hero (05 §3.3).
     *
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::UNIT_MODEL, MediaCollection::UNIT_HERO2, MediaCollection::UNIT_HERO3];
    }

    /**
     * @return list<int>
     */
    protected function photoWidths(): array
    {
        return [480, 960, 1600];
    }

    /**
     * @return HasMany<UnitProgram, $this>
     */
    public function programs(): HasMany
    {
        return $this->hasMany(UnitProgram::class)->orderBy('sort_order');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_units')
            ->withPivot('created_by');
    }

    /**
     * @return BelongsToMany<Facility, $this>
     */
    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'unit_facilities')
            ->published()
            ->withPivot('sort_order')
            ->orderBy('facilities.sort_order');
    }

    /**
     * @return HasMany<Faq, $this>
     */
    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class)->published()->orderBy('sort_order');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'theme' => 'array',
            'facts' => 'array',
            'pillars' => 'array',
            'schedule' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
        ];
    }
}

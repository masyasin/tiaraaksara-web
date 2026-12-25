<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Content\Concerns\BumpsPageCacheOnSave;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Domain\Content\Models\Achievement;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Event;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Models\UnitProgram;
use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property string|null $head_greeting
 * @property string|null $vision
 * @property list<string>|null $missions
 * @property list<string>|null $graduate_profile
 * @property list<string>|null $subjects
 * @property list<array{name: string, type: string}>|null $extracurriculars
 */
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
    'head_greeting',
    'vision',
    'missions',
    'graduate_profile',
    'subjects',
    'extracurriculars',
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
     * Guru dan staf terbit jenjang ini; `is_leader` = kepala jenjang.
     *
     * @return BelongsToMany<Staff, $this>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'staff_units')
            ->published()
            ->orderBy('staff.sort_order')
            ->orderBy('staff.id');
    }

    /**
     * @return HasMany<Album, $this>
     */
    public function albums(): HasMany
    {
        return $this->hasMany(Album::class)->published()->orderByDesc('event_date')->orderByDesc('id');
    }

    /**
     * @return HasMany<Achievement, $this>
     */
    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class)->published()->orderByDesc('year')->orderBy('sort_order')->orderByDesc('id');
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class)->published()->orderBy('starts_on');
    }

    /**
     * @return HasMany<Download, $this>
     */
    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class)->published()->orderBy('sort_order')->orderBy('id');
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
            'missions' => 'array',
            'graduate_profile' => 'array',
            'subjects' => 'array',
            'extracurriculars' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
        ];
    }
}

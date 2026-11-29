<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
class Unit extends Model implements HasMedia
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    use UsesPhotoCollections;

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
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_units')
            ->withPivot('created_by');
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

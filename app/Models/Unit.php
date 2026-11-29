<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory;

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

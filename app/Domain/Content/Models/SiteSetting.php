<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengaturan situs global per unit (04 §5.2 `site_settings`).
 *
 * `scope_unit_id` adalah generated column STORED (`IFNULL(unit_id, 0)`) yang
 * dilindungi unique key `uq_settings_scope_key`, sehingga kunci yang sama
 * tidak dapat ganda pada scope sama. Kolom itu tidak boleh diisi manual.
 */
#[Fillable([
    'unit_id',
    'setting_key',
    'value',
    'updated_by',
])]
final class SiteSetting extends Model
{
    /**
     * Tabel hanya punya `updated_at` (04 §5.2).
     */
    public const CREATED_AT = null;

    /**
     * Kunci pengaturan yang dikenal (08 §6; daftar lengkap diisi T-020).
     */
    public const FOUR_EYES = 'content.four_eyes';

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * Nilai boolean dengan default aman `false` (BR-003).
     */
    public static function fourEyesEnabled(): bool
    {
        $value = self::query()
            ->where('setting_key', self::FOUR_EYES)
            ->whereNull('unit_id')
            ->value('value');

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = $decoded ?? $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
            'unit_id' => 'integer',
            'updated_at' => 'datetime',
        ];
    }
}

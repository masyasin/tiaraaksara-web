<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Agregat klik tombol Daftar (04 §5.3). Hanya baca di admin — baris
 * dituliskan oleh endpoint `/daftar` (T-027) lewat upsert, bukan lewat
 * model ini.
 *
 * @property string $day
 * @property string $unit_slug
 * @property string $source
 * @property string $utm_source
 * @property int $clicks
 */
#[Fillable([
    'day',
    'unit_slug',
    'source',
    'utm_source',
    'clicks',
])]
final class SpmbClick extends Model
{
    public $timestamps = false;

    protected $table = 'spmb_clicks';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day' => 'date',
            'clicks' => 'integer',
        ];
    }
}

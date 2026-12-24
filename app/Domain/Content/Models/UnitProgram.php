<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasUnitScope;
use App\Domain\Content\Concerns\BumpsPageCacheOnSave;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;

/**
 * Program unggulan per unit (04 §5.2 `unit_programs`).
 *
 * Tabel ini tidak punya `lock_version` maupun `status` (selalu tampil bila
 * unit aktif, BR-007). Konsekuensi: optimistic lock tidak berlaku, dan
 * revisi tetap dibuat agar riwayat tetap utuh (ADR-005).
 */
#[Fillable([
    'unit_id',
    'title',
    'description',
    'tag',
    'sort_order',
])]
final class UnitProgram extends Model implements HasMedia, RevisionableModel
{
    use BumpsPageCacheOnSave;
    use HasUnitScope;
    use Revisionable;
    use UsesPhotoCollections;

    /**
     * 05 §3.3: foto program cukup 480 & 960 px.
     *
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::PROGRAM_PHOTO];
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
        return [MediaCollection::PROGRAM_PHOTO];
    }

    /**
     * Tag SMKIT 04 §5.2: DKV|MP|AK|TKJ.
     *
     * @var list<string>
     */
    public const TAGS = ['DKV', 'MP', 'AK', 'TKJ'];

    public static function revisionAlias(): string
    {
        return 'unit_program';
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_id' => 'integer',
            'sort_order' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

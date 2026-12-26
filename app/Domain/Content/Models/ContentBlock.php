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
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;

/**
 * Blok halaman portal yayasan (04 §5.2 `content_blocks`).
 * `unit_id` NULL = blok portal. Blok `section` boleh ber-`unit_id` (teks
 * khusus satu jenjang), tetapi tetap konten yayasan: hanya `all_units`.
 */
#[Fillable([
    'unit_id',
    'block_type',
    'title',
    'body',
    'value_num',
    'value_suffix',
    'label_small',
    'link_url',
    'link_label',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class ContentBlock extends Model implements HasMedia, RevisionableModel
{
    use BumpsPageCacheOnPublish;
    use HasUnitScope;
    use Revisionable;
    use UsesPhotoCollections;

    /**
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::BLOCK_IMAGE, MediaCollection::BLOCK_IMAGE_MOBILE];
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
        return [MediaCollection::BLOCK_IMAGE, MediaCollection::BLOCK_IMAGE_MOBILE];
    }

    public const TYPE_SECTION = 'section';

    /**
     * Nilai `block_type` 04 §5.2.
     *
     * @var list<string>
     */
    public const TYPES = [
        'hero', 'ribbon', 'stat', 'milestone', 'activity', 'reason',
        self::TYPE_SECTION, 'partner', 'curriculum', 'video',
    ];

    public static function revisionAlias(): string
    {
        return 'content_block';
    }

    /**
     * Revisi blok hanya ditinjau pemegang `all_units`, termasuk teks seksi
     * satu jenjang.
     */
    public function revisionUnitId(): ?int
    {
        return null;
    }

    /**
     * `link_url` menjadi `href` di situs: hanya path internal atau `https`,
     * agar skema `javascript:` dan `data:` tidak pernah tersimpan.
     */
    public static function isAllowedLink(string $url): bool
    {
        if (preg_match('/[\x00-\x20\\\\]/', $url) === 1) {
            return false;
        }

        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }

        $parts = parse_url($url);

        return $parts !== false
            && ($parts['scheme'] ?? '') === 'https'
            && ($parts['host'] ?? '') !== ''
            && ! isset($parts['user'])
            && ! isset($parts['pass']);
    }

    protected static function booted(): void
    {
        self::saving(function (ContentBlock $block): void {
            $url = (string) $block->getAttribute('link_url');

            if ($url !== '' && ! self::isAllowedLink($url)) {
                throw ValidationException::withMessages([
                    'data.link_url' => 'Tautan harus diawali "/" atau "https://".',
                ]);
            }
        });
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'unit_id' => 'integer',
            'value_num' => 'integer',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

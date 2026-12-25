<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasFoundationScope;
use App\Domain\Content\Concerns\BumpsPageCacheOnPublish;
use App\Domain\Content\Concerns\HasSlug;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\UsesPhotoCollections;
use App\Domain\Content\Services\HtmlSanitizer;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;

/**
 * Halaman teks milik yayasan (04 §5.2 `pages`).
 *
 * `is_system` menandai halaman yang alamatnya dipakai rute situs (`profil`,
 * `kurikulum`, `ambulans`): tidak bisa dihapus atau diganti slug. Sengaja tidak
 * `fillable`, agar hanya seeder yang menetapkannya.
 *
 * @property string $slug
 * @property string $title
 * @property string|null $lead
 * @property string $body_html
 * @property bool $is_system
 * @property string|null $seo_title
 * @property string|null $seo_description
 */
#[Fillable([
    'slug',
    'title',
    'lead',
    'body_html',
    'seo_title',
    'seo_description',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Page extends Model implements HasMedia, RevisionableModel
{
    use BumpsPageCacheOnPublish;

    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use HasFoundationScope;
    use HasSlug;
    use Revisionable;
    use UsesPhotoCollections;

    public static function revisionAlias(): string
    {
        return 'page';
    }

    protected static function newFactory(): PageFactory
    {
        return PageFactory::new();
    }

    protected function slugSource(): string
    {
        return 'title';
    }

    protected function slugMaxLength(): int
    {
        return 80;
    }

    protected function slugPathPrefix(): string
    {
        return '/halaman/';
    }

    /**
     * @return list<string>
     */
    protected function photoCollections(): array
    {
        return [MediaCollection::PAGE_COVER, MediaCollection::PAGE_INLINE];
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
        return [MediaCollection::PAGE_COVER, MediaCollection::PAGE_INLINE];
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published->value);
    }

    protected static function booted(): void
    {
        self::saving(function (Page $page): void {
            $page->setAttribute(
                'body_html',
                app(HtmlSanitizer::class)->clean((string) $page->getAttribute('body_html')),
            );

            if ($page->exists && (bool) $page->getOriginal('is_system') && $page->isDirty('slug')) {
                throw ValidationException::withMessages([
                    'data.slug' => 'Alamat halaman bawaan tidak bisa diubah.',
                ]);
            }
        });

        self::deleting(function (Page $page): void {
            if ((bool) $page->getAttribute('is_system')) {
                throw ValidationException::withMessages([
                    'data.slug' => 'Halaman bawaan tidak bisa dihapus. Jadikan draf untuk menyembunyikannya.',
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
            'status' => PublishStatus::class,
            'is_system' => 'boolean',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

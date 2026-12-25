<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Access\Concerns\HasUnitScope;
use App\Domain\Content\Concerns\BumpsPageCacheOnPublish;
use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\PublishStatus;
use App\Models\Unit;
use Database\Factories\DownloadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Unduhan (brosur) berupa tautan luar (04 §5.2 `downloads`). `unit_id` NULL =
 * milik yayasan. Unggah PDF tidak dibuka, jadi kontrol unggahan (SEC-010)
 * tidak berubah.
 *
 * @property int|null $unit_id
 * @property string $title
 * @property string|null $period_label
 * @property string $url
 */
#[Fillable([
    'unit_id',
    'title',
    'period_label',
    'url',
    'status',
    'sort_order',
    'lock_version',
    'created_by',
    'updated_by',
])]
final class Download extends Model implements RevisionableModel
{
    use BumpsPageCacheOnPublish;

    /** @use HasFactory<DownloadFactory> */
    use HasFactory;

    use HasUnitScope;
    use Revisionable;

    /**
     * Selain `*.TIARA_DOMAIN`.
     */
    private const EXTERNAL_HOSTS = ['drive.google.com', 'docs.google.com'];

    public static function revisionAlias(): string
    {
        return 'download';
    }

    protected static function newFactory(): DownloadFactory
    {
        return DownloadFactory::new();
    }

    /**
     * Hanya `https` ke Google Drive/Docs atau domain sendiri beserta
     * subdomainnya. Dipakai model dan validasi form.
     */
    public static function isAllowedUrl(string $url): bool
    {
        // Peramban membaca `\` sebagai `/`, sehingga host hasil `parse_url`
        // bisa berbeda dari host yang benar-benar dibuka.
        if (preg_match('/[\x00-\x20\\\\]/', $url) === 1) {
            return false;
        }

        $parts = parse_url($url);

        if ($parts === false || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        $domain = strtolower((string) config('tiara.domain'));

        return in_array($host, self::EXTERNAL_HOSTS, true)
            || $host === $domain
            || str_ends_with($host, '.'.$domain);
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

    protected static function booted(): void
    {
        self::saving(function (Download $download): void {
            if (! self::isAllowedUrl((string) $download->getAttribute('url'))) {
                throw ValidationException::withMessages([
                    'data.url' => 'Tautan harus https ke Google Drive, Google Docs, atau '.(string) config('tiara.domain').'.',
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
            'unit_id' => 'integer',
            'sort_order' => 'integer',
            'lock_version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}

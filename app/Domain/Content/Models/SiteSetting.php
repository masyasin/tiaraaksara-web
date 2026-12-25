<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Content\Concerns\BumpsPageCacheOnSave;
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
    use BumpsPageCacheOnSave;

    /**
     * Tabel hanya punya `updated_at` (04 §5.2).
     */
    public const CREATED_AT = null;

    /**
     * Kunci pengaturan dikenal (08 §6).
     */
    public const FOUR_EYES = 'content.four_eyes';

    public const CONTACT_YAYASAN = 'contact.yayasan';

    public const CONTACT_PHONE = 'contact.phone';

    public const CONTACT_WHATSAPP = 'contact.whatsapp';

    public const CONTACT_EMAIL = 'contact.email';

    public const CONTACT_ADDRESS = 'contact.address';

    public const CONTACT_MAPS_URL = 'contact.maps_url';

    public const CONTACT_HOURS = 'contact.hours';

    public const CONTACT_BROCHURE = 'contact.brochure';

    public const CONTACT_SOCIALS = 'contact.socials';

    /**
     * Tautan aplikasi Tiara Aksara Mobile untuk Android (Google Play).
     */
    public const CONTACT_APP_URL = 'contact.app_url';

    /**
     * Tautan aplikasi yang sama untuk iOS (App Store).
     */
    public const CONTACT_APP_IOS_URL = 'contact.app_ios_url';

    public const SEO_DEFAULT_TITLE = 'seo.default_title';

    public const SEO_DEFAULT_DESCRIPTION = 'seo.default_description';

    public const AMBULANCE_ENABLED = 'ambulance.enabled';

    public const AMBULANCE_PHONE = 'ambulance.phone';

    public const AMBULANCE_TEXT = 'ambulance.text';

    public const SPMB_BASE_URL = 'spmb.base_url';

    public const SPMB_ALLOWED_HOSTS = 'spmb.allowed_hosts';

    public const SPMB_CLOSED_BEHAVIOR = 'spmb.closed_behavior';

    public const SPMB_STEPS = 'spmb.steps';

    /**
     * Isian awal form bila `spmb.steps` belum pernah diatur; sama dengan
     * alur yang tampil di situs (`resources/js/site/data/spmb.ts`).
     *
     * @var list<string>
     */
    public const DEFAULT_SPMB_STEPS = [
        'Isi formulir pendaftaran',
        'Tim SPMB menghubungi Anda',
        'Kunjungi sekolah',
        'Selesaikan administrasi',
    ];

    public const PRIVACY_BODY = 'privacy.body';

    public const PRIVACY_UPDATED_AT = 'privacy.updated_at';

    public const ANALYTICS_PROVIDER = 'analytics.provider';

    public const ANALYTICS_SITE_ID = 'analytics.site_id';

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
     * Baca satu kunci pengaturan (08 §6); `$default` bila belum pernah
     * diatur (mis. nilai awal dari `config('tiara.*')` sebelum admin
     * menyimpan lewat halaman Pengaturan/SPMB).
     */
    public static function get(string $key, mixed $default = null, ?int $unitId = null): mixed
    {
        $setting = self::query()
            ->where('setting_key', $key)
            ->where('unit_id', $unitId)
            ->first();

        return $setting?->getAttribute('value') ?? $default;
    }

    /**
     * Simpan satu kunci pengaturan, menimpa baris yang sudah ada pada
     * scope (global/unit) yang sama (`uq_settings_scope_key`).
     */
    public static function set(string $key, mixed $value, ?int $unitId = null, ?int $updatedBy = null): self
    {
        $setting = self::query()
            ->where('setting_key', $key)
            ->where('unit_id', $unitId)
            ->first() ?? new self([
                'unit_id' => $unitId,
                'setting_key' => $key,
            ]);

        $setting->setAttribute('value', $value);
        $setting->setAttribute('updated_by', $updatedBy);
        $setting->save();

        return $setting;
    }

    /**
     * Simpan beberapa kunci global sekaligus dan kembalikan hanya yang
     * nilainya berubah, untuk audit before/after (09 §6).
     *
     * @param  array<string, mixed>  $values
     * @return array{before: array<string, mixed>, after: array<string, mixed>}
     */
    public static function setMany(array $values, ?int $updatedBy = null): array
    {
        $changes = ['before' => [], 'after' => []];

        foreach ($values as $key => $value) {
            $previous = self::get($key);

            if ($previous !== $value) {
                $changes['before'][$key] = $previous;
                $changes['after'][$key] = $value;
            }

            self::set($key, $value, null, $updatedBy);
        }

        return $changes;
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

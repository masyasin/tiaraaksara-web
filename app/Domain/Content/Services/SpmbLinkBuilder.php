<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Audit\Services\Audit;
use App\Domain\Content\Models\SiteSetting;
use App\Models\Unit;

/**
 * Membentuk tujuan tautan "Daftar" (BR-001). Tidak mencatat klik — itu milik
 * `SpmbRedirectController` (T-027); kelas ini hanya membangun dan
 * memvalidasi URL.
 *
 * `spmb.base_url`/`spmb.allowed_hosts` dibaca dari `site_settings` (admin
 * mengubahnya lewat halaman SPMB, 08 §6), dengan `config('tiara.spmb.*')`
 * sebagai nilai awal sebelum pernah diatur.
 */
final class SpmbLinkBuilder
{
    public function __construct(private readonly Audit $audit) {}

    /**
     * @param  array<string, string>  $utm  Parameter UTM yang sudah lolos
     *                                      validasi pemanggil (05 §2.2);
     *                                      kosong → dipasang bawaan.
     */
    public function build(?Unit $unit, string $src = 'other', array $utm = []): ?string
    {
        $base = $this->resolveBase($unit);
        $query = [
            ...$this->resolveUnitQuery($unit),
            ...($utm !== [] ? $utm : ['utm_source' => 'website', 'utm_medium' => $src]),
        ];

        $separator = str_contains($base, '?') ? '&' : '?';
        $url = $base.$separator.http_build_query($query);

        if (! $this->isAllowedUrl($url)) {
            $this->audit->record(
                'security.spmb_url_rejected',
                actorId: null,
                entityType: $unit !== null ? 'unit' : null,
                entityId: $unit?->getKey(),
                unitId: $unit?->getKey(),
                after: ['url' => $url],
            );

            return null;
        }

        return $url;
    }

    /**
     * SEC-012: skema `https` wajib, host wajib ada di
     * `spmb.allowed_hosts` (site_settings, default `config('tiara.spmb.allowed_hosts')`).
     *
     * `parse_url` dan peramban tidak sepakat soal `\`: pada
     * `https://jahat\@spmb…` PHP membaca host `spmb…`, peramban membuka
     * `jahat`. Karena itu `\`, spasi, karakter kendali, dan info pengguna
     * ditolak, agar host yang diperiksa sama dengan host yang dibuka.
     */
    public function isAllowedUrl(string $url): bool
    {
        if (preg_match('/[\x00-\x20\x7F\\\\]/', $url) !== 0) {
            return false;
        }

        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https') {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $host = $parts['host'] ?? null;

        if (! is_string($host) || $host === '') {
            return false;
        }

        return in_array($host, $this->allowedHosts(), true);
    }

    /**
     * @return list<string>
     */
    private function allowedHosts(): array
    {
        $hosts = SiteSetting::get(SiteSetting::SPMB_ALLOWED_HOSTS, config('tiara.spmb.allowed_hosts'));

        return is_array($hosts) ? array_values(array_map('strval', $hosts)) : [];
    }

    private function resolveBase(?Unit $unit): string
    {
        $spmbUrl = $unit?->getAttribute('spmb_url');

        if ($spmbUrl !== null && $spmbUrl !== '') {
            return (string) $spmbUrl;
        }

        return (string) SiteSetting::get(SiteSetting::SPMB_BASE_URL, config('tiara.spmb.base_url'));
    }

    /**
     * Parameter unit (BR-001 langkah 2) — hanya saat `units.spmb_url`
     * kosong, karena URL khusus unit sudah menunjuk ke tujuan itu sendiri
     * tanpa perlu parameter unit lagi.
     *
     * @return array<string, string>
     */
    private function resolveUnitQuery(?Unit $unit): array
    {
        if ($unit === null) {
            return [];
        }

        $spmbUrl = $unit->getAttribute('spmb_url');

        if ($spmbUrl !== null && $spmbUrl !== '') {
            return [];
        }

        return [(string) config('tiara.spmb.unit_param') => (string) $unit->getAttribute('slug')];
    }
}

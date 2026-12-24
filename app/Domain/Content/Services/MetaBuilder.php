<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Models\SiteSetting as Setting;
use App\Models\Unit;

/**
 * Meta SEO dirender server (FR-005, T-026): title, deskripsi, canonical,
 * Open Graph, Twitter Card, JSON-LD (`EducationalOrganization`/`School`,
 * `BreadcrumbList`). Dipakai `PortalController`/`UnitController` untuk
 * mengisi `$meta` di `site.blade.php` — bukan dari React, karena `curl`
 * tanpa JS harus sudah melihatnya (ADR-002, kriteria terima T-026).
 */
final class MetaBuilder
{
    private const DEFAULT_DESCRIPTION = 'Portal resmi 6 unit pendidikan Islam di bawah Yayasan Sekolah Islam Tiara Aksara: TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren.';

    /**
     * Gambar OG/Twitter statis (logo yayasan). Pengaturan gambar OG lewat
     * media library (08 §6 "gambar OG: media pada pengaturan") belum ada
     * kolom/koleksi medianya — di luar cakupan T-026, dicatat di
     * Implementasi_Plan sebagai batasan sementara.
     */
    private const OG_IMAGE_PATH = 'images/brand/logo.webp';

    /**
     * @return array<string, mixed>
     */
    public function forPortal(): array
    {
        $yayasan = $this->yayasanName();
        $title = (string) Setting::get(Setting::SEO_DEFAULT_TITLE, $yayasan);
        $description = (string) Setting::get(Setting::SEO_DEFAULT_DESCRIPTION, self::DEFAULT_DESCRIPTION);
        $canonical = route('site.home');

        $organization = [
            '@context' => 'https://schema.org',
            '@type' => 'EducationalOrganization',
            'name' => $yayasan,
            'url' => $canonical,
            'description' => $description,
            'logo' => asset(self::OG_IMAGE_PATH),
        ];

        $sameAs = $this->sameAs();

        if ($sameAs !== []) {
            $organization['sameAs'] = $sameAs;
        }

        return $this->assemble($title, $description, $canonical, $yayasan, [$organization]);
    }

    /**
     * @return array<string, mixed>
     */
    public function forSpmb(): array
    {
        $yayasan = $this->yayasanName();
        $title = sprintf('Informasi SPMB — %s', $yayasan);
        $description = 'Status penerimaan murid baru TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren Tiara Aksara, alur pendaftaran, dan kontak panitia.';
        $canonical = route('site.spmb');

        $breadcrumb = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('site.home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Informasi SPMB', 'item' => $canonical],
            ],
        ];

        return $this->assemble($title, $description, $canonical, $yayasan, [$breadcrumb]);
    }

    /**
     * @return array<string, mixed>
     */
    public function forUnit(Unit $unit): array
    {
        $yayasan = $this->yayasanName();
        $title = $this->nonEmpty($unit->seo_title) ?? sprintf('%s — %s', (string) $unit->name, $yayasan);
        $description = $this->nonEmpty($unit->seo_description)
            ?? $this->nonEmpty($unit->tagline)
            ?? (string) Setting::get(Setting::SEO_DEFAULT_DESCRIPTION, self::DEFAULT_DESCRIPTION);
        $canonical = route('unit.home', ['unit' => $unit->slug]);
        $portalUrl = route('site.home');

        $school = [
            '@context' => 'https://schema.org',
            '@type' => 'School',
            'name' => (string) $unit->name,
            'url' => $canonical,
            'description' => $description,
            'parentOrganization' => [
                '@type' => 'EducationalOrganization',
                'name' => $yayasan,
                'url' => $portalUrl,
            ],
        ];

        $breadcrumb = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $portalUrl],
                ['@type' => 'ListItem', 'position' => 2, 'name' => (string) $unit->short_name, 'item' => $canonical],
            ],
        ];

        return $this->assemble($title, $description, $canonical, $yayasan, [$school, $breadcrumb]);
    }

    /**
     * @param  list<array<string, mixed>>  $jsonLd
     * @return array<string, mixed>
     */
    private function assemble(string $title, string $description, string $canonical, string $siteName, array $jsonLd): array
    {
        $image = asset(self::OG_IMAGE_PATH);

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'og' => [
                'title' => $title,
                'description' => $description,
                'type' => 'website',
                'url' => $canonical,
                'site_name' => $siteName,
                'locale' => 'id_ID',
                'image' => $image,
            ],
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => $title,
                'description' => $description,
                'image' => $image,
            ],
            'jsonLd' => $jsonLd,
        ];
    }

    private function yayasanName(): string
    {
        return (string) Setting::get(Setting::CONTACT_YAYASAN, (string) config('app.name', 'Tiara Aksara'));
    }

    /**
     * @return list<string>
     */
    private function sameAs(): array
    {
        $socials = (array) Setting::get(Setting::CONTACT_SOCIALS, []);

        return collect($socials)
            ->map(static fn (mixed $href): string => (string) $href)
            ->filter(static fn (string $href): bool => $href !== '')
            ->values()
            ->all();
    }

    private function nonEmpty(?string $value): ?string
    {
        return $value !== null && trim($value) !== '' ? $value : null;
    }
}

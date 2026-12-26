<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\ResponsiveImageData;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\SiteSetting as Setting;
use App\Domain\Content\SiteContext;
use App\Models\Unit;
use Carbon\CarbonImmutable;

/**
 * Meta SEO dirender server (FR-005, T-026): title, deskripsi, canonical,
 * Open Graph, Twitter Card, JSON-LD (`EducationalOrganization`/`School`,
 * `BreadcrumbList`, `NewsArticle`). Dipakai controller situs untuk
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
        $canonical = route('unit.home', ['unit' => SiteContext::pathFor((string) $unit->slug)]);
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
     * Daftar berita. Tiap halaman (dan saringan) punya canonical sendiri.
     *
     * @param  Unit|null  $unit  unit host atau unit saringan
     * @return array<string, mixed>
     */
    public function forNewsIndex(?Unit $unit, int $page, string $canonical, string $homeUrl): array
    {
        $yayasan = $this->yayasanName();
        $heading = $unit === null ? 'Berita' : 'Berita '.$unit->name;
        $title = implode(' — ', array_filter([$heading, $page > 1 ? 'Halaman '.$page : null, $yayasan]));
        $description = sprintf('Kabar dan kegiatan terbaru %s.', $unit === null ? $yayasan : $unit->name);

        return $this->assemble($title, $description, $canonical, $yayasan, [
            $this->breadcrumb(['Beranda' => $homeUrl, $heading => $canonical]),
        ]);
    }

    /**
     * Detail berita. Canonical selalu ke domain utama (rancangan §5.2),
     * sehingga salinan di halaman jenjang tidak dianggap halaman lain.
     *
     * @return array<string, mixed>
     */
    public function forNewsPost(Post $post): array
    {
        $yayasan = $this->yayasanName();
        $title = $this->nonEmpty($post->seo_title) ?? sprintf('%s — %s', (string) $post->title, $yayasan);
        $description = $this->nonEmpty($post->seo_description) ?? (string) $post->excerpt;
        $canonical = route('site.news.show', ['slug' => $post->slug]);
        $home = route('site.home');

        $cover = ResponsiveImageData::from(
            $post->getFirstMedia(MediaCollection::POST_COVER),
            $post->widthsFor(MediaCollection::POST_COVER),
        );
        $image = $cover === null ? asset(self::OG_IMAGE_PATH) : rtrim($home, '/').$cover['src'];

        $published = CarbonImmutable::instance($post->published_at ?? now())->setTimezone('Asia/Jakarta');
        $updated = CarbonImmutable::instance($post->updated_at ?? $published)->setTimezone('Asia/Jakarta');
        $organization = ['@type' => 'Organization', 'name' => $yayasan, 'url' => $home];

        $article = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => (string) $post->title,
            'description' => $description,
            'datePublished' => $published->toIso8601String(),
            'dateModified' => $updated->max($published)->toIso8601String(),
            'image' => [$image],
            'mainEntityOfPage' => $canonical,
            'author' => $organization,
            'publisher' => [...$organization, 'logo' => ['@type' => 'ImageObject', 'url' => asset(self::OG_IMAGE_PATH)]],
        ];

        $breadcrumb = $this->breadcrumb([
            'Beranda' => $home,
            'Berita' => route('site.news.index'),
            (string) $post->title => $canonical,
        ]);

        return $this->assemble($title, $description, $canonical, $yayasan, [$article, $breadcrumb], 'article', $image);
    }

    /**
     * Halaman di domain utama selain beranda, SPMB, dan berita (rancangan
     * §5.2).
     *
     * @param  array<string, string>  $parents  nama => URL di antara beranda dan halaman ini
     * @param  string|null  $imagePath  alamat relatif akar foto halaman
     * @return array<string, mixed>
     */
    public function forPage(string $heading, string $canonical, ?string $description = null, ?string $seoTitle = null, ?string $imagePath = null, array $parents = []): array
    {
        $yayasan = $this->yayasanName();
        $home = route('site.home');

        return $this->assemble(
            $this->nonEmpty($seoTitle) ?? sprintf('%s — %s', $heading, $yayasan),
            $this->nonEmpty($description) ?? (string) Setting::get(Setting::SEO_DEFAULT_DESCRIPTION, self::DEFAULT_DESCRIPTION),
            $canonical,
            $yayasan,
            [$this->breadcrumb(['Beranda' => $home, ...$parents, $heading => $canonical])],
            'website',
            $imagePath === null ? null : rtrim($home, '/').$imagePath,
        );
    }

    /**
     * @param  array<string, string>  $trail  nama => URL, urut dari beranda
     * @return array<string, mixed>
     */
    private function breadcrumb(array $trail): array
    {
        $items = [];

        foreach ($trail as $name => $url) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => (string) $name, 'item' => $url];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /**
     * @param  list<array<string, mixed>>  $jsonLd
     * @return array<string, mixed>
     */
    private function assemble(string $title, string $description, string $canonical, string $siteName, array $jsonLd, string $type = 'website', ?string $image = null): array
    {
        $image ??= asset(self::OG_IMAGE_PATH);

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'og' => [
                'title' => $title,
                'description' => $description,
                'type' => $type,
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

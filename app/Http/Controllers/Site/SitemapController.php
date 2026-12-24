<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * `sitemap.xml` & `robots.txt` per host (FR-006). Hanya path statis yang
 * sudah dibangun — tidak membaca DB, supaya kedua rute ini tetap aman
 * disajikan meski ada gangguan database (robots.txt khususnya harus tetap
 * terjangkau). Daftar path bertambah seiring task berikutnya (mis. berita,
 * T-028) menambah halaman publik baru.
 */
final class SitemapController
{
    /**
     * @var list<string>
     */
    private const PATHS = ['/', '/privasi'];

    public function sitemap(Request $request): Response
    {
        $base = $request->getSchemeAndHttpHost();
        // `/spmb` hanya ada di host apex.
        $apexOnly = $request->getHost() === config('tiara.domain') ? ['/spmb'] : [];

        $urls = collect([...self::PATHS, ...$apexOnly])
            ->map(static fn (string $path): string => '<url><loc>'.e($base.$path).'</loc></url>')
            ->implode('');

        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * SEC-026: staging memblokir seluruh indeks (`Disallow: /`). Produksi
     * hanya memblokir `/pratinjau/` (sudah ber-`X-Robots-Tag: noindex`
     * per-respons di `PreviewController` — ini pertahanan berlapis).
     */
    public function robots(Request $request): Response
    {
        if (app()->environment('staging')) {
            $body = "User-agent: *\nDisallow: /\n";
        } else {
            $sitemapUrl = $request->getSchemeAndHttpHost().'/sitemap.xml';
            $body = "User-agent: *\nDisallow: /pratinjau/\nSitemap: {$sitemapUrl}\n";
        }

        return response($body, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}

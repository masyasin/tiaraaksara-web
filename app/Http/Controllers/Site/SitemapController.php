<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\PageDataService;
use App\Domain\Content\Services\SubPageDataService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * `sitemap.xml` & `robots.txt` per host (FR-006). `robots.txt` tidak membaca
 * DB agar tetap terjangkau saat database bermasalah. Sitemap domain utama
 * juga memuat alamat detail berita tayang; canonical berita ada di sana
 * (T-028), jadi sitemap jenjang hanya memuat daftar beritanya.
 */
final class SitemapController
{
    /**
     * @var list<string>
     */
    private const PATHS = ['/', '/berita', '/privasi'];

    public function sitemap(Request $request, PageDataService $pageData, SubPageDataService $subPages): Response
    {
        $base = $request->getSchemeAndHttpHost();
        // `/spmb`, halaman konten, dan detail berita hanya di host apex.
        $isApex = $request->getHost() === config('tiara.domain');

        $urls = collect([...self::PATHS, ...($isApex ? ['/spmb', ...$subPages->sitemapPaths()] : [])])
            ->map(static fn (string $path): string => '<url><loc>'.e($base.$path).'</loc></url>')
            ->implode('');

        if ($isApex) {
            foreach ($pageData->newsSitemap() as $post) {
                $urls .= '<url><loc>'.e($base.'/berita/'.$post['slug']).'</loc><lastmod>'.$post['lastmod'].'</lastmod></url>';
            }
        }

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

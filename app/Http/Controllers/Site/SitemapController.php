<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\PageDataService;
use App\Domain\Content\Services\SubPageDataService;
use App\Domain\Content\SiteContext;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * `sitemap.xml` & `robots.txt` (FR-006). `robots.txt` tidak membaca DB agar
 * tetap terjangkau saat database bermasalah. Satu sitemap untuk seluruh situs:
 * halaman jenjang aktif, halaman konten, dan detail berita tayang (canonical
 * berita ada di `/berita/...`, T-028).
 */
final class SitemapController
{
    /**
     * @var list<string>
     */
    private const PATHS = ['/', '/berita', '/privasi', '/spmb'];

    public function sitemap(Request $request, PageDataService $pageData, SubPageDataService $subPages): Response
    {
        $base = $request->getSchemeAndHttpHost();
        $units = [];

        foreach (Unit::query()->where('is_active', true)->orderBy('sort_order')->pluck('slug') as $slug) {
            $path = '/'.SiteContext::pathFor((string) $slug);
            array_push($units, $path, $path.'/berita');
        }

        $urls = collect([...self::PATHS, ...$units, ...$subPages->sitemapPaths()])
            ->map(static fn (string $path): string => '<url><loc>'.e($base.$path).'</loc></url>')
            ->implode('');

        foreach ($pageData->newsSitemap() as $post) {
            $urls .= '<url><loc>'.e($base.'/berita/'.$post['slug']).'</loc><lastmod>'.$post['lastmod'].'</lastmod></url>';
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

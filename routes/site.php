<?php

declare(strict_types=1);

use App\Http\Controllers\CspReportController;
use App\Http\Controllers\Site\ContentPageController;
use App\Http\Controllers\Site\ManifestController;
use App\Http\Controllers\Site\NewsController;
use App\Http\Controllers\Site\OfflineController;
use App\Http\Controllers\Site\PortalController;
use App\Http\Controllers\Site\PreviewController;
use App\Http\Controllers\Site\PrivacyController;
use App\Http\Controllers\Site\SitemapController;
use App\Http\Controllers\Site\SpmbPageController;
use App\Http\Controllers\Site\SpmbRedirectController;
use App\Http\Controllers\Site\UnitController;
use App\Http\Middleware\CachePublicPage;
use Illuminate\Support\Facades\Route;

/*
| Rute situs publik per host (03 §5). Konteks unit & redirect www/slug
| tidak dikenal ditangani ResolveSiteContext. Rute per unit ditambahkan pada
| task konten (T-015+) dengan prefix yang sama.
|
| CachePublicPage hanya di halaman beranda (05 §2.3) — tidak di
| /pratinjau/* (no-store, SEC-026) maupun /csp-report.
*/

$domain = (string) config('tiara.domain');
$units = array_keys((array) config('tiara.units'));
$unitPattern = implode('|', array_map(static fn (int|string $slug): string => preg_quote((string) $slug, '/'), $units));

// PWA (ADR-008): tiap host situs dipasang sendiri; host admin tidak.
Route::domain($domain)->get('/manifest.webmanifest', ManifestController::class)->name('site.manifest');
Route::domain($domain)->get('/luring', OfflineController::class)->name('site.offline');
Route::domain('{unit}.'.$domain)->get('/manifest.webmanifest', ManifestController::class)->where('unit', $unitPattern)->name('unit.manifest');
Route::domain('{unit}.'.$domain)->get('/luring', OfflineController::class)->where('unit', $unitPattern)->name('unit.offline');

// Laporan pelanggaran CSP dari semua host; tanpa CSRF, dibatasi 30/menit.
Route::post('/csp-report', CspReportController::class)
    ->middleware('throttle:csp-report')
    ->name('security.csp-report');

Route::domain($domain)
    ->get('/', PortalController::class)
    ->middleware(CachePublicPage::class)
    ->name('site.home');

Route::domain($domain)
    ->get('/spmb', SpmbPageController::class)
    ->middleware(CachePublicPage::class)
    ->name('site.spmb');

Route::domain($domain)
    ->get('/pratinjau/{token}', PreviewController::class)
    ->name('site.preview');

// Tautan Daftar (05 §2.2): tanpa CachePublicPage — klik harus selalu sampai.
Route::domain($domain)
    ->get('/daftar', SpmbRedirectController::class)
    ->name('site.daftar');

Route::domain('{unit}.'.$domain)
    ->get('/daftar', SpmbRedirectController::class)
    ->where('unit', implode('|', array_map(
        static fn (int|string $slug): string => preg_quote((string) $slug, '/'),
        $units,
    )))
    ->name('unit.daftar');

// SEO: meta/JSON-LD dirender dalam PortalController/UnitController
// (MetaBuilder); sitemap, robots, dan privasi per host (FR-006, FR-009, T-026).
Route::domain($domain)
    ->get('/sitemap.xml', [SitemapController::class, 'sitemap'])
    ->name('site.sitemap');

Route::domain($domain)
    ->get('/robots.txt', [SitemapController::class, 'robots'])
    ->name('site.robots');

Route::domain($domain)
    ->get('/privasi', PrivacyController::class)
    ->name('site.privacy');

Route::domain('{unit}.'.$domain)
    ->get('/', UnitController::class)
    ->middleware(CachePublicPage::class)
    ->where('unit', implode('|', array_map(
        static fn (int|string $slug): string => preg_quote((string) $slug, '/'),
        $units,
    )))
    ->name('unit.home');

Route::domain('{unit}.'.$domain)
    ->get('/pratinjau/{token}', PreviewController::class)
    ->where('unit', implode('|', array_map(
        static fn (int|string $slug): string => preg_quote((string) $slug, '/'),
        $units,
    )))
    ->name('unit.preview');

Route::domain('{unit}.'.$domain)
    ->get('/sitemap.xml', [SitemapController::class, 'sitemap'])
    ->where('unit', implode('|', array_map(
        static fn (int|string $slug): string => preg_quote((string) $slug, '/'),
        $units,
    )))
    ->name('unit.sitemap');

Route::domain('{unit}.'.$domain)
    ->get('/robots.txt', [SitemapController::class, 'robots'])
    ->where('unit', implode('|', array_map(
        static fn (int|string $slug): string => preg_quote((string) $slug, '/'),
        $units,
    )))
    ->name('unit.robots');

Route::domain('{unit}.'.$domain)
    ->get('/privasi', PrivacyController::class)
    ->where('unit', implode('|', array_map(
        static fn (int|string $slug): string => preg_quote((string) $slug, '/'),
        $units,
    )))
    ->name('unit.privacy');

// Paginasi dan saringan unit berupa segmen URL, bukan query string: kunci
// cache halaman mengabaikan query string.
$page = '[1-9][0-9]{0,4}';
$slug = '[a-z0-9]+(?:-[a-z0-9]+)*';

// Halaman konten (rancangan portal dinamis §5.2), hanya di domain utama.
Route::domain($domain)->middleware(CachePublicPage::class)->group(function () use ($slug): void {
    Route::get('/profil', [ContentPageController::class, 'system'])->name('site.profile');
    Route::get('/kurikulum', [ContentPageController::class, 'system'])->name('site.curriculum');
    Route::get('/ambulans', [ContentPageController::class, 'system'])->name('site.ambulance');
    Route::get('/halaman/{slug}', [ContentPageController::class, 'show'])->where('slug', $slug)->name('site.pages.show');
    Route::get('/fasilitas', [ContentPageController::class, 'facilities'])->name('site.facilities');
    Route::get('/fasilitas/{slug}', [ContentPageController::class, 'facility'])->where('slug', $slug)->name('site.facilities.show');
    Route::get('/prestasi', [ContentPageController::class, 'achievements'])->name('site.achievements');
    Route::get('/galeri', [ContentPageController::class, 'albums'])->name('site.albums');
    Route::get('/galeri/{slug}', [ContentPageController::class, 'album'])->where('slug', $slug)->name('site.albums.show');
    Route::get('/agenda', [ContentPageController::class, 'events'])->name('site.events');
    Route::get('/unduhan', [ContentPageController::class, 'downloads'])->name('site.downloads');
});

Route::domain($domain)->middleware(CachePublicPage::class)->group(function () use ($page, $slug, $unitPattern): void {
    Route::get('/berita', [NewsController::class, 'index'])->name('site.news.index');
    Route::get('/berita/halaman/{page}', [NewsController::class, 'index'])->where('page', $page)->name('site.news.page');
    Route::get('/berita/unit/{filter}', [NewsController::class, 'index'])->where('filter', $unitPattern)->name('site.news.unit');
    Route::get('/berita/unit/{filter}/halaman/{page}', [NewsController::class, 'index'])
        ->where(['filter' => $unitPattern, 'page' => $page])
        ->name('site.news.unit.page');
    Route::get('/berita/{slug}', [NewsController::class, 'show'])->where('slug', $slug)->name('site.news.show');
});

Route::domain('{unit}.'.$domain)->middleware(CachePublicPage::class)->where(['unit' => $unitPattern])->group(function () use ($page, $slug): void {
    Route::get('/berita', [NewsController::class, 'index'])->name('unit.news.index');
    Route::get('/berita/halaman/{page}', [NewsController::class, 'index'])->where('page', $page)->name('unit.news.page');
    Route::get('/berita/{slug}', [NewsController::class, 'show'])->where('slug', $slug)->name('unit.news.show');
});

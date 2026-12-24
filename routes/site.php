<?php

declare(strict_types=1);

use App\Http\Controllers\CspReportController;
use App\Http\Controllers\Site\PortalController;
use App\Http\Controllers\Site\PreviewController;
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

// Laporan pelanggaran CSP dari semua host; tanpa CSRF, dibatasi 30/menit.
Route::post('/csp-report', CspReportController::class)
    ->middleware('throttle:csp-report')
    ->name('security.csp-report');

Route::domain($domain)
    ->get('/', PortalController::class)
    ->middleware(CachePublicPage::class)
    ->name('site.home');

Route::domain($domain)
    ->get('/pratinjau/{token}', PreviewController::class)
    ->name('site.preview');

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

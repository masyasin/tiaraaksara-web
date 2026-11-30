<?php

declare(strict_types=1);

use App\Http\Controllers\CspReportController;
use App\Http\Controllers\Site\PreviewController;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/*
| Rute situs publik per host (03 §5). Konteks unit & redirect www/slug
| tidak dikenal ditangani ResolveSiteContext. Rute per unit ditambahkan pada
| task konten (T-015+) dengan prefix yang sama.
*/

$domain = (string) config('tiara.domain');
$units = array_keys((array) config('tiara.units'));
$home = static fn (): View => view('site');

// Laporan pelanggaran CSP dari semua host; tanpa CSRF, dibatasi 30/menit.
Route::post('/csp-report', CspReportController::class)
    ->middleware('throttle:csp-report')
    ->name('security.csp-report');

Route::domain($domain)
    ->get('/', $home)
    ->name('site.home');

Route::domain($domain)
    ->get('/pratinjau/{token}', PreviewController::class)
    ->name('site.preview');

Route::domain('{unit}.'.$domain)
    ->get('/', $home)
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

<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

it('tidak menyisakan warna emas di stylesheet, konfigurasi Tailwind, dan Blade situs', function (string $file): void {
    $source = (string) file_get_contents(base_path($file));

    expect($source)->not->toBe('')
        ->and(preg_match('/\bgold\b|\bgilt\b|#efdca6|#8f6a28|#f1e0ad|#a37b33|#2b1f08|180 138 60|210 169 85/i', $source))->toBe(0);
})->with([
    'resources/css/site.css',
    'tailwind.config.js',
    'resources/views/layouts/error.blade.php',
]);

// `filter: blur` dihitung ulang tiap bingkai dan membuat gulir tersendat di ponsel (CLAUDE §5).
it('tidak menganimasikan filter di stylesheet situs', function (): void {
    $css = (string) file_get_contents(base_path('resources/css/site.css'));

    expect($css)->not->toBe('')
        ->and(preg_match('/blur\(|\bfilter\s+\d+m?s/i', $css))->toBe(0);
});

it('memakai satu keluarga huruf, Plus Jakarta Sans, di situs publik', function (string $file): void {
    $source = (string) file_get_contents(base_path($file));

    expect($source)->toContain('Plus Jakarta Sans')
        ->and(preg_match('/\bLora\b|\bNunito\b/', $source))->toBe(0);
})->with([
    'resources/css/site.css',
    'tailwind.config.js',
]);

it('mengirim palet biru langit portal ke halaman, tanpa warna emas', function (): void {
    /** @var TestCase $this */
    $this->disableVite();

    $html = (string) $this->get('http://'.(string) config('tiara.domain').'/')->getContent();
    preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', $html, $m);
    $data = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);

    // `accent` dan `brandDark` diambil dari piksel langit poster referensi pengguna (hue ±207°);
    // `brand`/`deep` hue yang sama dibuat lebih tua agar tulisan putih terbaca.
    expect($data['site']['portalTheme'])->toMatchArray([
        'brand' => '7 100 176', 'deep' => '7 75 131', 'accent' => '38 149 242',
        'soft' => '226 241 253', 'brandDark' => '110 190 251',
    ]);
    expect($data['site']['portalTheme'])->not->toHaveKey('gold');
});

// Halaman galat menyalin token secara literal; keduanya harus ikut berganti bersama.
it('memakai kertas gelap yang sama di situs dan halaman galat', function (string $file): void {
    expect((string) file_get_contents(base_path($file)))->toContain('--paper: 11 21 33');
})->with([
    'resources/css/site.css',
    'resources/views/layouts/error.blade.php',
]);

it('tidak menyisakan teal portal lama di situs publik', function (string $file): void {
    $source = (string) file_get_contents(base_path($file));

    expect($source)->not->toBe('')
        ->and(preg_match('/7 48 58|14 124 132|11 23 28|#07303A|teal/i', $source))->toBe(0);
})->with([
    'resources/css/site.css',
    'tailwind.config.js',
    'resources/views/layouts/error.blade.php',
    'resources/js/site/components/AppLinks.tsx',
]);

// Tulisan ikut bernada biru: netral lama (tinta dan teks redup) bernada teal.
it('tidak menyisakan warna tulisan bernada teal', function (string $file): void {
    $source = (string) file_get_contents(base_path($file));

    expect($source)->not->toBe('')
        ->and(preg_match('/20 45 53|84 107 114|230 240 242|158 180 186/', $source))->toBe(0);
})->with([
    'resources/css/site.css',
    'resources/views/layouts/error.blade.php',
    'app/Domain/Content/Services/PageDataService.php',
    'resources/js/site/data/site.ts',
    'resources/js/site/data/units.ts',
]);

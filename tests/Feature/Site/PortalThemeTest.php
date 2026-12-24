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

it('mengirim palet teal portal ke halaman, tanpa warna emas', function (): void {
    /** @var TestCase $this */
    $this->disableVite();

    $html = (string) $this->get('http://'.(string) config('tiara.domain').'/')->getContent();
    preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', $html, $m);
    $data = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);

    expect($data['site']['portalTheme'])->toMatchArray(['brand' => '14 124 132', 'deep' => '13 76 96', 'soft' => '230 247 249']);
    expect($data['site']['portalTheme'])->not->toHaveKey('gold');
});

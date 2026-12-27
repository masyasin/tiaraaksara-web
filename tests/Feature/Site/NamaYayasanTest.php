<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

/*
 * Nama resmi: Yayasan Lembaga Islam Tiara Aksara. Halaman error, luring, dan
 * privasi sempat memakai "Yayasan Sekolah Islam".
 */

it('halaman di luar aplikasi React memakai nama resmi yayasan', function (string $path, int $status) {
    $html = (string) get('http://'.config('tiara.domain').$path)->assertStatus($status)->getContent();

    expect($html)->toContain('Yayasan Lembaga Islam Tiara Aksara')
        ->and($html)->not->toContain('Yayasan Sekolah Islam');
})->with([
    'privasi' => ['/privasi', 200],
    'luring' => ['/luring', 200],
    'tidak ditemukan' => ['/halaman-tidak-ada', 404],
]);

it('tidak ada tampilan atau kode aplikasi yang masih menulis nama lama', function () {
    $offenders = [];

    foreach ([app_path(), resource_path()] as $root) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if (in_array($file->getExtension(), ['php', 'ts', 'tsx'], true)
                && str_contains((string) file_get_contents($file->getPathname()), 'Yayasan Sekolah Islam')) {
                $offenders[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }
    }

    expect($offenders)->toBe([]);
});

<?php

declare(strict_types=1);

// 07 §8.1: panel admin memakai biru langit yang sama dengan portal (engineer, 26 Des 2026).
it('tidak menyisakan warna teal lama di panel admin', function (string $file): void {
    $source = (string) file_get_contents(base_path($file));

    $teal = '/#07303a|#061f26|#093a47|#0d4c60|#0e7c84|#4ec4c8|78 196 200|14 124 132|13 76 96|7 48 58|teal'
        // Netral bernada teal: latar, garis, dan teks panel.
        .'|#f3f8f9|#f5fafa|#ddebee|#c3d8dc|#ebf3f4|#eef6f7|#0c252c|#546b72'
        .'|#0b171c|#122228|#172a31|#22373e|#2f4a52|#1b2f36|#1a2e35|#e6f0f2|#9eb4ba'
        .'|#9fc4ca|#8fbdc4|#e3eff1/i';

    expect(preg_match_all($teal, $source, $found))->toBe(0, implode(', ', array_unique($found[0])));
})->with([
    'resources/css/filament/admin/theme.css',
    'app/Providers/Filament/AdminPanelProvider.php',
    'app/Filament/Widgets/SpmbClicksChartWidget.php',
    'app/Filament/AvatarProviders/InitialsAvatarProvider.php',
    'config/tiara.php',
]);

// Diverifikasi di browser: tanpa aturan ini grafik memakai warna tema lama saat
// tema diganti pada perangkat yang mengurangi gerakan.
it('mematikan transisi pada elemen pembawa warna grafik', function (): void {
    $css = (string) file_get_contents(base_path('resources/css/filament/admin/theme.css'));

    expect($css)->toMatch('/\.fi-wi-chart-canvas-ctn > span \{\s*transition-property: none;/');
});

// Bawaan Filament merentangkan garis mini sampai tepi; di kartu bersudut bulat
// titik paling kanan (klik hari ini) ikut terpotong.
it('memberi garis mini kartu klik jarak dari sudut bulat kartu', function (): void {
    $css = (string) file_get_contents(base_path('resources/css/filament/admin/theme.css'));

    expect($css)->toMatch('/\.tiara-stat--info \.fi-wi-stats-overview-stat-chart \{[^}]*inset-inline: 1\.625rem;/');
});

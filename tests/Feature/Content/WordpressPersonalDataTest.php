<?php

declare(strict_types=1);

use App\Domain\Content\Services\WordpressPersonalData;

it('mengenali data pribadi', function (string $text): void {
    expect(WordpressPersonalData::contains($text))->toBeTrue();
})->with([
    'NUPTK berlabel' => 'NUPTK: 1234567890123456',
    'label saja' => 'NUPTK',
    'NISN berlabel' => 'NISN 0098765432',
    '16 digit' => 'Nomor 1234567890123456 milik Fulan',
    '16 digit berkelompok' => '1234 5678 9012 3456',
    '18 digit' => '198001012005011001',
    'NIP bersekat' => '19800101 200501 1 001',
    'tempat dan tanggal lahir' => 'Tempat, Tanggal Lahir: Tangerang',
    'tempat/tgl' => 'Tempat/Tgl. Lahir',
    'ttl' => 'TTL : Tangerang',
    'lahir bertanggal' => 'Lahir di Tangerang, 1 Januari 1990',
    'tanggal lahir' => 'Tanggal lahir siswa',
]);

it('tidak menganggap teks biasa sebagai data pribadi', function (string $text): void {
    expect(WordpressPersonalData::contains($text))->toBeFalse();
})->with([
    'Yayasan didirikan pada tanggal 25 April 1997 bertepatan dengan 18 Djulhijjah 1417 H.',
    'Nabi Muhammad SAW lahir pada 12 Rabiul Awal.',
    'Hubungi panitia di 0812-3456-7890 atau 021-5551234.',
    'Teknik komputer dan jaringan, angkatan 2024.',
    'Tanggal 1 Januari 2025 sekolah libur.',
]);

it('membuang hanya kalimat yang memuat data pribadi', function (): void {
    expect(WordpressPersonalData::scrub('Selamat kepada guru kami. NUPTK 1234567890123456. Semoga berkah.'))
        ->toBe('Selamat kepada guru kami. Semoga berkah.');
});

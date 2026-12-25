<?php

declare(strict_types=1);

use App\Domain\Content\Services\WordpressClient;
use App\Domain\Content\Services\WordpressHtml;
use App\Domain\Content\Services\WordpressPersonalData;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('membaca unduhan bertahap tanpa membuka kompresi', function (): void {
    $seen = [];
    Http::fake(function (Request $request, array $options) use (&$seen) {
        $seen = [$options['stream'] ?? null, $options['decode_content'] ?? null, $request->header('Accept-Encoding')];

        return Http::response('isi-berkas');
    });

    $path = (new WordpressClient)->download('https://tiaraaksara.sch.id/wp-content/uploads/a.jpg', 100);

    expect((string) file_get_contents($path))->toBe('isi-berkas')
        ->and($seen)->toBe([true, false, ['identity']]);

    unlink($path);
});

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
    'lahir bertanggal angka' => 'Lahir: Tangerang, 01/02/1990',
    'lahir tahun dua angka' => 'Lahir di Tangerang 1-2-90',
    'kelahiran bulan singkat' => 'Kelahiran Tangerang 1 Jan 1990',
    'singkatan bertitik' => 'lahir 3 Agt. 2012',
    'ttl huruf kecil' => 'ttl: Tangerang',
    'ttl tanpa sekat' => 'Ttl Tangerang, 01.02.1990',
    'label ttl sendirian' => 'TTL',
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

/** Hasil konversi isi halaman lama, tanpa gambar. */
function converted(string $html): string
{
    return (new WordpressHtml)->convert($html, static fn (array $ref): ?array => null);
}

it('membuang nilai yang mengikuti label walau elemennya berbeda', function (string $html): void {
    expect(converted($html.'<p>Semoga berkah.</p>'))
        ->not->toContain('987654')
        ->toContain('Semoga berkah.');
})->with([
    'label div, nilai paragraf' => '<div>NUPTK</div><p>987654</p>',
    'label teks lepas, nilai daftar' => '<div>NUPTK<ul><li>987654</li></ul></div>',
    'label paragraf, nilai kutipan' => '<p>Tanggal Lahir</p><blockquote><p>987654</p></blockquote>',
    'label judul, nilai div' => '<h3>NUPTK</h3><div><div>987654</div></div>',
    'label dan nilai dipisah br' => '<p>NUPTK<br>987654</p>',
]);

it('mengenali label yang dipecah tag atau karakter tak terlihat', function (string $html): void {
    expect(converted($html))->not->toContain('987654');

    $clean = new WordpressHtml;
    expect($clean->plainText($clean->withoutPersonalData($html)))->not->toContain('987654');
})->with([
    'dipecah tag tebal' => '<p>NU<b>PTK</b>: 987654</p>',
    'spasi nol' => '<p>NUP&#8203;TK: 987654</p>',
    'tanda pisah lunak' => '<p>Tang&shy;gal la&shy;hir: Tangerang 987654</p>',
    'dua span tanpa spasi' => '<p><span>NUPTK</span><span>987654</span></p>',
]);

it('tidak mengubah isi biasa saat menyaring', function (): void {
    expect(converted('<p>Selamat <strong>datang</strong> di sekolah</p><ul><li>Satu</li></ul>'))
        ->toBe("<p>Selamat <strong>datang</strong> di sekolah</p>\n<ul><li>Satu</li></ul>");
});

it('membuang hanya kalimat yang memuat data pribadi', function (): void {
    expect(WordpressPersonalData::scrub('Selamat kepada guru kami. NUPTK 1234567890123456. Semoga berkah.'))
        ->toBe('Selamat kepada guru kami. Semoga berkah.');
});

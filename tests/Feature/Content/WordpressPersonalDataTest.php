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

it('mengenali data yang terpotong baris atau elemen', function (string $html): void {
    $clean = new WordpressHtml;
    $hasil = [
        converted($html.'<p>Semoga berkah.</p>'),
        WordpressPersonalData::scrub($clean->plainText($clean->withoutPersonalData($html))),
    ];

    // `not->toContain(a, b)` lolos bila salah satu saja hilang: periksa satu-satu.
    foreach ($hasil as $teks) {
        expect($teks)->not->toContain('987654');
        expect($teks)->not->toContain('1990');
    }

    expect($hasil[0])->toContain('Semoga berkah.');
})->with([
    'tanggal setelah br' => '<p>Lahir di Tangerang,<br>1 Januari 1990</p>',
    'label dipotong br' => '<p>Tempat, Tanggal<br>Lahir: Tangerang, 1 Januari 1990</p>',
    'label dipotong paragraf' => '<p>Tempat, Tanggal</p><p>Lahir: Tangerang, 1 Januari 1990</p>',
    'label tiga baris' => '<p>Tempat,<br>Tanggal<br>Lahir</p><p>Tangerang 987654</p>',
    'nilai dua baris' => '<p>Tempat/Tgl Lahir</p><p>Tangerang,</p><p>1 Januari 1990</p>',
    'label antara sebelum nilai' => '<p>NUPTK</p><p>Nomor:</p><p>987654</p>',
    'nomor urut bukan nilai' => '<ol><li>3. Tanggal Lahir</li><li>1 Januari 1990</li></ol>',
    'baris baru di sumber' => "<p>Lahir di Tangerang,\n1 Januari 1990</p>",
    'tab dan spasi ganda' => "<p>Lahir di Tangerang,\t\t1  Januari  1990</p>",
    'nomor berspasi ganda' => '<p>Nomor 1234  5678  9012  3456 kode 987654</p>',
    'label berurutan' => '<p>NUPTK</p><p>Tanggal Lahir</p><p>987654</p><p>1 Januari 1990</p>',
    'label berurutan dalam div' => '<div><div>NUPTK</div><div>Tanggal Lahir</div></div><div><div>987654</div><div>1 Januari 1990</div></div>',
    'label berurutan dalam tabel' => '<table><tr><th>NUPTK</th><th>Tanggal Lahir</th></tr><tr><td>987654</td><td>1 Januari 1990</td></tr></table>',
    'tiga label berurutan' => '<p>NUPTK</p><p>NISN</p><p>Tanggal Lahir</p><p>987654</p><p>987654</p><p>1 Januari 1990</p>',
    'label bernilai di antara' => '<p>NUPTK</p><p>Tanggal Lahir: 2 Mei 1990</p><p>987654</p>',
    'kota tertulis, tanggal menyusul' => '<p>Tempat/Tgl Lahir : Tangerang</p><p>1 Januari 1990</p>',
    'label tanggal terpotong, kota tertulis' => '<p>Tempat, Tanggal<br>Lahir : Tangerang<br>1 Januari 1990</p>',
    'isian berakhir koma' => '<p>Tempat Lahir : Tangerang,</p><p>1 Januari 1990</p>',
]);

it('tidak membuang baris jauh setelah label tanpa angka', function (): void {
    expect(converted('<p>Siapkan NISN.</p><p>Satu.</p><p>Dua.</p><p>Tiga.</p><p>Empat.</p>'))
        ->toBe('<p>Empat.</p>');
});

it('tidak menunggu nilai bila isian label sudah tertulis', function (string $label): void {
    expect(converted('<p>'.$label.'</p><p>Riwayat Pendidikan :</p><p>S1 Pendidikan</p>'))
        ->toBe("<p>Riwayat Pendidikan :</p>\n<p>S1 Pendidikan</p>");
})->with(['NUPTK : -', 'Tanggal Lahir: –', 'NISN = —', 'Tempat Lahir : Tangerang']);

it('tidak mengubah isi biasa saat menyaring', function (): void {
    expect(converted('<p>Selamat <strong>datang</strong> di sekolah</p><ul><li>Satu</li></ul>'))
        ->toBe("<p>Selamat <strong>datang</strong> di sekolah</p>\n<ul><li>Satu</li></ul>");
});

it('membuang hanya kalimat yang memuat data pribadi', function (): void {
    expect(WordpressPersonalData::scrub('Selamat kepada guru kami. NUPTK 1234567890123456. Semoga berkah.'))
        ->toBe('Selamat kepada guru kami. Semoga berkah.');
});

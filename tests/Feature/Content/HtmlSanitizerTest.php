<?php

declare(strict_types=1);

use App\Domain\Content\Services\HtmlSanitizer;

/**
 * SEC-009: HTML berita disanitasi dengan allowlist tag/atribut; tautan
 * eksternal wajib `rel="noopener nofollow"`.
 */
function cleanHtml(string $html): string
{
    return app(HtmlSanitizer::class)->clean($html);
}

it('membuang script beserta isinya', function (): void {
    $clean = cleanHtml('<p>Halo</p><script>alert(1)</script>');

    expect($clean)->toContain('Halo')
        ->and($clean)->not->toContain('<script')
        ->and($clean)->not->toContain('alert(1)');
});

it('membuang atribut event handler pada gambar', function (): void {
    $clean = cleanHtml('<p><img src="/storage/foto.webp" alt="Foto" onerror="alert(1)"></p>');

    expect($clean)->toContain('<img')
        ->and($clean)->toContain('alt="Foto"')
        ->and($clean)->not->toContain('onerror')
        ->and($clean)->not->toContain('alert(1)');
});

it('membuang skema javascript pada tautan', function (): void {
    $clean = cleanHtml('<p><a href="javascript:alert(1)">klik</a></p>');

    expect($clean)->toContain('klik')
        ->and($clean)->not->toContain('javascript:');
});

it('membuang atribut style dan elemen iframe', function (): void {
    $clean = cleanHtml('<p style="color:red">teks</p><iframe src="https://contoh.org"></iframe>');

    expect($clean)->toContain('teks')
        ->and($clean)->not->toContain('style=')
        ->and($clean)->not->toContain('<iframe');
});

it('menambahkan rel noopener nofollow pada tautan eksternal', function (): void {
    $clean = cleanHtml('<p><a href="https://contoh.org/artikel" target="_blank">luar</a></p>');

    expect($clean)->toContain('href="https://contoh.org/artikel"')
        ->and($clean)->toContain('rel="noopener nofollow"')
        ->and($clean)->not->toContain('target=');
});

it('tidak menandai tautan internal sebagai nofollow', function (): void {
    $domain = (string) config('tiara.domain');

    $relative = cleanHtml('<p><a href="/berita">daftar berita</a></p>');
    $sameSite = cleanHtml('<p><a href="https://sdit.'.$domain.'/">unit</a></p>');

    expect($relative)->toContain('href="/berita"')
        ->and($relative)->not->toContain('nofollow')
        ->and($sameSite)->toContain('href="https://sdit.'.$domain.'/"')
        ->and($sameSite)->not->toContain('nofollow');
});

it('mempertahankan format isi berita yang diizinkan', function (): void {
    $html = '<h2>Judul</h2><p><strong>tebal</strong> <em>miring</em> <u>garis</u></p>'
        .'<ul><li>satu</li></ul><ol><li>dua</li></ol><blockquote>kutipan</blockquote>';

    $clean = cleanHtml($html);

    expect($clean)->toContain('<h2>Judul</h2>')
        ->and($clean)->toContain('<strong>tebal</strong>')
        ->and($clean)->toContain('<em>miring</em>')
        ->and($clean)->toContain('<ul><li>satu</li></ul>')
        ->and($clean)->toContain('<blockquote>kutipan</blockquote>');
});

it('tidak memotong isi berita yang panjang', function (): void {
    $paragraph = '<p>'.str_repeat('Alhamdulillah kegiatan berjalan lancar. ', 40).'</p>';
    $html = str_repeat($paragraph, 60);

    expect(strlen($html))->toBeGreaterThan(60_000)
        ->and(substr_count(cleanHtml($html), '</p>'))->toBe(60);
});

it('mengembalikan string kosong untuk masukan kosong', function (): void {
    expect(cleanHtml(''))->toBe('')
        ->and(cleanHtml("  \n "))->toBe('');
});

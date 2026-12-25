<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

/**
 * Penjaga data pribadi impor situs lama: NUPTK/NIK/NISN/NIP serta tempat dan
 * tanggal lahir tidak boleh ikut tersimpan, termasuk yang tertanam di teks
 * halaman. Sengaja condong membuang: satu paragraf hilang bisa ditulis ulang,
 * data pribadi yang sudah tersimpan tidak bisa ditarik.
 */
final class WordpressPersonalData
{
    private const MONTHS = 'januari|februari|pebruari|maret|april|mei|juni|juli|agustus|september|oktober|november|nopember|desember'
        .'|jan|feb|peb|mar|apr|jun|jul|agust|agus|agu|agt|ags|sept|sep|okt|nov|nop|des';

    /** `01/02/1990`, `1-2-90`, `1 Januari 1990`, `3 Agt. 2012`. */
    private const DATE = '(?:\d{1,2}\s*[\/.\-]\s*\d{1,2}\s*[\/.\-]\s*(?:\d{4}|\d{2})'
        .'|\d{1,2}[\s\-]+(?:'.self::MONTHS.')\.?[\s\-]+(?:\d{4}|\d{2}))(?!\d)';

    /**
     * @var list<string>
     */
    private const PATTERNS = [
        '/\b(?:NUPTK|NISN|NRG)\b/iu',
        '/\b(?:NIK|NIP|NIY)\b\s*[:.\-]?\s*\d{5}/iu',
        // 16 digit (NIK, NUPTK), boleh berkelompok empat.
        '/(?<!\d)(?:\d{16}|\d{4}(?:[ .\-]\d{4}){3})(?!\d)/',
        // NIP 18 digit memuat tanggal lahir.
        '/(?<!\d)(?:\d{18}|\d{8} \d{6} \d \d{3})(?!\d)/',
        '/\b(?:tempat|tmp?t\.?)\s*(?:,|\/|&|dan)?\s*(?:tanggal|tgl\.?)?\s*(?:,|\/|&|dan)?\s*lahir\b/iu',
        '/\b(?:tanggal|tgl)\.?\s*lahir\b/iu',
        '/\bTTL\s*[:=]/iu',
        '/^\s*TTL\s*$/iu',
        '/\b(?:lahir|kelahiran|TTL)\b[^\n]{0,60}?(?<!\d)'.self::DATE.'/iu',
    ];

    public static function contains(string $text): bool
    {
        // Karakter tak terlihat di tengah kata tidak boleh menyembunyikan label,
        // dan baris baru atau spasi ganda tidak boleh memutus pola.
        $text = (string) preg_replace(['/\p{Cf}/u', '/[\s\x{A0}]+/u'], ['', ' '], $text);

        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Teks polos tanpa kalimat yang memuat data pribadi. Bila pemenggalan
     * kalimat ternyata tidak cukup, seluruh teks dibuang.
     */
    public static function scrub(string $text): string
    {
        if (! self::contains($text)) {
            return $text;
        }

        $sentences = preg_split('/(?<=[.!?])(?<!tgl\.)(?<!Tgl\.)(?<!Tmp\.)\s+|\n+/u', $text) ?: [];
        $clean = implode(' ', array_filter($sentences, static fn (string $sentence): bool => ! self::contains($sentence)));

        return self::contains($clean) ? '' : trim($clean);
    }
}

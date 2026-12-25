/**
 * Rasio kontras WCAG 2.1 (NFR-007, ≥ 4,5:1 teks normal di kedua tema).
 * Dipakai `themeVars` untuk menurunkan warna teks sorot (`--tint`) dan
 * `lib/contrast.test.ts` untuk memverifikasi token 07 §2.3.
 */

const channel = (c: number): number => {
    const s = c / 255;
    return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
};

const parts = (rgbTriplet: string): number[] => rgbTriplet.trim().split(/\s+/).map(Number);

/** Luminansi relatif dari triplet RGB "r g b" (spasi, sesuai token 07 §2.2). */
export function relativeLuminance(rgbTriplet: string): number {
    const [r = 0, g = 0, b = 0] = parts(rgbTriplet);
    return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
}

/** Rasio kontras WCAG antara dua warna (triplet RGB "r g b"), selalu ≥ 1. */
export function contrastRatio(a: string, b: string): number {
    const l1 = relativeLuminance(a);
    const l2 = relativeLuminance(b);
    const [lighter, darker] = l1 > l2 ? [l1, l2] : [l2, l1];
    return (lighter + 0.05) / (darker + 0.05);
}

/**
 * Warna teks yang terbaca di atas `latar`: `warna` apa adanya bila rasionya
 * sudah ≥ 4,5:1, selain itu digeser bertahap (per 5%) menuju `arah`.
 */
export function warnaTerbaca(warna: string, latar: string, arah: string): string {
    const dari = parts(warna);
    const ke = parts(arah);
    let hasil = warna;

    for (let langkah = 1; langkah <= 20 && contrastRatio(hasil, latar) < 4.5; langkah++) {
        hasil = dari.map((c, i) => Math.round(c + ((ke[i] ?? c) - c) * (langkah / 20))).join(' ');
    }

    return hasil;
}

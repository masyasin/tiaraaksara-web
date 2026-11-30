/**
 * Rasio kontras WCAG 2.1 (NFR-007, ≥ 4,5:1 teks normal di kedua tema).
 * Dipakai `lib/contrast.test.ts` untuk memverifikasi token 07 §2.3 — bukan
 * dipakai saat render (nilai sudah ditetapkan di `data/units.ts`).
 */

const channel = (c: number): number => {
    const s = c / 255;
    return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
};

/** Luminansi relatif dari triplet RGB "r g b" (spasi, sesuai token 07 §2.2). */
export function relativeLuminance(rgbTriplet: string): number {
    const [r = 0, g = 0, b = 0] = rgbTriplet.trim().split(/\s+/).map(Number);
    return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
}

/** Rasio kontras WCAG antara dua warna (triplet RGB "r g b"), selalu ≥ 1. */
export function contrastRatio(a: string, b: string): number {
    const l1 = relativeLuminance(a);
    const l2 = relativeLuminance(b);
    const [lighter, darker] = l1 > l2 ? [l1, l2] : [l2, l1];
    return (lighter + 0.05) / (darker + 0.05);
}

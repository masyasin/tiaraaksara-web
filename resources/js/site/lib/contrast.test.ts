import { describe, expect, it } from 'vitest';
import { contrastRatio } from './contrast';
import { units } from '@/data/units';
import { site } from '@/data/site';

const PAPER_LIGHT = '255 255 255';
const PAPER_DARK = '16 24 21';

describe('contrastRatio', () => {
    it('putih di atas hitam adalah kontras maksimum (21:1)', () => {
        expect(contrastRatio('255 255 255', '0 0 0')).toBeCloseTo(21, 0);
    });

    it('warna sama = rasio 1 (tidak kontras)', () => {
        expect(contrastRatio('100 100 100', '100 100 100')).toBeCloseTo(1, 5);
    });
});

describe('kontras token unit vs NFR-007 (≥ 4,5:1 teks normal)', () => {
    it.each(units.map((u) => [u.short, u] as const))('%s: brand di atas paper terang', (_short, u) => {
        const ratio = contrastRatio(u.theme.brand, PAPER_LIGHT);

        // TKIT: brand saja hanya 4,0:1 (07 §2.3, diketahui) — teks kecil/tombol
        // WAJIB memakai accentText, diuji terpisah di bawah.
        if (u.theme.accentText) {
            expect(ratio).toBeLessThan(4.5);
        } else {
            expect(ratio).toBeGreaterThanOrEqual(4.5);
        }
    });

    it.each(units.map((u) => [u.short, u] as const))('%s: brandDark di atas paper gelap', (_short, u) => {
        expect(contrastRatio(u.theme.brandDark, PAPER_DARK)).toBeGreaterThanOrEqual(5);
    });

    it('TKIT: accentText di atas paper terang memenuhi 4,5:1', () => {
        const tkit = units.find((u) => u.id === 'tkit');
        expect(tkit?.theme.accentText).toBeDefined();
        expect(contrastRatio(tkit!.theme.accentText!, PAPER_LIGHT)).toBeGreaterThanOrEqual(4.5);
    });

    it('portal: brandDark di atas paper gelap memenuhi 5:1', () => {
        expect(contrastRatio(site.portalTheme.brandDark, PAPER_DARK)).toBeGreaterThanOrEqual(5);
    });
});

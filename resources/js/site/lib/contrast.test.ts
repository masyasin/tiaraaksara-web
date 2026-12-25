import { describe, expect, it } from 'vitest';
import { contrastRatio } from './contrast';
import { units } from '@/data/units';
import { site } from '@/data/site';
import { themeVars } from '@/components/layout';

const PAPER_LIGHT = '255 255 255';
const PAPER_DARK = '11 23 28';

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

describe('teks sorot kecil (--tint) di atas latar lembut kartu', () => {
    const themes = [['Portal', site.portalTheme] as const, ...units.map((u) => [u.short, u.theme] as const)];
    const tintTerang = (theme: typeof site.portalTheme) => (themeVars(theme) as Record<string, string>)['--tint-light']!;
    const tintGelap = (theme: typeof site.portalTheme) => (themeVars(theme) as Record<string, string>)['--tint-dark']!;

    it.each(themes)('%s: tema terang ≥ 4,5:1 di atas soft dan paper', (_name, theme) => {
        expect(contrastRatio(tintTerang(theme), theme.soft)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio(tintTerang(theme), PAPER_LIGHT)).toBeGreaterThanOrEqual(4.5);
    });

    it.each(themes)('%s: warna brand yang sudah terbaca tidak diubah', (_name, theme) => {
        if (contrastRatio(theme.brand, theme.soft) >= 4.5) {
            expect(tintTerang(theme)).toBe(theme.brand);
        } else {
            expect(tintTerang(theme)).not.toBe(theme.brand);
        }
    });

    it.each(themes)('%s: tema gelap ≥ 4,5:1 di atas softDark', (_name, theme) => {
        expect(contrastRatio(tintGelap(theme), theme.softDark)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio(tintGelap(theme), PAPER_DARK)).toBeGreaterThanOrEqual(4.5);
    });
});

describe('tombol utama dan bidang gelap (07 §2.3)', () => {
    const themes = [['Portal', site.portalTheme] as const, ...units.map((u) => [u.short, u.theme] as const)];

    it.each(themes)('%s: tulisan putih di kedua ujung gradasi tombol ≥ 4,5:1', (_name, theme) => {
        expect(contrastRatio('255 255 255', theme.accentText ?? theme.brand)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio('255 255 255', theme.deep)).toBeGreaterThanOrEqual(4.5);
    });

    it.each(themes)('%s: teks sorot (soft) di atas deep ≥ 4,5:1', (_name, theme) => {
        expect(contrastRatio(theme.soft, theme.deep)).toBeGreaterThanOrEqual(4.5);
    });

    it('portal memakai teal', () => {
        expect(site.portalTheme).toMatchObject({ brand: '14 124 132', deep: '13 76 96', soft: '230 247 249' });
    });
});

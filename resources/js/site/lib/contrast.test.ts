import { describe, expect, it } from 'vitest';
import { contrastRatio } from './contrast';
import { units } from '@/data/units';
import { site } from '@/data/site';
import { themeVars } from '@/components/layout';
import { warnaKartu, warnaKartuMerek } from './warna';

const PAPER_LIGHT = '255 255 255';
const PAPER_DARK = '11 21 33';
const INK_LIGHT = '18 41 64';
const INK_DARK = '230 238 247';

/** Warna latar hasil `rgb(atas / alpha)` di atas `bawah`. */
const campur = (atas: string, bawah: string, alpha: number) => {
    const b = bawah.split(' ').map(Number);
    return atas.split(' ').map((v, i) => Math.round(Number(v) * alpha + b[i]! * (1 - alpha))).join(' ');
};

describe('kartu angka & pil pita lembut (latar --brand 9%)', () => {
    it.each([0, 1, 2, 3])('warna ke-%i: tulisan dan ikon terbaca di tema terang dan gelap', (i) => {
        const theme = warnaKartu(i);
        const vars = themeVars(theme) as Record<string, string>;
        const terang = campur(theme.brand, PAPER_LIGHT, 0.09);
        const gelap = campur(theme.brandDark, PAPER_DARK, 0.09);

        // Tulisan memakai --head: warna tua jenjang di tema terang, --ink di tema gelap.
        expect(contrastRatio(theme.deep, terang)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio(INK_DARK, gelap)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio(vars['--tint-light']!, terang)).toBeGreaterThanOrEqual(3);
        expect(contrastRatio(vars['--tint-dark']!, gelap)).toBeGreaterThanOrEqual(3);
    });
});

describe('kartu butir (gradasi --brand sampai 12%)', () => {
    // `ink` 70% di atas latar kartu: teks penjelas. Nilai tinta mengikuti `--ink` di site.css.
    it.each([0, 1, 2, 3])('warna ke-%i: judul, penjelas, dan ikon terbaca di bidang terpekat', (i) => {
        const theme = warnaKartu(i);
        const vars = themeVars(theme) as Record<string, string>;
        const terang = campur(theme.brand, PAPER_LIGHT, 0.12);
        const gelap = campur(theme.brandDark, PAPER_DARK, 0.12);

        expect(contrastRatio(theme.deep, terang)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio(campur(INK_LIGHT, terang, 0.7), terang)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio(campur(INK_DARK, gelap, 0.7), gelap)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio(vars['--tint-light']!, terang)).toBeGreaterThanOrEqual(3);
        expect(contrastRatio(vars['--tint-dark']!, gelap)).toBeGreaterThanOrEqual(3);
    });
});

describe('kartu jenjang bermerek sendiri (palet Daar el-\'Allaamah)', () => {
    const palet = { ...site.portalTheme, brand: '0 112 110', deep: '5 59 58', accent: '146 220 107', soft: '230 247 242', brandDark: '79 211 209', softDark: '14 42 40' };

    it.each([0, 1])('warna ke-%i: judul, penjelas, dan ikon terbaca di bidang terpekat', (i) => {
        const theme = warnaKartuMerek(palet, i);
        const vars = themeVars(theme) as Record<string, string>;
        const terang = campur(theme.brand, PAPER_LIGHT, 0.12);
        const gelap = campur(theme.brandDark, PAPER_DARK, 0.12);

        expect(contrastRatio(theme.deep, terang)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio(campur(INK_LIGHT, terang, 0.7), terang)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio(campur(INK_DARK, gelap, 0.7), gelap)).toBeGreaterThanOrEqual(4.5);
        expect(contrastRatio(vars['--tint-light']!, terang)).toBeGreaterThanOrEqual(3);
        expect(contrastRatio(vars['--tint-dark']!, gelap)).toBeGreaterThanOrEqual(3);
    });
});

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

    it('portal memakai biru langit dari poster referensi', () => {
        expect(site.portalTheme).toMatchObject({ brand: '7 100 176', deep: '7 75 131', soft: '226 241 253', brandDark: '110 190 251' });
    });
});

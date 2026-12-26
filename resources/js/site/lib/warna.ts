import { site } from '@/data/site';
import { units } from '@/data/units';
import type { Theme } from '@/types/page-data';

/**
 * Warna bergiliran untuk kartu: portal lalu jenjang yang rona-nya paling jauh
 * berbeda (07 §3.1). Semuanya token tema, jadi ikut tema gelap dengan sendirinya.
 */
export const warnaKartu = (i: number): Theme => {
    const colors = [site.portalTheme, ...units.filter((u) => ['tkit', 'sdit', 'smpit'].includes(u.id)).map((u) => u.theme)];

    return colors[i % colors.length] ?? site.portalTheme;
};

/** `porsi` 1 = `warna` utuh, 0 = `dasar`. */
const campur = (warna: string, dasar: number, porsi: number): string =>
    warna.split(' ').map((v) => Math.round(Number(v) * porsi + dasar * (1 - porsi))).join(' ');

/**
 * Jenjang bermerek sendiri tidak meminjam warna jenjang lain: warna utamanya
 * bergiliran dengan hijau daun yang diturunkan dari `accent`-nya.
 */
export const warnaKartuMerek = (theme: Theme, i: number): Theme => {
    if (i % 2 === 0) return theme;

    return {
        ...theme,
        brand: campur(theme.accent, 0, 0.55),
        deep: campur(theme.accent, 0, 0.38),
        soft: campur(theme.accent, 255, 0.15),
        brandDark: theme.accent,
    };
};

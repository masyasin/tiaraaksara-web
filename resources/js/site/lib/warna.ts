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

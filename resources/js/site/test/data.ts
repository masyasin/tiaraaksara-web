/** Pembantu uji: ubah data situs/unit per kasus, lalu pulihkan. */
import { site } from '@/data/site';
import { units } from '@/data/units';
import type { ResponsiveImage, SpmbInfo, SpmbStatus } from '@/types/page-data';

export const responsiveImage = (name: string): ResponsiveImage => ({
    src: `/storage/1/conversions/${name}-1600.webp`,
    srcset: `/storage/1/conversions/${name}-800.webp 800w, /storage/1/conversions/${name}-1600.webp 1600w`,
    width: 1600,
    height: 1200,
    alt: `Alt ${name}`,
    lqip: null,
});

const originalSite = { ...site };
const originalUnits = units.map((u) => ({ ...u }));

export const restoreData = () => {
    Object.assign(site, originalSite);
    units.forEach((u, i) => Object.assign(u, originalUnits[i]));
};

/** Data cadangan berbagi satu objek `spmb`, jadi objeknya diganti, bukan diubah. */
export const setSpmb = (status: SpmbStatus, periodLabel = 'SPMB 2030/2031') => {
    const spmb: SpmbInfo = { status, periodLabel };
    units.forEach((u) => { u.spmb = spmb; });
};

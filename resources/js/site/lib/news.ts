import { unitById } from '@/data/units';
import { viewBase } from '@/lib/routing';
import type { UnitId } from '@/types/page-data';

/** Alamat daftar berita halaman yang dibuka; saringan `unit` hanya dipakai di portal. */
export const newsPath = (unit: UnitId | null, page: number): string =>
    `${viewBase()}/berita${unit ? `/unit/${unitById[unit]?.path ?? unit}` : ''}${page > 1 ? `/halaman/${page}` : ''}`;

export const postPath = (slug: string): string => `${viewBase()}/berita/${slug}`;

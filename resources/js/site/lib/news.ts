/** Alamat halaman berita (05 §2): paginasi dan saringan unit berupa segmen. */
import type { UnitId } from '@/types/page-data';

export const newsPath = (unit: UnitId | null, page: number): string =>
    `/berita${unit ? `/unit/${unit}` : ''}${page > 1 ? `/halaman/${page}` : ''}`;

export const postPath = (slug: string): string => `/berita/${slug}`;

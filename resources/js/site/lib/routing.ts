import { SPMB_PATH } from '@/data/spmb';
import { unitById, units } from '@/data/units';
import type { UnitId } from '@/types/page-data';

export type View = UnitId | 'portal';

/** Nama domain situs, mis. untuk `Domain=` cookie; tidak dihardcode agar sama di lokal. */
export const rootDomain = (): string => window.location.hostname;

/**
 * Pandangan halaman ini, dari segmen pertama alamat (`/sd`, 03 ADR-009).
 * Alamat jenjang dikirim server bersama datanya (`Unit.path`).
 */
export const resolveView = (): View => {
    const segment = window.location.pathname.split('/')[1] ?? '';

    return units.find((u) => u.path === segment)?.id ?? 'portal';
};

/** Satu-satunya halaman portal yang dipilih dari alamat, bukan dari datanya. */
export const isSpmbPage = (): boolean => window.location.pathname.replace(/\/+$/, '') === SPMB_PATH;

export const hrefFor = (v: View): string => (v === 'portal' ? '/' : `/${unitById[v]?.path ?? v}`);

/** Alamat lengkap untuk ditampilkan sebagai teks. */
export const domainFor = (v: View): string => (v === 'portal' ? rootDomain() : `${rootDomain()}${hrefFor(v)}`);

/** Awalan alamat halaman yang sedang dibuka: kosong di portal, `/sd` di jenjang. */
export const viewBase = (): string => {
    const view = resolveView();

    return view === 'portal' ? '' : hrefFor(view);
};

export const scrollToId = (id: string): void => {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

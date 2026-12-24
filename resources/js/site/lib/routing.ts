import { SPMB_PATH } from '@/data/spmb';
import { isUnitId, units } from '@/data/units';
import type { UnitId } from '@/types/page-data';

export type View = UnitId | 'portal';

const unitSlugs = new Set<string>(units.map((u) => u.id));

/**
 * Domain akar — hostname saat ini dengan label subdomain unit (bila ada)
 * dilepas. Tidak dihardcode ("tiaraaksara.sch.id") supaya berfungsi sama di
 * `tiara.test` (lokal) maupun domain produksi tanpa build ulang per lingkungan.
 */
export const rootDomain = (): string => {
    const host = window.location.hostname;
    const [first = '', ...rest] = host.split('.');

    return unitSlugs.has(first) && rest.length > 0 ? rest.join('.') : host;
};

/**
 * Pandangan halaman ini, dari subdomain (03 §5) — setiap unit sudah punya
 * subdomain asli, jadi tidak perlu switching sisi klien (routing SPA
 * prototipe dibuang, lihat Implementasi_Plan T-024).
 */
export const resolveView = (): View => {
    const sub = window.location.hostname.split('.')[0] ?? '';

    return isUnitId(sub) ? sub : 'portal';
};

/** Satu-satunya halaman portal yang dipilih dari alamat, bukan dari host. */
export const isSpmbPage = (): boolean => window.location.pathname.replace(/\/+$/, '') === SPMB_PATH;

export const domainFor =(v: View): string => (v === 'portal' ? rootDomain() : `${v}.${rootDomain()}`);

export const hrefFor = (v: View): string => `${window.location.protocol}//${domainFor(v)}/`;

export const scrollToId = (id: string): void => {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
};

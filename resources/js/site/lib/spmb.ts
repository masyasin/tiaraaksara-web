import type { SpmbInfo, Unit } from '@/types/page-data';

/** Status gabungan portal (BR-002): ada `open` → open; tanpa itu ada `soon` → soon; selain itu closed. */
export const combinedSpmb = (units: readonly Unit[]): SpmbInfo => {
    const found = units.find((u) => u.spmb.status === 'open') ?? units.find((u) => u.spmb.status === 'soon');

    return found?.spmb ?? { status: 'closed', periodLabel: '' };
};

/** Tahun ajaran dari label periode ("SPMB 2027/2028" → "2027/2028"); kosong bila tak tertulis. */
export const periodYear = (label: string): string => label.match(/\d{4}(\s*\/\s*\d{4})?/)?.[0] ?? '';

/** Kalimat status untuk chip hero dan judul panel SPMB. */
export const spmbAnnouncement = (subject: 'SPMB' | 'Pendaftaran', { status, periodLabel }: SpmbInfo): string => {
    if (status === 'closed') return 'Pendaftaran sedang ditutup';

    return [subject, periodYear(periodLabel), status === 'open' ? 'sudah dibuka' : 'segera dibuka'].filter(Boolean).join(' ');
};

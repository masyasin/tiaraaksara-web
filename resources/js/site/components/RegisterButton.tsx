import type { ReactNode } from 'react';
import { ArrowUpRight } from 'lucide-react';
import { unitById } from '@/data/units';
import { waLink, whatsappOf } from '@/data/site';
import type { UnitId } from '@/types/page-data';

/**
 * Tautan Daftar (07 §4) — bukan dialog seperti prototipe (`Registration.tsx`
 * dihapus, T-024). `src` wajib diisi posisi tombol (`nav|hero|panel|unit-card|
 * footer`, 04 §5.3 komentar `source`) agar klik tercatat benar di T-027.
 */
type Props = {
    unit?: UnitId;
    src: string;
    className?: string;
    children?: ReactNode;
};

const registerHref = (unit: UnitId | undefined, src: string): string =>
    `/daftar?${new URLSearchParams({ unit: unit ?? '', src }).toString()}`;

export function RegisterButton({ unit, src, className = 'btn btn-primary', children }: Props) {
    const u = unit ? unitById[unit] : undefined;

    if (u && u.spmb.status !== 'open') {
        return <ClosedOrSoon name={u.name} number={whatsappOf(u).number} status={u.spmb.status} className={className} />;
    }

    const label = children ?? (u ? `Daftar di ${u.short}` : 'Daftar sekarang');

    return (
        <a href={registerHref(unit, src)} className={`${className} inline-flex items-center gap-1.5`}>
            {label}
            {/* Tambahan, bukan `aria-label`: nama aksesibel harus memuat teks yang terlihat (WCAG 2.5.3). */}
            <span className="sr-only">{`, membuka aplikasi pendaftaran${u ? ` ${u.name}` : ''}`}</span>
            <ArrowUpRight size={16} aria-hidden />
        </a>
    );
}

function ClosedOrSoon({ name, number, status, className }: { name: string; number: string; status: 'soon' | 'closed'; className: string }) {
    const msg = `Assalamu'alaikum, saya ingin bertanya tentang ${status === 'soon' ? 'jadwal pembukaan pendaftaran' : 'pendaftaran'} ${name}.`;

    if (status === 'closed') {
        return (
            <a href={waLink(msg, number)} target="_blank" rel="noreferrer" className={className}>
                Tanya panitia
            </a>
        );
    }

    return (
        <span className="inline-flex flex-wrap items-center gap-3">
            <span className={`${className} pointer-events-none opacity-60`} aria-disabled="true">
                Segera dibuka
            </span>
            <a href={waLink(msg, number)} target="_blank" rel="noreferrer" className="btn btn-line">
                Tanya panitia
            </a>
        </span>
    );
}

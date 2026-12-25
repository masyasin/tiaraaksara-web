import type { CSSProperties } from 'react';
import { ArrowUpRight } from 'lucide-react';
import { SPMB_PATH } from '@/data/spmb';

/** Satu pintu pendaftaran di navbar portal (07 §4): halaman Informasi SPMB, di tab baru. */
export function SpmbInfoLink({ className, style, compact = false }: { className: string; style?: CSSProperties; compact?: boolean }) {
    return (
        <a href={SPMB_PATH} target="_blank" rel="noopener noreferrer" className={`${className} gap-1.5`} style={style}>
            {/* Di layar sempit hanya "SPMB" yang terlihat; pembaca layar tetap mendengar lengkap.
                `compact` untuk header, yang berbagi baris dengan ikon cari dan menu. */}
            <span><span className={compact ? 'max-[419px]:sr-only' : 'max-[374px]:sr-only'}>Informasi</span> SPMB</span>
            <ArrowUpRight size={16} aria-hidden />
            <span className="sr-only">(membuka tab baru)</span>
        </a>
    );
}

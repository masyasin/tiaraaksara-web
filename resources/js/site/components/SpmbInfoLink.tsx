import type { CSSProperties } from 'react';
import { ArrowUpRight } from 'lucide-react';
import { SPMB_PATH } from '@/data/spmb';

/** Satu pintu pendaftaran di navbar portal (07 §4): halaman Informasi SPMB, di tab baru. */
export function SpmbInfoLink({ className, style }: { className: string; style?: CSSProperties }) {
    return (
        <a href={SPMB_PATH} target="_blank" rel="noopener noreferrer" className={`${className} gap-1.5`} style={style}>
            {/* Di layar sangat sempit hanya "SPMB" yang terlihat; pembaca layar tetap mendengar lengkap. */}
            <span><span className="max-[374px]:sr-only">Informasi</span> SPMB</span>
            <ArrowUpRight size={16} aria-hidden />
            <span className="sr-only">(membuka tab baru)</span>
        </a>
    );
}

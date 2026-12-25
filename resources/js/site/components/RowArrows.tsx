import { ChevronLeft, ChevronRight } from 'lucide-react';

const BUTTON = 'grid h-12 w-12 place-items-center rounded-full bg-white text-deep shadow-[0_8px_24px_-12px_rgba(9,40,52,.4)] transition-transform hover:-translate-y-0.5';

/** Tombol "sebelumnya" dan "berikutnya" untuk sebuah rel geser. */
export function RowArrows({ label, onMove, className = '' }: { label: string; onMove: (direction: 1 | -1) => void; className?: string }) {
    return (
        <div className={`flex gap-2 ${className}`}>
            <button type="button" aria-label={`${label} sebelumnya`} onClick={() => onMove(-1)} className={BUTTON}><ChevronLeft size={20} aria-hidden /></button>
            <button type="button" aria-label={`${label} berikutnya`} onClick={() => onMove(1)} className={BUTTON}><ChevronRight size={20} aria-hidden /></button>
        </div>
    );
}

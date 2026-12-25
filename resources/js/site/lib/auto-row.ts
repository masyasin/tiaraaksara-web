import { useEffect, useState, type KeyboardEvent, type RefObject } from 'react';
import { useDragScroll } from './drag';
import { reduced } from './reveal';

const STEP = 0.75;

/**
 * Rel horizontal yang bergeser sendiri: bisa diseret, digeser dengan tombol
 * panah, berhenti selagi disorot atau difokus, dan diam bila gerak dikurangi
 * (07 §6). `enabled` = relnya sedang dirender.
 */
export function useAutoRow(row: RefObject<HTMLDivElement | null>, { enabled, ms }: { enabled: boolean; ms: number }) {
    const [paused, setPaused] = useState(false);
    useDragScroll(row);

    const move = (direction: 1 | -1) => row.current?.scrollBy({ left: direction * row.current.clientWidth * STEP, behavior: 'smooth' });

    useEffect(() => {
        if (!enabled || paused || reduced()) return;
        const timer = setInterval(() => {
            const el = row.current;
            if (!el) return;
            const atEnd = el.scrollLeft + el.clientWidth >= el.scrollWidth - 8;
            el.scrollTo({ left: atEnd ? 0 : el.scrollLeft + el.clientWidth * STEP, behavior: 'smooth' });
        }, ms);
        return () => clearInterval(timer);
    }, [row, enabled, paused, ms]);

    return {
        move,
        /** Dipasang pada elemen rel. */
        rowProps: {
            tabIndex: 0,
            onKeyDown: (e: KeyboardEvent) => { if (e.key === 'ArrowRight') move(1); if (e.key === 'ArrowLeft') move(-1); },
            onPointerEnter: () => setPaused(true),
            onPointerLeave: () => setPaused(false),
            onFocusCapture: () => setPaused(true),
            onBlurCapture: () => setPaused(false),
        },
    };
}

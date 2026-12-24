import { useEffect, type RefObject } from 'react';
import { reduced } from './reveal';

/**
 * Menggeser rel horizontal dengan tetikus, lalu meluncur sebentar. Layar sentuh
 * dan pena dibiarkan memakai geser bawaan peramban.
 */
export const useDragScroll = (ref: RefObject<HTMLElement | null>) => {
    useEffect(() => {
        const row = ref.current;
        if (!row) return;
        let drag: { x: number; from: number; last: number; speed: number } | null = null;
        let frame = 0;

        const settle = () => { row.style.scrollSnapType = ''; };
        const down = (event: PointerEvent) => {
            if (event.pointerType !== 'mouse' || event.button !== 0) return;
            cancelAnimationFrame(frame);
            drag = { x: event.clientX, from: row.scrollLeft, last: event.clientX, speed: 0 };
            row.style.scrollSnapType = 'none';
        };
        const move = (event: PointerEvent) => {
            if (!drag) return;
            drag.speed = drag.last - event.clientX;
            drag.last = event.clientX;
            row.scrollLeft = drag.from - (event.clientX - drag.x);
        };
        const up = () => {
            if (!drag) return;
            let speed = reduced() ? 0 : drag.speed;
            drag = null;
            const glide = () => {
                if (Math.abs(speed) < 0.5) return settle();
                row.scrollLeft += speed;
                speed *= 0.93;
                frame = requestAnimationFrame(glide);
            };
            glide();
        };

        row.addEventListener('pointerdown', down);
        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', up);

        return () => {
            row.removeEventListener('pointerdown', down);
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', up);
            cancelAnimationFrame(frame);
        };
    }, [ref]);
};

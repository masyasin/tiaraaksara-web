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
        // Klik yang mengakhiri geseran tidak boleh membuka tautan di bawah kursor.
        let dragged = false;

        const settle = () => { row.style.scrollSnapType = ''; };
        const down = (event: PointerEvent) => {
            dragged = false;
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
            if (Math.abs(event.clientX - drag.x) > 5) dragged = true;
        };
        const click = (event: MouseEvent) => {
            // `detail` 0 = klik dari papan ketik, tidak pernah hasil geseran.
            if (!dragged || event.detail === 0) return;
            dragged = false;
            event.preventDefault();
            event.stopPropagation();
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
        row.addEventListener('click', click, true);
        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', up);

        return () => {
            row.removeEventListener('pointerdown', down);
            row.removeEventListener('click', click, true);
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', up);
            cancelAnimationFrame(frame);
        };
    }, [ref]);
};

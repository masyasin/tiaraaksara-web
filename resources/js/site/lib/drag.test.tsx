import { fireEvent, render, screen } from '@testing-library/react';
import { useRef } from 'react';
import { describe, expect, it } from 'vitest';
import { useDragScroll } from './drag';

function Row() {
    const ref = useRef<HTMLDivElement>(null);
    useDragScroll(ref);

    return <div ref={ref} aria-label="Rel"><a href="#kabar">Kabar</a></div>;
}

/** `false` = klik dibatalkan (tautan tidak dibuka). */
const clickOpens = () => fireEvent.click(screen.getByRole('link'), { detail: 1 });

const dragAcross = (row: HTMLElement) => {
    fireEvent.pointerDown(row, { pointerType: 'mouse', button: 0, clientX: 300 });
    fireEvent.pointerMove(window, { clientX: 180 });
    fireEvent.pointerUp(window);
};

const setup = () => {
    render(<Row />);
    const row = screen.getByLabelText('Rel');
    row.scrollLeft = 100;

    return row;
};

describe('useDragScroll', () => {
    it('tetikus: rel mengikuti geseran, snap dimatikan selama ditahan', () => {
        const row = setup();

        fireEvent.pointerDown(row, { pointerType: 'mouse', button: 0, clientX: 300 });
        fireEvent.pointerMove(window, { clientX: 260 });

        expect(row.scrollLeft).toBe(140);
        expect(row.style.scrollSnapType).toBe('none');
    });

    // Layar sentuh sudah punya geser bawaan; ditimpa justru membuatnya tersendat.
    it('sentuhan dibiarkan ke peramban', () => {
        const row = setup();

        fireEvent.pointerDown(row, { pointerType: 'touch', button: 0, clientX: 300 });
        fireEvent.pointerMove(window, { clientX: 260 });

        expect(row.scrollLeft).toBe(100);
    });

    it('setelah dilepas, gerakan tetikus tidak lagi menggeser', () => {
        const row = setup();

        fireEvent.pointerDown(row, { pointerType: 'mouse', button: 0, clientX: 300 });
        fireEvent.pointerUp(window);
        fireEvent.pointerMove(window, { clientX: 200 });

        expect(row.scrollLeft).toBe(100);
    });

    it('menggeser rel tidak ikut membuka tautan di bawah kursor', () => {
        dragAcross(setup());

        expect(clickOpens()).toBe(false);
    });

    it('klik biasa tetap membuka tautan', () => {
        const row = setup();

        fireEvent.pointerDown(row, { pointerType: 'mouse', button: 0, clientX: 300 });
        fireEvent.pointerMove(window, { clientX: 302 });
        fireEvent.pointerUp(window);

        expect(clickOpens()).toBe(true);
    });

    it('hanya klik hasil geseran yang ditahan, klik sesudahnya jalan lagi', () => {
        dragAcross(setup());
        clickOpens();

        expect(clickOpens()).toBe(true);
    });
});

import { fireEvent, render, screen } from '@testing-library/react';
import { useRef } from 'react';
import { describe, expect, it } from 'vitest';
import { useDragScroll } from './drag';

function Row() {
    const ref = useRef<HTMLDivElement>(null);
    useDragScroll(ref);

    return <div ref={ref} aria-label="Rel" />;
}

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
});

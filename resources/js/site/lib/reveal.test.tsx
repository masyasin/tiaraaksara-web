import { render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useReveal } from './reveal';

/**
 * Pengamat tiruan yang, seperti aslinya, melapor belakangan: semua `observe()`
 * terjadi dulu, baru satu laporan per target yang berbeda.
 */
class LangsungTerlihat {
    private readonly targets = new Set<Element>();
    constructor(private readonly callback: IntersectionObserverCallback) {}
    observe(target: Element) {
        if (this.targets.size === 0) queueMicrotask(() => this.lapor());
        this.targets.add(target);
    }
    private lapor() {
        this.callback([...this.targets].map((target) => ({ isIntersecting: true, target }) as IntersectionObserverEntry), this as unknown as IntersectionObserver);
    }
    unobserve() {}
    disconnect() {}
}

function Halaman() {
    useReveal('uji');

    return (
        <div data-testid="bingkai" className="reveal">
            <div data-testid="tirai" className="reveal-img" />
        </div>
    );
}

describe('useReveal', () => {
    const asli = window.IntersectionObserver;
    beforeEach(() => { window.IntersectionObserver = LangsungTerlihat as unknown as typeof IntersectionObserver; });
    afterEach(() => { window.IntersectionObserver = asli; vi.restoreAllMocks(); });

    // Foto halaman unit memakai `.reveal` di bingkai dan `.reveal-img` di dalamnya;
    // tirai diamati lewat bingkai, dan dulu bingkainya sendiri tidak pernah muncul.
    it('menampilkan bingkai dan tirai foto yang diamati lewat target yang sama', async () => {
        render(<Halaman />);

        await waitFor(() => expect(screen.getByTestId('tirai')).toHaveClass('is-in'));
        expect(screen.getByTestId('bingkai')).toHaveClass('is-in');
    });
});

import '@testing-library/jest-dom/vitest';
import { vi } from 'vitest';

// jsdom tidak mengimplementasikan matchMedia/IntersectionObserver — dipakai
// luas oleh komponen situs (tema, motion, reveal). Default aman: tidak ada
// preferensi media yang aktif; tes tema/reduced-motion menimpa per kasus.
if (!window.matchMedia) {
    window.matchMedia = vi.fn().mockImplementation((query: string) => ({
        matches: false,
        media: query,
        onchange: null,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
        addListener: vi.fn(),
        removeListener: vi.fn(),
        dispatchEvent: vi.fn(),
    }));
}

class MockIntersectionObserver implements IntersectionObserver {
    readonly root: Element | Document | null = null;
    readonly rootMargin: string = '';
    readonly thresholds: ReadonlyArray<number> = [];
    observe = vi.fn();
    unobserve = vi.fn();
    disconnect = vi.fn();
    takeRecords = (): IntersectionObserverEntry[] => [];
}

window.IntersectionObserver = MockIntersectionObserver as unknown as typeof IntersectionObserver;

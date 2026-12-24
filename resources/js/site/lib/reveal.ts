import { useEffect, useRef, type RefObject } from 'react';

export const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Reveal `.reveal` elements once as they scroll into view (CSS transitions, so never on first paint above the fold twice). */
export const useReveal = (key: string) => {
    useEffect(() => {
        const els = [...document.querySelectorAll<HTMLElement>('.reveal:not(.is-in), .reveal-img:not(.is-in), .reveal-words:not(.is-in), .draw-line:not(.is-in)')];
        if (!('IntersectionObserver' in window)) {
            els.forEach((e) => e.classList.add('is-in'));
            return;
        }
        // A clipped element (curtain photos) never reports as visible, so watch its parent instead.
        // Satu target bisa mewakili dua elemen: bingkai `.reveal` dan tirai di dalamnya.
        const targetsOf = new Map<Element, HTMLElement[]>();
        const io = new IntersectionObserver(
            (entries) => {
                for (const en of entries) {
                    if (en.isIntersecting) {
                        targetsOf.get(en.target)?.forEach((el) => el.classList.add('is-in'));
                        io.unobserve(en.target);
                    }
                }
            },
            { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
        );
        els.forEach((e) => {
            const watch = e.classList.contains('reveal-img') && e.parentElement ? e.parentElement : e;
            targetsOf.set(watch, [...(targetsOf.get(watch) ?? []), e]);
            io.observe(watch);
        });
        return () => io.disconnect();
    }, [key]);
};

/** Gentle scroll parallax for `[data-speed]` elements. */
export const useParallax = (key: string) => {
    useEffect(() => {
        if (reduced()) return;
        const els = [...document.querySelectorAll<HTMLElement>('[data-speed]')];
        let raf = 0;
        const tick = () => {
            raf = 0;
            const y = window.scrollY;
            for (const el of els) {
                const s = Number(el.dataset.speed) || 0;
                el.style.transform = `translate3d(0, ${(y * s).toFixed(1)}px, 0)`;
            }
        };
        const onScroll = () => {
            if (!raf) raf = requestAnimationFrame(tick);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        tick();
        return () => {
            window.removeEventListener('scroll', onScroll);
            cancelAnimationFrame(raf);
        };
    }, [key]);
};

/**
 * Scroll-progress bar at the top of the page. Membuat & mengembalikan
 * ref sendiri (bukan menerimanya sebagai argumen) — aturan ESLint
 * `react-hooks/immutability` menolak mutasi `.current.style` lewat ref yang
 * dimiliki pemanggil.
 */
export const useScrollProgress = (): RefObject<HTMLDivElement | null> => {
    const el = useRef<HTMLDivElement>(null);

    useEffect(() => {
        let raf = 0;
        const tick = () => {
            raf = 0;
            const h = document.documentElement.scrollHeight - window.innerHeight;
            const node = el.current;
            if (node) node.style.transform = `scaleX(${h > 0 ? Math.min(1, window.scrollY / h) : 0})`;
        };
        const on = () => {
            if (!raf) raf = requestAnimationFrame(tick);
        };
        window.addEventListener('scroll', on, { passive: true });
        window.addEventListener('resize', on);
        tick();
        return () => {
            window.removeEventListener('scroll', on);
            window.removeEventListener('resize', on);
            cancelAnimationFrame(raf);
        };
    }, []);

    return el;
};

import { Fragment, useEffect, useRef, useState, type CSSProperties, type PointerEvent as RPointerEvent } from 'react';

/** Delay token for the one-shot `.enter` animation (milliseconds). */
export const at = (ms: number) => ({ '--d': ms }) as CSSProperties;

/** Title words enter one by one, ~80ms apart. Screen readers get the whole sentence. */
export function Words({ text, start = 0, step = 80 }: { text: string; start?: number; step?: number }) {
    const words = text.split(' ');
    return (
        <>
            <span className="sr-only">{text}</span>
            <span aria-hidden>
                {words.map((w, i) => (
                    <Fragment key={i}>
                        <span className="word enter" style={at(start + i * step)}>
                            {w}
                        </span>
                        {i < words.length - 1 && ' '}
                    </Fragment>
                ))}
            </span>
        </>
    );
}

/** Timing of the hero sequence, shared by the portal and unit pages. */
export const heroTiming = (wordCount: number, start = 80) => {
    const afterTitle = start + wordCount * 80 + 60;
    return { title: start, body: afterTitle, actions: afterTitle + 100, extra: afterTitle + 200 };
};

const prefersReduced = () => typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Section title that rises word by word when it scrolls into view. */
export function RevealWords({ text }: { text: string }) {
    const words = text.split(' ');
    return (
        <>
            <span className="sr-only">{text}</span>
            <span aria-hidden>
                {words.map((w, i) => (
                    <Fragment key={i}>
                        <span className="rw" style={{ '--w': i } as CSSProperties}>
                            {w}
                        </span>
                        {i < words.length - 1 && ' '}
                    </Fragment>
                ))}
            </span>
        </>
    );
}

/** Number that counts up once it is visible. */
export function Counter({ to, suffix = '', duration = 1600, className = '' }: { to: number; suffix?: string; duration?: number; className?: string }) {
    const ref = useRef<HTMLSpanElement>(null);
    const [n, setN] = useState(0);
    useEffect(() => {
        const el = ref.current;
        if (!el || !('IntersectionObserver' in window)) {
            setN(to);
            return;
        }
        let raf = 0;
        const io = new IntersectionObserver(
            (entries) => {
                const en = entries[0];
                if (!en?.isIntersecting) return;
                io.disconnect();
                const t0 = performance.now();
                const step = (t: number) => {
                    const p = Math.min(1, (t - t0) / duration);
                    setN(Math.round(to * (1 - Math.pow(1 - p, 3))));
                    if (p < 1) raf = requestAnimationFrame(step);
                };
                raf = requestAnimationFrame(step);
            },
            { threshold: 0.25 },
        );
        io.observe(el);
        return () => {
            io.disconnect();
            cancelAnimationFrame(raf);
        };
    }, [to, duration]);
    return (
        <span ref={ref} className={`tabular-nums ${className}`}>
            {n.toLocaleString('id-ID')}
            {suffix}
        </span>
    );
}

/** Gentle 3D tilt that follows a fine pointer; returns props for the card. */
export const useTilt = (max = 6) => {
    const ref = useRef<HTMLElement>(null);
    const fine = typeof window !== 'undefined' && window.matchMedia('(hover: hover) and (pointer: fine)').matches && !prefersReduced();
    const onPointerMove = (e: RPointerEvent<HTMLElement>) => {
        if (!fine) return;
        const el = e.currentTarget;
        const r = el.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5;
        const y = (e.clientY - r.top) / r.height - 0.5;
        el.classList.add('is-tilting');
        el.style.setProperty('--ry', `${(x * max * 2).toFixed(2)}deg`);
        el.style.setProperty('--rx', `${(-y * max * 2).toFixed(2)}deg`);
        el.style.setProperty('--ty', '-6px');
    };
    const onPointerLeave = (e: RPointerEvent<HTMLElement>) => {
        const el = e.currentTarget;
        el.classList.remove('is-tilting');
        el.style.setProperty('--rx', '0deg');
        el.style.setProperty('--ry', '0deg');
        el.style.setProperty('--ty', '0px');
    };
    return { ref, onPointerMove, onPointerLeave };
};

/**
 * Animasi berbasis `motion` (ADR-007). Isi di atas lipatan tetap dianimasikan
 * CSS agar terlihat tanpa menunggu pustaka; komponen di sini untuk kemunculan
 * berurutan saat digulir.
 */
import { LazyMotion, MotionConfig, stagger } from 'motion/react';
import * as m from 'motion/react-m';
import type { ComponentProps, CSSProperties, ReactNode } from 'react';

type Loader = Extract<ComponentProps<typeof LazyMotion>['features'], () => unknown>;

const loadFeatures: Loader = () => import('@/lib/motion-features').then((module) => module.default);

export function MotionRoot({ children, load = loadFeatures }: { children: ReactNode; load?: Loader }) {
    // CSP situs: gaya yang disisipkan pustaka harus membawa nonce halaman.
    const nonce = typeof document === 'undefined' ? undefined : document.querySelector<HTMLScriptElement>('script[nonce]')?.nonce;

    return (
        <MotionConfig reducedMotion="user" nonce={nonce}>
            <LazyMotion
                strict
                features={() => load().catch((error: unknown) => {
                    // Tanpa pustaka, `opacity: 0` awal tidak pernah dilepas: CSS memaksa isi terlihat.
                    document.documentElement.classList.add('motion-off');
                    throw error;
                })}
            >
                {children}
            </LazyMotion>
        </MotionConfig>
    );
}

const EASE = [0.2, 0.7, 0.2, 1] as const;
const TAGS = { div: m.div, ul: m.ul, li: m.li, dl: m.dl } as const;

type Props = { as?: keyof typeof TAGS; className?: string; style?: CSSProperties; children: ReactNode };

/** Wadah yang memunculkan `Rise` di dalamnya satu per satu saat masuk layar, sekali saja. */
export function Stagger({ as = 'div', gap = 0.09, ...props }: Props & { gap?: number }) {
    const Tag = TAGS[as] as typeof m.div;

    return <Tag data-motion initial="hidden" whileInView="show" viewport={{ once: true, amount: 0.15 }} variants={{ hidden: {}, show: { transition: { delayChildren: stagger(gap) } } }} {...props} />;
}

export function Rise({ as = 'div', ...props }: Props) {
    const Tag = TAGS[as] as typeof m.div;

    return <Tag data-motion variants={{ hidden: { opacity: 0, y: 40 }, show: { opacity: 1, y: 0, transition: { duration: 0.8, ease: EASE } } }} {...props} />;
}

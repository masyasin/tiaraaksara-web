import { useEffect } from 'react';
import { unitById } from '@/data/units';
import { resolveView } from '@/lib/routing';
import { useParallax, useReveal } from '@/lib/reveal';
import { Portal } from '@/pages/Portal';
import { UnitPage } from '@/pages/UnitPage';
import { ScrollProgress } from '@/components/layout';

/**
 * Setiap unit sudah punya subdomain asli (T-005) — pandangan halaman
 * ditentukan sekali dari hostname saat render pertama, bukan hash yang bisa
 * berubah (prototipe adalah SPA pratinjau, situs ini bukan).
 */
export default function App() {
    const view = resolveView();
    useEffect(() => {
        document.title = view === 'portal' ? 'Tiara Aksara' : unitById[view].name;
    }, [view]);
    useReveal(view);
    useParallax(view);
    return (
        <>
            <ScrollProgress />
            {view === 'portal' ? <Portal /> : <UnitPage u={unitById[view]} />}
        </>
    );
}

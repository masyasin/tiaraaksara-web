import type { ReactNode } from 'react';
import { site } from '@/data/site';
import { unitById } from '@/data/units';
import { newsNav } from '@/lib/pages';
import type { View } from '@/lib/routing';
import { Footer, Navbar, ThemeScope } from './layout';

/** Kerangka halaman berita, memakai warna dan identitas host yang dibuka. */
export function NewsShell({ view, children }: { view: View; children: ReactNode }) {
    const u = view === 'portal' ? undefined : unitById[view];
    const theme = u?.theme ?? site.portalTheme;

    return (
        <ThemeScope theme={theme} unit={u}>
            <Navbar links={newsNav(view)} view={view} current="berita" title={u?.name} sub={u?.full} />
            <main>{children}</main>
            <Footer theme={theme} view={view} />
        </ThemeScope>
    );
}

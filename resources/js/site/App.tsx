import { useEffect } from 'react';
import { site } from '@/data/site';
import { unitById } from '@/data/units';
import { isSpmbPage, resolveView } from '@/lib/routing';
import { useParallax, useReveal } from '@/lib/reveal';
import { NewsIndex } from '@/pages/NewsIndex';
import { NewsShow } from '@/pages/NewsShow';
import { Portal } from '@/pages/Portal';
import { SpmbPage } from '@/pages/SpmbPage';
import { UnitPage } from '@/pages/UnitPage';
import { ScrollProgress } from '@/components/layout';
import { MotionRoot } from '@/components/motion-root';

/**
 * Setiap unit sudah punya subdomain asli (T-005) — pandangan halaman
 * ditentukan sekali dari hostname saat render pertama, bukan hash yang bisa
 * berubah (prototipe adalah SPA pratinjau, situs ini bukan).
 *
 * `<title>` TIDAK diatur di sini (dihapus T-026): judul kini dirender
 * server oleh `MetaBuilder`/`site.blade.php` (FR-005) sebelum React
 * mount — menimpanya di sini lewat `document.title` akan membungkam
 * judul SEO yang benar dengan versi singkat yang tidak lengkap.
 */
export default function App() {
    const view = resolveView();
    // Halaman berita dikenali dari datanya, bukan dari alamat: server yang menentukan isinya.
    const news = window.__PAGE_DATA__?.newsPage;

    const page = () => {
        if (news?.view === 'index') return <NewsIndex view={view} data={news} />;
        if (news?.view === 'show') return <NewsShow view={view} post={news.post} related={news.related} />;
        if (view !== 'portal') return <UnitPage u={unitById[view]} />;

        return isSpmbPage() ? <SpmbPage /> : <Portal />;
    };
    useReveal(view);
    useParallax(view);
    // Isi dirender sesudah dokumen dimuat, jadi `#bagian` dari alamat (mis. hasil
    // pencarian ke subdomain lain) harus digulir ulang di sini.
    useEffect(() => {
        const id = window.location.hash.slice(1);
        if (id) document.getElementById(id)?.scrollIntoView();
    }, []);
    return (
        <MotionRoot>
            <ScrollProgress theme={view === 'portal' ? site.portalTheme : unitById[view].theme} />
            {page()}
        </MotionRoot>
    );
}

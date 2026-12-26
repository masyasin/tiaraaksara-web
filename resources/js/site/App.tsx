import { Suspense, lazy, useEffect } from 'react';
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

// Halaman konten dimuat terpisah agar beranda tidak ikut membawanya (rancangan §8).
const ContentPage = lazy(() => import('@/pages/ContentPage'));

/**
 * Setiap jenjang punya alamat sendiri di domain utama (`/sd`, ADR-009) —
 * pandangan halaman ditentukan sekali dari alamatnya saat render pertama,
 * bukan hash yang bisa berubah (prototipe adalah SPA pratinjau, situs ini bukan).
 *
 * `<title>` TIDAK diatur di sini (dihapus T-026): judul kini dirender
 * server oleh `MetaBuilder`/`site.blade.php` (FR-005) sebelum React
 * mount — menimpanya di sini lewat `document.title` akan membungkam
 * judul SEO yang benar dengan versi singkat yang tidak lengkap.
 */
export default function App() {
    const view = resolveView();
    // Halaman berita dan konten dikenali dari datanya, bukan dari alamat: server yang menentukan isinya.
    const { newsPage: news, page: content, preview } = window.__PAGE_DATA__ ?? {};
    // Pratinjau revisi jenjang dibuka di `/pratinjau`, jadi jenjangnya dibaca dari datanya.
    const unit = content?.view === 'unit' ? content.unit : view === 'portal' ? null : view;

    const page = () => {
        if (content && content.view !== 'unit') {
            return (
                <Suspense fallback={<div className="min-h-screen" />}>
                    <ContentPage page={content} />
                </Suspense>
            );
        }
        if (news?.view === 'index') return <NewsIndex view={view} data={news} />;
        if (news?.view === 'show') return <NewsShow view={view} post={news.post} related={news.related} latest={news.latest} />;
        if (unit) return <UnitPage u={unitById[unit]} extra={content?.view === 'unit' ? content : undefined} />;

        return isSpmbPage() ? <SpmbPage /> : <Portal />;
    };
    // Halaman yang dimuat belakangan memanggil `useReveal` sendiri (lihat ContentPage).
    useReveal(view);
    useParallax(view);
    // Isi dirender sesudah dokumen dimuat, jadi `#bagian` dari alamat (mis. hasil
    // pencarian ke jenjang lain) harus digulir ulang di sini.
    useEffect(() => {
        const id = window.location.hash.slice(1);
        if (id) document.getElementById(id)?.scrollIntoView();
    }, []);
    return (
        <MotionRoot>
            <ScrollProgress theme={unit ? unitById[unit].theme : site.portalTheme} />
            {page()}
            {preview && <p role="status" className="fixed bottom-4 left-4 z-50 rounded-full bg-night px-4 py-2 text-[13px] font-semibold text-white shadow-lg">Pratinjau — belum terbit</p>}
        </MotionRoot>
    );
}

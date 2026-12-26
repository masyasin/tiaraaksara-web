import { ChevronLeft, ChevronRight } from 'lucide-react';
import { NewsCardLink } from '@/components/NewsCardLink';
import { NewsShell } from '@/components/NewsShell';
import { at } from '@/components/motion';
import { unitById, units } from '@/data/units';
import { newsPath } from '@/lib/news';
import { hrefFor, type View } from '@/lib/routing';
import type { NewsPage, UnitId } from '@/types/page-data';

type IndexData = Extract<NewsPage, { view: 'index' }>;

/** Chip saringan (07 §3.3); hanya di portal, halaman jenjang sudah satu jenjang. */
function UnitFilter({ active }: { active: UnitId | null }) {
    const chips = [{ id: null, label: 'Semua' }, ...units.map((u) => ({ id: u.id, label: u.short }))];

    return (
        <nav aria-label="Saring berita per jenjang" className="mt-7 flex flex-wrap gap-2.5">
            {chips.map((c) => (
                <a key={c.label} href={newsPath(c.id, 1)} aria-current={c.id === active ? 'page' : undefined} className={`btn !min-h-[44px] !px-5 text-[14px] ${c.id === active ? 'btn-primary' : 'btn-line'}`}>
                    {c.label}
                </a>
            ))}
        </nav>
    );
}

export function NewsIndex({ view, data }: { view: View; data: IndexData }) {
    const { posts, meta, filter } = data;
    const unit = filter.unit ? unitById[filter.unit] : undefined;
    // Di halaman jenjang saringan sudah melekat pada alamatnya (`/sd/berita`).
    const pathUnit = view === 'portal' ? filter.unit : null;
    const allNews = view === 'portal' ? newsPath(null, 1) : `${hrefFor('portal')}berita`;

    return (
        <NewsShell view={view}>
            <section className="wrap pb-10 pt-10 md:pt-16">
                <h1 className="h-display text-[clamp(36px,5vw,56px)] text-head">{unit ? `Berita ${unit.short}` : 'Berita'}</h1>
                <p className="lead mt-4 max-w-[58ch] text-ink/70">Kabar dan kegiatan terbaru {unit?.name ?? 'Tiara Aksara'}.</p>
                {view === 'portal' ? (
                    <UnitFilter active={filter.unit} />
                ) : (
                    <p className="mt-4">
                        <a href={allNews} className="inline-flex min-h-[44px] items-center text-[15px] font-semibold text-head underline decoration-brand underline-offset-4">Lihat berita semua jenjang</a>
                    </p>
                )}
            </section>

            <section className="wrap pb-20" aria-label="Daftar berita">
                {posts.length === 0 ? (
                    <div className="rounded-3xl bg-soft p-8 text-center">
                        <p className="text-ink/75">{unit ? 'Belum ada berita untuk unit ini.' : 'Belum ada berita.'}</p>
                        {unit && <a href={allNews} className="btn btn-line mt-5">Lihat berita semua unit</a>}
                    </div>
                ) : (
                    <ul className="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                        {posts.map((post, i) => (
                            <li key={post.slug} className="reveal" style={at((i % 3) * 80)}>
                                <NewsCardLink {...post} level="h2" />
                            </li>
                        ))}
                    </ul>
                )}

                {meta.lastPage > 1 && (
                    <nav aria-label="Halaman berita" className="mt-14 flex flex-wrap items-center justify-center gap-3">
                        {meta.page > 1 && (
                            <a href={newsPath(pathUnit, meta.page - 1)} rel="prev" className="btn btn-line gap-2"><ChevronLeft size={18} aria-hidden />Lebih baru</a>
                        )}
                        <span className="px-2 text-[14px] tabular-nums text-ink/70">Halaman {meta.page} dari {meta.lastPage}</span>
                        {meta.page < meta.lastPage && (
                            <a href={newsPath(pathUnit, meta.page + 1)} rel="next" className="btn btn-line gap-2">Lebih lama<ChevronRight size={18} aria-hidden /></a>
                        )}
                    </nav>
                )}
            </section>
        </NewsShell>
    );
}

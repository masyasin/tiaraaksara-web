import { useRef } from 'react';
import { site } from '@/data/site';
import { unitById } from '@/data/units';
import { useAutoRow } from '@/lib/auto-row';
import { judul } from '@/lib/judul';
import { postPath } from '@/lib/news';
import type { NewsTeaser } from '@/types/page-data';
import { UnitTag } from './NewsCardLink';
import { RowArrows } from './RowArrows';
import { Photo } from './Photo';

const AUTOPLAY_MS = 4000;

/** Berita terbaru dalam rel yang bergeser sendiri: satu kartu di ponsel, tiga di layar lebar. */
export function NewsCarousel({ news }: { news: NewsTeaser[] }) {
    const row = useRef<HTMLDivElement>(null);
    const { move, rowProps } = useAutoRow(row, { enabled: news.length > 1, ms: AUTOPLAY_MS });

    return (
        <div className="reveal">
            <div ref={row} className="snap-x-row drag-row items-stretch" aria-label="Daftar berita terbaru" role="group" {...rowProps}>
                {news.map((n) => {
                    const theme = (n.unit ? unitById[n.unit]?.theme : undefined) ?? site.portalTheme;

                    return (
                        <a key={n.slug} href={postPath(n.slug)} className="group flex w-[82%] flex-none flex-col sm:w-[calc((100%-20px)/2)] lg:w-[calc((100%-40px)/3)]">
                            {/* `min-h-0`: tanpanya foto 4:3 mendorong bingkai melewati rasio, jadi tinggi kartu tak seragam. */}
                            <Photo image={n.image} sizes="(min-width: 1024px) 380px, (min-width: 640px) 45vw, 80vw" alt={n.t} theme={theme} shape="soft" className="aspect-[16/11] min-h-0 w-full" />
                            <h3 className="mt-4 line-clamp-3 font-display text-[19px] font-bold leading-snug text-head decoration-brand underline-offset-4 group-hover:underline sm:text-[21px]">{judul(n.t)}</h3>
                            <p className="mb-3 mt-2 line-clamp-2 text-[15px] text-ink/70">{n.d}</p>
                            <span className="mt-auto"><UnitTag unit={n.unit} /></span>
                        </a>
                    );
                })}
            </div>
            {news.length > 1 && <RowArrows label="Berita" onMove={move} className="mt-6 justify-center" />}
        </div>
    );
}

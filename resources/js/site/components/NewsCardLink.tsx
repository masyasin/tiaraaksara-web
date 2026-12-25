import { site } from '@/data/site';
import { unitById } from '@/data/units';
import { judul } from '@/lib/judul';
import { postPath } from '@/lib/news';
import type { ResponsiveImage, UnitId } from '@/types/page-data';
import { Photo } from './Photo';
import { themeVars } from './layout';

/** Label jenjang (atau yayasan) dengan warnanya sendiri, terbaca di tema terang dan gelap. */
export function UnitTag({ unit }: { unit: UnitId | null }) {
    const u = unit ? unitById[unit] : undefined;

    return (
        // `--cta` memakai accentText TKIT demi kontras teks kecil (07 §2.3); tema gelap memakai `--tint`.
        <span className="theme-scope flex items-center gap-2 text-[14px] font-semibold text-[rgb(var(--cta))] dark:text-tint" style={themeVars(u?.theme ?? site.portalTheme)}>
            <span aria-hidden className="h-2 w-2 flex-none rounded-full bg-current" />
            {u?.name ?? 'Yayasan'}
        </span>
    );
}

/** Kartu berita yang seluruhnya menuju halaman detail. */
export function NewsCardLink({ slug, title, unit, image, dateLabel, publishedAt, level: Heading = 'h3' }: {
    slug: string;
    title: string;
    unit: UnitId | null;
    image: ResponsiveImage | null;
    dateLabel?: string;
    publishedAt?: string;
    level?: 'h2' | 'h3';
}) {
    const theme = (unit ? unitById[unit]?.theme : undefined) ?? site.portalTheme;

    return (
        <a href={postPath(slug)} className="group block">
            <Photo image={image} sizes="(min-width: 768px) 400px, 90vw" alt={title} theme={theme} className="aspect-[16/11] w-full" />
            <Heading className="mt-4 font-display text-[20px] font-bold leading-snug text-head decoration-brand underline-offset-4 group-hover:underline">{judul(title)}</Heading>
            <span className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                <UnitTag unit={unit} />
                {dateLabel && <time dateTime={publishedAt} className="text-[14px] text-ink/70">{dateLabel}</time>}
            </span>
        </a>
    );
}

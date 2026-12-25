import { ChevronLeft } from 'lucide-react';
import { NewsCardLink, UnitTag } from '@/components/NewsCardLink';
import { NewsShell } from '@/components/NewsShell';
import { Photo } from '@/components/Photo';
import { SafeHtml } from '@/components/SafeHtml';
import { at } from '@/components/motion';
import { site } from '@/data/site';
import { unitById } from '@/data/units';
import { judul } from '@/lib/judul';
import { newsPath } from '@/lib/news';
import { hrefFor, type View } from '@/lib/routing';
import type { NewsArticle, NewsCard } from '@/types/page-data';

/** Gaya isi berita: preflight Tailwind menghapus gaya bawaan judul, daftar, dan kutipan. */
const PROSE = [
    'break-words text-[17px] leading-[1.8] text-ink/85 [&>*+*]:mt-5',
    '[&_h2]:mt-10 [&_h2]:text-[26px] [&_h2]:font-bold [&_h2]:leading-snug [&_h2]:text-head',
    '[&_h3]:mt-8 [&_h3]:text-[21px] [&_h3]:font-bold [&_h3]:leading-snug [&_h3]:text-head [&_h4]:font-semibold [&_h4]:text-head',
    '[&_ul]:list-disc [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:pl-6 [&_li]:mt-1.5',
    '[&_a]:text-head [&_a]:underline [&_a]:decoration-brand [&_a]:underline-offset-4',
    '[&_blockquote]:border-l-4 [&_blockquote]:border-brand/40 [&_blockquote]:pl-5 [&_blockquote]:text-ink/70',
    '[&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-2xl [&_hr]:border-line',
].join(' ');

export function NewsShow({ view, post, related }: { view: View; post: NewsArticle; related: NewsCard[] }) {
    const theme = (post.unit ? unitById[post.unit]?.theme : undefined) ?? site.portalTheme;

    return (
        <NewsShell view={view}>
            <article className="wrap !max-w-[880px] pb-16 pt-8 md:pt-12">
                <a href={newsPath(null, 1)} className="inline-flex min-h-[44px] items-center gap-1 text-[15px] font-semibold text-tint">
                    <ChevronLeft size={18} aria-hidden />Semua berita
                </a>
                <h1 className="h-display mt-4 break-words text-[clamp(30px,4.4vw,48px)] text-head">{judul(post.title)}</h1>
                <p className="mt-4 text-[14px] text-ink/60"><time dateTime={post.publishedAt}>{post.dateLabel}</time></p>
                {post.units.length === 0 ? (
                    <p className="mt-3"><UnitTag unit={null} /></p>
                ) : (
                    <ul aria-label="Jenjang terkait" className="mt-4 flex flex-wrap gap-2.5">
                        {post.units.map((id) => (
                            <li key={id}>
                                {/* Saringan per jenjang hanya ada di portal; di subdomain menuju daftar jenjangnya. */}
                                <a href={view === 'portal' ? newsPath(id, 1) : `${hrefFor(id)}berita`} className="chip !min-h-[44px] font-semibold">{unitById[id]?.short ?? id}</a>
                            </li>
                        ))}
                    </ul>
                )}
                {post.image && <Photo image={post.image} sizes="(min-width: 920px) 820px, 90vw" alt={post.title} theme={theme} className="mt-8 aspect-[16/10] w-full" eager />}
                <SafeHtml html={post.html} className={`mt-9 ${PROSE}`} />
            </article>

            {related.length > 0 && (
                <section className="band bg-soft" aria-labelledby="berita-lain">
                    <div className="wrap">
                        <h2 id="berita-lain" className="reveal font-display text-[28px] text-head">Berita Lainnya</h2>
                        <ul className="mt-8 grid gap-x-6 gap-y-10 md:grid-cols-3">
                            {related.map((item, i) => (
                                <li key={item.slug} className="reveal" style={at(i * 80)}>
                                    <NewsCardLink {...item} />
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>
            )}
        </NewsShell>
    );
}

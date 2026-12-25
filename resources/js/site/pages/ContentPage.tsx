/**
 * Halaman domain utama selain beranda, SPMB, dan berita (rancangan §5.2).
 * Dimuat terpisah (§8). Isinya seluruhnya dari `page` yang dikirim server.
 */
import { useMemo, type ReactNode } from 'react';
import { ChevronLeft, ExternalLink } from 'lucide-react';
import { AchievementCard, EventRow, MediaImage, PersonCard, PhotoGrid, unitLabel } from '@/components/cards';
import { Footer, Navbar, ThemeScope } from '@/components/layout';
import { at } from '@/components/motion';
import { Star } from '@/components/ornaments';
import { ProfileSections, TableOfContents } from '@/components/ProfileSections';
import { SafeHtml } from '@/components/SafeHtml';
import { site } from '@/data/site';
import { judul } from '@/lib/judul';
import { contentNav } from '@/lib/pages';
import { bagiBagian } from '@/lib/profil';
import { PROSE } from '@/lib/prose';
import { useReveal } from '@/lib/reveal';
import { paragraphs } from '@/lib/sections';
import type { FacilityCard, SubPage, UnitExtra } from '@/types/page-data';

type ContentData = Exclude<SubPage, UnitExtra>;
type Of<V extends ContentData['view']> = Extract<ContentData, { view: V }>;

const T = site.portalTheme;

const NARROW = 'wrap !max-w-[880px]';

function Header({ title, lead, meta, back, width = 'wrap' }: { title: string; lead?: string; meta?: string; back?: { href: string; label: string }; width?: string }) {
    return (
        <header className={`${width} pb-8 pt-8 md:pt-14`}>
            {back && (
                <a href={back.href} className="inline-flex min-h-[44px] items-center gap-1 text-[15px] font-semibold text-tint">
                    <ChevronLeft size={18} aria-hidden />{back.label}
                </a>
            )}
            <h1 className="h-display break-words text-[clamp(30px,5vw,56px)] text-head">{judul(title)}</h1>
            {meta && <p className="mt-3 text-[14px] text-ink/70">{meta}</p>}
            {lead && <p className="lead mt-4 max-w-[58ch] text-ink/70">{lead}</p>}
        </header>
    );
}

function Empty({ children }: { children: ReactNode }) {
    return <p className="rounded-3xl bg-soft p-8 text-center text-ink/75">{children}</p>;
}

const JUDUL_GURU = 'Guru dan Staf Yayasan';

/** Flex, bukan grid: baris terakhir yang tidak penuh tetap di tengah. */
function Staff({ people }: { people: Of<'profile'>['staff'] }) {
    if (people.length === 0) return null;

    return (
        <section id="guru" className="band bg-soft" aria-labelledby="judul-guru">
            <div className="wrap">
                <h2 id="judul-guru" className="h-section text-center text-head">{JUDUL_GURU}</h2>
                <ul className="mt-9 flex flex-wrap justify-center gap-x-4 gap-y-10 sm:gap-x-6">
                    {people.map((person) => (
                        <li key={person.name} className="reveal w-[calc(50%-8px)] sm:w-[184px]"><PersonCard person={person} /></li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

function TextPage({ page }: { page: Of<'text'> | Of<'profile'> }) {
    const { pembuka, bagian } = useMemo(() => bagiBagian(page.html), [page.html]);
    const staff = page.view === 'profile' ? page.staff : [];
    const berbagian = page.view === 'profile' && bagian.length >= 2;
    const width = berbagian ? 'wrap !max-w-[1160px]' : NARROW;
    /* Rasio asli: gambar halaman sering berupa poster bertulisan, jangan dipotong. */
    const image = page.image && <MediaImage image={page.image} sizes="(min-width: 920px) 832px, 90vw" className="mb-9 h-auto w-full rounded-[28px]" />;

    return (
        <>
            <article className="pb-16">
                <Header title={page.title} lead={page.lead} width={width} />
                {berbagian ? (
                    <div className={`${width} lg:grid lg:grid-cols-[220px_minmax(0,1fr)] lg:gap-14`}>
                        <TableOfContents items={staff.length > 0 ? [...bagian, { id: 'guru', judul: JUDUL_GURU }] : bagian} />
                        <div className="min-w-0">
                            {image}
                            {pembuka && <SafeHtml html={pembuka} className={`mb-10 ${PROSE}`} />}
                            <ProfileSections bagian={bagian} />
                        </div>
                    </div>
                ) : (
                    <div className={width}>
                        {image}
                        <SafeHtml html={page.html} className={PROSE} />
                    </div>
                )}
            </article>

            <Staff people={staff} />
        </>
    );
}

function UnitChips({ units }: { units: FacilityCard['units'] }) {
    if (units.length === 0) return null;

    return (
        <p className="flex flex-wrap gap-2">
            {units.map((id) => <span key={id} className="chip !min-h-[30px] !px-3 text-[13px]">{unitLabel(id)}</span>)}
        </p>
    );
}

function Facilities({ page }: { page: Of<'facilities'> }) {
    return (
        <>
            <Header title="Fasilitas" />
            <div className="wrap pb-20">
                {page.items.length === 0 ? <Empty>Belum ada fasilitas yang ditampilkan.</Empty> : (
                    <ul className="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                        {page.items.map((item, i) => (
                            <li key={item.slug} className="reveal" style={at((i % 3) * 80)}>
                                <a href={`/fasilitas/${item.slug}`} className="group block">
                                    <span className="block aspect-[4/3] overflow-hidden rounded-[28px] bg-soft">
                                        {item.image
                                            ? <MediaImage image={item.image} sizes="(min-width: 1024px) 400px, (min-width: 640px) 45vw, 90vw" className="h-full w-full object-cover" />
                                            : <span aria-hidden className="grid h-full place-items-center text-tint"><Star size={30} /></span>}
                                    </span>
                                    <h2 className="mt-4 font-display text-[21px] font-bold leading-snug text-head decoration-brand underline-offset-4 group-hover:underline">{judul(item.name)}</h2>
                                </a>
                                {item.description && <p className="mt-2 line-clamp-3 text-[15px] text-ink/70">{item.description}</p>}
                                <div className="mt-3"><UnitChips units={item.units} /></div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

function Facility({ page }: { page: Of<'facility'> }) {
    return (
        <>
            <Header title={page.name} back={{ href: '/fasilitas', label: 'Semua fasilitas' }} />
            <div className="wrap pb-20">
                <UnitChips units={page.units} />
                {page.image && <MediaImage image={page.image} sizes="(min-width: 1248px) 1200px, 92vw" className="mt-6 aspect-[16/9] w-full rounded-[28px] object-cover" />}
                {paragraphs(page.description).map((p) => <p key={p} className="lead mt-6 max-w-[65ch] text-ink/75">{p}</p>)}
                {page.gallery.length > 0 && (
                    <div className="mt-10">
                        <PhotoGrid photos={page.gallery.map((image) => ({ image }))} />
                    </div>
                )}
            </div>
        </>
    );
}

function Achievements({ page }: { page: Of<'achievements'> }) {
    return (
        <>
            <Header title="Prestasi" />
            <div className="wrap pb-20">
                {page.items.length === 0 ? <Empty>Belum ada prestasi yang ditampilkan.</Empty> : (
                    <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {page.items.map((item, i) => (
                            <li key={i} className="reveal" style={at((i % 3) * 80)}><AchievementCard item={item} level="h2" /></li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

const albumMeta = (album: { category: string; dateLabel: string; unit: Of<'album'>['unit'] }, extra = ''): string =>
    [unitLabel(album.unit), album.category, album.dateLabel, extra].filter(Boolean).join(' · ');

function Albums({ page }: { page: Of<'albums'> }) {
    return (
        <>
            <Header title="Galeri" />
            <div className="wrap pb-20">
                {page.items.length === 0 ? <Empty>Belum ada album foto.</Empty> : (
                    <ul className="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                        {page.items.map((album, i) => (
                            <li key={album.slug} className="reveal" style={at((i % 3) * 80)}>
                                <a href={`/galeri/${album.slug}`} className="group block">
                                    <MediaImage image={album.cover} sizes="(min-width: 1024px) 400px, (min-width: 640px) 45vw, 90vw" className="aspect-[4/3] w-full rounded-[28px] object-cover" />
                                    <h2 className="mt-4 font-display text-[21px] font-bold leading-snug text-head decoration-brand underline-offset-4 group-hover:underline">{judul(album.title)}</h2>
                                    <p className="mt-1 text-[14px] text-ink/70">{albumMeta(album, `${album.count} foto`)}</p>
                                </a>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

function Album({ page }: { page: Of<'album'> }) {
    return (
        <>
            <Header title={page.title} meta={albumMeta(page)} lead={page.description} back={{ href: '/galeri', label: 'Semua album' }} />
            <div className="wrap pb-20">
                {page.photos.length === 0 ? <Empty>Album ini belum berisi foto.</Empty> : <PhotoGrid photos={page.photos.map((image) => ({ image }))} />}
            </div>
        </>
    );
}

function EventList({ items }: { items: Of<'events'>['upcoming'] }) {
    return (
        <ul className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {items.map((item, i) => (
                <li key={i} className="reveal" style={at((i % 3) * 80)}><EventRow item={item} /></li>
            ))}
        </ul>
    );
}

function Events({ page }: { page: Of<'events'> }) {
    return (
        <>
            <Header title="Agenda" />
            <div className="wrap pb-20">
                <section aria-labelledby="agenda-mendatang">
                    <h2 id="agenda-mendatang" className="font-display text-[clamp(22px,3vw,28px)] text-head">Agenda Mendatang</h2>
                    {page.upcoming.length === 0 ? <div className="mt-6"><Empty>Belum ada agenda mendatang.</Empty></div> : <EventList items={page.upcoming} />}
                </section>
                {page.past.length > 0 && (
                    <section className="mt-14" aria-labelledby="agenda-lewat">
                        <h2 id="agenda-lewat" className="font-display text-[clamp(22px,3vw,28px)] text-head">Sudah Lewat</h2>
                        <EventList items={page.past} />
                    </section>
                )}
            </div>
        </>
    );
}

function Downloads({ page }: { page: Of<'downloads'> }) {
    return (
        <>
            <Header title="Unduhan" width={NARROW} />
            <div className={`${NARROW} pb-20`}>
                {page.items.length === 0 ? <Empty>Belum ada berkas untuk diunduh.</Empty> : (
                    <ul className="grid gap-4">
                        {page.items.map((item) => (
                            <li key={item.url} className="flex flex-col items-start gap-4 rounded-3xl border border-ink/10 p-6 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 className="font-display text-[20px] font-bold leading-snug text-head">{judul(item.title)}</h2>
                                    <p className="mt-1 text-[14px] text-ink/70">{[unitLabel(item.unit), item.period].filter(Boolean).join(' · ')}</p>
                                </div>
                                <a href={item.url} target="_blank" rel="noreferrer" aria-label={`Buka berkas ${item.title}`} className="btn btn-line flex-none gap-2">Buka berkas<ExternalLink size={16} aria-hidden /></a>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

function Body({ page }: { page: ContentData }) {
    switch (page.view) {
        case 'text':
        case 'profile':
            return <TextPage page={page} />;
        case 'facilities':
            return <Facilities page={page} />;
        case 'facility':
            return <Facility page={page} />;
        case 'achievements':
            return <Achievements page={page} />;
        case 'albums':
            return <Albums page={page} />;
        case 'album':
            return <Album page={page} />;
        case 'events':
            return <Events page={page} />;
        case 'downloads':
            return <Downloads page={page} />;
    }
}

export default function ContentPage({ page }: { page: ContentData }) {
    // Dipanggil di sini, bukan hanya di App: efek App sudah lewat sebelum kode halaman ini tiba.
    useReveal(page.view);

    return (
        <ThemeScope theme={T}>
            <Navbar links={contentNav()} view="portal" />
            <main>
                <Body page={page} />
            </main>
            <Footer theme={T} view="portal" />
        </ThemeScope>
    );
}

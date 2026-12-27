import { useEffect, useRef, useState } from 'react';
import { Ambulance, ArrowUpRight, Play } from 'lucide-react';
import { site, waLink } from '@/data/site';
import { affiliates, ownUnits } from '@/data/units';
import { useAutoRow } from '@/lib/auto-row';
import { ownBrand } from '@/lib/brand';
import { ikonDaftar } from '@/lib/ikon';
import { judul } from '@/lib/judul';
import { newsPath } from '@/lib/news';
import { NewsCarousel } from '@/components/NewsCarousel';
import { RowArrows } from '@/components/RowArrows';
import { hasPage, type NavItem } from '@/lib/pages';
import { reduced } from '@/lib/reveal';
import { hrefFor } from '@/lib/routing';
import { paragraphs, sectionOf } from '@/lib/sections';
import { warnaKartu } from '@/lib/warna';
import { Star, rgb } from '@/components/ornaments';
import { AchievementCard, EventRow, MediaImage, PersonCard, PhotoGrid } from '@/components/cards';
import { Photo } from '@/components/Photo';
import { Counter, at } from '@/components/motion';
import { Rise, Stagger } from '@/components/motion-root';
import { HeroSlider } from '@/components/HeroSlider';
import { AnnouncementTicker } from '@/components/Announcements';
import { Footer, MoreLink, Navbar, SectionHead, Testimonials, ThemeScope, themeVars } from '@/components/layout';
import { FaqList } from '@/components/FaqList';
import type { Partner, ResponsiveImage, SectionKey, Unit } from '@/types/page-data';

const T = site.portalTheme;

const section = (key: SectionKey) => sectionOf(site.sections, key);

/** Menu beranda (rancangan §5.1): hanya ke seksi yang tampil. */
const homeNav = (): NavItem[] => {
    const shown = (key: SectionKey) => section(key) !== null;
    const items: (NavItem | null)[] = [
        // "Profil" menuju halaman /profil bila sudah terbit, selain itu seksi Tentang.
        site.nav.profil ? { id: 'tentang', label: 'Profil', href: '/profil' }
            : shown('sambutan') ? { id: 'tentang', label: 'Profil' } : null,
        shown('jenjang') ? { id: 'jenjang', label: 'Jenjang' } : null,
        shown('fasilitas') && site.facilities.length > 0 ? { id: 'fasilitas', label: 'Fasilitas' } : null,
        shown('galeri') && (site.programs.length > 0 || site.gallery.length > 0) ? { id: 'kehidupan', label: 'Kegiatan' } : null,
        shown('berita') && site.news.length > 0 ? { id: 'berita', label: 'Berita' } : null,
    ];

    return items.filter((item): item is NavItem => item !== null);
};

function Ribbon() {
    if (site.ribbon.length === 0) return null;

    const icons = ikonDaftar(site.ribbon);

    return (
        <div className="bg-paper pt-6">
            <div className="wrap">
                {/* Diam untuk semua orang (engineer, 26 Des 2026): konten bergerak wajib bertombol jeda. */}
                <ul aria-label="Keunggulan Tiara Aksara" className="ribbon grid auto-rows-fr grid-cols-2 gap-2 min-[900px]:grid-cols-4 min-[900px]:gap-3">
                    {site.ribbon.map((r, i) => {
                        const Icon = icons[i]!;

                        return (
                            <li key={i} style={themeVars(warnaKartu(i))} className="theme-scope pita flex min-h-[48px] items-center justify-center gap-2.5 rounded-full px-3.5 py-2 text-center font-display text-[clamp(14px,4vw,18px)] font-semibold leading-snug text-head">
                                <Icon size={22} strokeWidth={1.75} aria-hidden className="flex-none text-tint" />
                                {r}
                            </li>
                        );
                    })}
                </ul>
            </div>
        </div>
    );
}

function Angka() {
    const head = section('angka');
    if (!head || site.stats.length === 0) return null;

    const icons = ikonDaftar(site.stats.map((x) => x.label));

    return (
        <section id="angka" className="pt-[clamp(36px,4.5vw,56px)]">
            <div className="wrap">
                {head.title && <h2 className="sr-only">{head.title}</h2>}
                <Stagger as="dl" className="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                    {site.stats.map((x, i) => {
                        const Icon = icons[i]!;

                        return (
                            // Sudut "daun" berselang-seling agar deretannya tidak kaku.
                            <Rise key={x.label} style={themeVars(warnaKartu(i))} className={`theme-scope kartu-angka relative isolate flex flex-col-reverse justify-end overflow-hidden px-3 py-6 text-center text-head sm:py-7 ${i % 2 ? 'rounded-[14px_44px]' : 'rounded-[44px_14px]'}`}>
                                <dt className="mt-2 text-[14px] font-medium leading-snug text-ink">{x.label}</dt>
                                {/* Ikon di dalam `dd`: isi `<dl>` tetap hanya dt/dd. Bintang hiasnya digambar `.kartu-angka::after`. */}
                                <dd>
                                    <Icon size={28} strokeWidth={1.75} aria-hidden className="mx-auto mb-2 text-tint" />
                                    <Counter to={x.value} suffix={x.suffix} className="font-display text-[clamp(32px,3.8vw,50px)] font-bold leading-none tracking-tight" />
                                </dd>
                            </Rise>
                        );
                    })}
                </Stagger>
            </div>
        </section>
    );
}

/** Satu "pintu" lengkung per jenjang, bergradasi warna unitnya. */
function Pintu({ u }: { u: Unit }) {
    // Tanpa foto potong, pintunya memakai foto kegiatan unit agar tidak kosong.
    // Jenjang beridentitas sendiri, atau tanpa foto, menampilkan logonya.
    const photo = ownBrand(u.id) ? null : (u.images.model ?? u.images.hero2 ?? u.images.hero3);
    const logo = u.sections.identitas?.image;
    // Foto kegiatan diisi penuh; foto potong (latar tembus pandang) berdiri di bawah.
    const full = !u.images.model;
    // Nama selalu dipatahkan di tempat yang sama agar semua kartu sejajar.
    const rest = u.name.startsWith(u.short) ? u.name.slice(u.short.length).trim() : '';

    return (
        <Rise as="li" className="max-[599px]:w-[62%] max-[599px]:max-w-[240px] max-[599px]:flex-none max-[599px]:snap-start">
            <a href={hrefFor(u.id)} className="group block text-center">
                <div className="relative aspect-[2/3.5] overflow-hidden rounded-t-[999px] rounded-b-[22px] transition-transform duration-500 group-hover:-translate-y-3 group-focus-visible:-translate-y-3 motion-reduce:transform-none" style={{ background: `linear-gradient(to bottom, ${rgb(u.theme.soft)}, ${rgb(u.theme.brand)})` }}>
                    {photo ? (
                        <img
                            src={photo.src} srcSet={photo.srcset || undefined} sizes="(min-width: 1024px) 260px, (min-width: 600px) 40vw, 80vw" width={photo.width} height={photo.height} alt={photo.alt} loading="lazy" decoding="async"
                            className={`absolute max-w-none transition-transform duration-700 group-hover:scale-[1.07] motion-reduce:transition-none ${full ? 'inset-0 h-full w-full object-cover' : 'bottom-0 left-1/2 h-[80%] w-auto origin-bottom -translate-x-1/2'}`}
                        />
                    ) : logo ? (
                        <span className="absolute inset-0 grid place-items-center">
                            <img
                                src={logo.src} srcSet={logo.srcset || undefined} sizes="200px" width={logo.width} height={logo.height} alt={logo.alt} loading="lazy" decoding="async"
                                className="aspect-square h-auto w-[78%] rounded-full bg-white object-contain p-[8%] shadow-xl transition-transform duration-700 group-hover:scale-[1.07] motion-reduce:transition-none"
                            />
                        </span>
                    ) : (
                        <span aria-hidden className="absolute inset-0 grid place-items-center text-white/70"><Star size={34} /></span>
                    )}
                    {full && photo && <span aria-hidden className="absolute inset-0" style={{ background: `linear-gradient(to top, ${rgb(u.theme.brand)}, transparent 60%)` }} />}
                </div>
                <h3 className="mt-4 font-display text-[18px] leading-snug text-head">
                    {rest ? <><span className="block">{u.short}</span> <span className="block">{rest}</span></> : u.name}
                </h3>
                <p className="mt-1 text-[14px] text-ink/70">{u.age}</p>
                {u.spmb.status === 'open' && <p className="chip mt-2 !min-h-[28px] !px-3 text-[12px] font-semibold">SPMB dibuka</p>}
            </a>
        </Rise>
    );
}

function Jenjang() {
    const head = section('jenjang');
    if (!head) return null;

    return (
        <section id="jenjang" className="band">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                <Stagger as="ul" className="flex snap-x snap-mandatory items-start gap-4 overflow-x-auto pb-1 pt-4 min-[600px]:grid min-[600px]:grid-cols-3 min-[600px]:gap-y-10 min-[600px]:overflow-visible lg:grid-cols-5">
                    {ownUnits.map((u) => <Pintu key={u.id} u={u} />)}
                </Stagger>
            </div>
        </section>
    );
}

/** Redaksi bawaan panel; diganti dari admin lewat seksi "Lembaga terkait". */
const TERKAIT_LEAD = "Pondok Pesantren Daar el-'Allaamah adalah lembaga pendidikan pesantren di Leuwisadeng, Bogor, yang juga didirikan oleh K.H. Saiful Milah, S.Pd.I, yang akrab disapa Abah. Pesantren ini bernaung di bawah Yayasan Daar el-'Allaamah, terpisah dari Yayasan Lembaga Islam Tiara Aksara.";

function LembagaTerkait() {
    const head = section('lembaga-terkait');
    const u = affiliates[0];
    if (!head || !u) return null;

    const logo = u.sections.identitas?.image;

    return (
        <section id="lembaga-terkait" className="band pt-0">
            <div className="wrap">
                <div style={themeVars(u.theme)} className="theme-scope reveal flex flex-col items-center gap-6 rounded-[36px] bg-soft p-7 text-center sm:p-10 md:flex-row md:gap-10 md:text-left">
                    {logo && (
                        <img
                            src={logo.src} srcSet={logo.srcset || undefined} sizes="160px" width={logo.width} height={logo.height} alt={logo.alt} loading="lazy" decoding="async"
                            className="aspect-square h-auto w-[132px] flex-none rounded-full bg-white object-contain p-2 md:w-[160px]"
                        />
                    )}
                    <div>
                        <h2 className="font-display text-[clamp(24px,2.6vw,32px)] leading-snug text-head">{judul(head.title || u.full)}</h2>
                        <p className="mt-3 max-w-[68ch] leading-relaxed text-ink/80">{head.lead || TERKAIT_LEAD}</p>
                        <a href={head.link ?? hrefFor(u.id)} target="_blank" rel="noopener noreferrer" className="btn btn-primary mt-6 inline-flex items-center gap-1.5">
                            {head.linkLabel ?? 'Kunjungi Website Pesantren'}
                            <span className="sr-only">, membuka tab baru</span>
                            <ArrowUpRight size={16} aria-hidden />
                        </a>
                    </div>
                </div>
            </div>
        </section>
    );
}

function Pimpinan() {
    const head = section('kepala-sekolah');
    if (!head || site.leaders.length === 0) return null;

    return (
        <section id="pimpinan" className="band bg-soft">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                <Stagger className="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 md:grid-cols-4">
                    {site.leaders.map((person) => (
                        <Rise key={person.name}>
                            <PersonCard person={person} />
                        </Rise>
                    ))}
                </Stagger>
            </div>
        </section>
    );
}

/** Paragraf yang diawali tanda petik ditampilkan sebagai kutipan. */
const isQuote = (text: string): boolean => /^["“]/.test(text);

/** Kata sambutan ketua yayasan; `null` = draf atau belum ditulis. */
const sambutanKetua = () => {
    const head = section('sambutan-ketua');

    return head && paragraphs(head.lead).length > 0 ? head : null;
};

/**
 * `sizes` untuk foto yang dipotong `object-cover`: bila bingkainya lebih tinggi
 * daripada fotonya, foto dirender lebih lebar dari bingkai dan butuh berkas lebih besar.
 */
const ukuranPotong = (photo: ResponsiveImage | null, rasioBingkai: number, lebarLayar: number, lebarPonsel: number) => {
    const k = photo?.height ? Math.max(1, photo.width / photo.height / rasioBingkai) : 1;

    return `(min-width: 640px) ${Math.ceil(lebarLayar * k)}px, ${Math.ceil(lebarPonsel * k)}vw`;
};

/** Cerita yayasan: satu foto lebar di atas, dua di bawahnya (foto kegiatan berorientasi mendatar). */
function Tentang() {
    const head = section('sambutan');
    // Ketua diperkenalkan di seksi sambutannya sendiri; di sini hanya bila seksi itu tidak tampil.
    const chairman = sambutanKetua() ? null : site.chairman;
    if (!head) return null;

    const text = paragraphs(head.lead);
    if (!head.title && text.length === 0) return null;

    const extras = site.sambutanPhotos;

    return (
        <section id="tentang" className="band">
            <div className="wrap grid items-center gap-10 sm:gap-16 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] lg:gap-20">
                <div className="reveal mx-auto grid w-full max-w-[560px] grid-cols-2 gap-3 sm:gap-4">
                    <Photo image={head.image} sizes={ukuranPotong(head.image, 3 / 2, 560, 92)} alt="Kegiatan Tiara Aksara" theme={T} shape="leaf" className="col-span-2 aspect-[3/2] min-h-0" />
                    {extras.map((photo) => extras.length === 1
                        ? <Photo key={photo.src} image={photo} sizes={ukuranPotong(photo, 2, 560, 92)} alt={photo.alt} theme={T} shape="leaf-alt" className="col-span-2 aspect-[2/1] min-h-0" />
                        : <Photo key={photo.src} image={photo} sizes={ukuranPotong(photo, 4 / 3, 272, 45)} alt={photo.alt} theme={T} shape="leaf-alt" className="aspect-[4/3] min-h-0" />)}
                </div>
                <div className="reveal" style={at(120)}>
                    {head.title && <h2 className="h-section text-head">{judul(head.title)}</h2>}
                    {text.filter((p) => !isQuote(p)).map((p, i) => (
                        <p key={p} className={`lead text-ink/70 ${i === 0 ? 'mt-6' : 'mt-4'}`}>{p}</p>
                    ))}
                    <figure className="mt-8 sm:mt-10">
                        {text.filter(isQuote).map((quote) => (
                            <blockquote key={quote} className="font-display text-[20px] leading-snug text-head sm:text-[24px]">{quote}</blockquote>
                        ))}
                        {chairman && (
                            <figcaption className="mt-5 flex items-center gap-4 text-[14px] text-ink/70">
                                {chairman.image && <MediaImage image={chairman.image} alt={chairman.name} sizes="72px" className="h-[72px] w-[72px] flex-none rounded-full object-cover" />}
                                <span><span className="block font-display text-[18px] text-head">{chairman.name}</span>{chairman.position}</span>
                            </figcaption>
                        )}
                    </figure>
                    {site.nav.profil && <a href="/profil" className="btn btn-line mt-8">Baca profil yayasan</a>}
                </div>
            </div>
        </section>
    );
}

/** Sambutan ketua yayasan: kata sambutan di kiri, foto besar beliau di kanan. */
function Sambutan() {
    const head = sambutanKetua();
    if (!head) return null;

    const { chairman } = site;
    const photo = head.image ?? chairman?.image ?? null;

    return (
        <section id="sambutan" className="band">
            <div className="wrap grid items-center gap-10 sm:gap-14 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:gap-20">
                <div className="reveal mx-auto h-[420px] w-full max-w-[440px] sm:h-[540px] lg:order-2">
                    <Photo image={photo} sizes={ukuranPotong(photo, 440 / 540, 440, 92)} alt={chairman?.name ?? 'Ketua yayasan'} theme={T} shape="arch" frame className="h-full w-full" />
                </div>
                <div className="reveal" style={at(120)}>
                    {head.title && <h2 className="h-section text-head">{judul(head.title)}</h2>}
                    <figure className="mt-6">
                        <blockquote>
                            {paragraphs(head.lead).map((p) => (
                                <p key={p} className="mt-4 font-display text-[20px] leading-[1.6] text-head first:mt-0 sm:text-[23px]">{p}</p>
                            ))}
                        </blockquote>
                        {chairman && (
                            <figcaption className="mt-8 border-l-4 border-brand/45 pl-4">
                                <span className="block font-display text-[19px] font-bold text-head">{chairman.name}</span>
                                <span className="text-[15px] text-ink/70">{chairman.position}</span>
                            </figcaption>
                        )}
                    </figure>
                    {site.nav.profil && <a href="/profil" className="btn btn-line mt-8">Baca sambutan lengkap</a>}
                </div>
            </div>
        </section>
    );
}

/** Susunan mozaik per empat kegiatan; kegiatan berikutnya mengulang pola yang sama. */
const ACT_LAYOUT = [
    { cls: 'lg:col-span-5 lg:row-span-2', shape: 'arch' },
    { cls: 'lg:col-span-7', shape: 'soft' },
    { cls: 'lg:col-span-4', shape: 'soft' },
    { cls: 'lg:col-span-3', shape: 'soft' },
] as const;

function Kehidupan() {
    const head = section('galeri');
    if (!head || (site.programs.length === 0 && site.gallery.length === 0)) return null;

    return (
        <section id="kehidupan" className="band bg-soft">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                {site.programs.length > 0 && (
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-12 lg:auto-rows-[300px]">
                        {site.programs.map((p, i) => {
                            const slot = ACT_LAYOUT[i % ACT_LAYOUT.length]!;
                            return (
                                <figure key={i} className={`reveal group relative min-h-[320px] lg:min-h-0 ${slot.cls}`} style={at(i * 90)}>
                                    <Photo image={p.image} sizes="(min-width: 640px) 50vw, 90vw" alt={p.t} theme={T} shape={slot.shape} className="absolute inset-0" />
                                    <figcaption className="pointer-events-none absolute inset-x-0 bottom-0 rounded-b-[28px] p-5 text-white sm:p-6" style={{ background: 'linear-gradient(to top, rgba(6,32,42,.82), rgba(6,32,42,0))' }}>
                                        <span className="block font-display text-[22px] sm:text-[26px]">{judul(p.t)}</span>
                                        <span className="mt-1 block text-[14px] text-white/80">{p.items.join(', ')}</span>
                                    </figcaption>
                                </figure>
                            );
                        })}
                    </div>
                )}
                {site.gallery.length > 0 && (
                    <div className="mt-8">
                        <PhotoGrid photos={site.gallery.map((g) => ({ image: g.image, href: `/galeri/${g.album}`, title: g.title }))} />
                    </div>
                )}
                {site.nav.galeri && <MoreLink href="/galeri">Lihat semua foto</MoreLink>}
            </div>
        </section>
    );
}

/** Kolom mengikuti jumlah butir, agar baris terakhir tidak menyisakan satu kartu sendirian. */
const pointColumns = (count: number): string => {
    if (count % 5 === 0) return 'sm:grid-cols-2 lg:grid-cols-5';
    if (count % 4 === 0) return 'sm:grid-cols-2 lg:grid-cols-4';

    return 'sm:grid-cols-2 lg:grid-cols-3';
};

/** Kartu butir berikon: alasan memilih dan kurikulum. */
function PointList({ id, sectionKey, items, more }: {
    id: string;
    sectionKey: SectionKey;
    items: { t: string; d: string }[];
    more?: { href: string; label: string };
}) {
    const head = section(sectionKey);
    if (!head || items.length === 0) return null;
    const icons = ikonDaftar(items.map((item) => item.t));

    return (
        <section id={id} className="band">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                <Stagger as="ul" className={`grid gap-4 sm:gap-5 ${pointColumns(items.length)}`}>
                    {items.map((r, i) => {
                        const Icon = icons[i]!;

                        return (
                            // Ponsel: ikon di samping agar ringkas; layar lebar: ikon di atas, rata tengah.
                            <Rise as="li" key={r.t} style={themeVars(warnaKartu(i))} className="theme-scope kartu-butir flex gap-4 p-5 sm:flex-col sm:items-center sm:gap-5 sm:py-8 sm:text-center">
                                <Icon size={38} strokeWidth={1.5} aria-hidden className="flex-none self-start text-tint sm:self-center" />
                                <span className="flex flex-col sm:items-center">
                                    <span className="block text-balance font-display text-[18px] font-bold leading-snug text-head sm:text-[19px]">{judul(r.t)}</span>
                                    <span className="garis-butir mt-3" aria-hidden />
                                    <span className="mt-3 block text-pretty text-[15px] leading-relaxed text-ink/70">{r.d}</span>
                                </span>
                            </Rise>
                        );
                    })}
                </Stagger>
                {more && <MoreLink href={more.href}>{more.label}</MoreLink>}
            </div>
        </section>
    );
}

const FASILITAS_AUTOPLAY_MS = 3500;

function Fasilitas() {
    const row = useRef<HTMLDivElement>(null);
    const head = section('fasilitas');
    const shown = head !== null && site.facilities.length > 0;
    const { move, rowProps } = useAutoRow(row, { enabled: shown, ms: FASILITAS_AUTOPLAY_MS });

    if (!shown) return null;

    return (
        <section id="fasilitas" className="band overflow-hidden bg-soft">
            <div className="wrap">
                <div className="flex flex-wrap items-end justify-between gap-6">
                    <SectionHead title={head.title} lead={head.lead} className="!mb-0" align="left" />
                    {/* Di layar lebar empat kartu muat sekaligus; tombol tanpa guna disembunyikan. */}
                    <RowArrows label="Fasilitas" onMove={move} className={`reveal ${site.facilities.length > 4 ? '' : 'lg:hidden'}`} />
                </div>
                <div ref={row} className="snap-x-row drag-row mt-8" aria-label="Galeri fasilitas" {...rowProps}>
                    {site.facilities.map((f, i) => (
                        <figure key={i} className="group w-[78%] flex-none sm:w-[calc((100%-20px)/2)] lg:w-[calc((100%-60px)/4)]">
                            <Photo image={f.image} sizes="(min-width: 1024px) 290px, (min-width: 640px) 45vw, 78vw" alt={f.name} theme={T} shape="arch" className="aspect-[3/4] w-full" />
                            <figcaption className="mt-4 text-center font-display text-[18px] text-head sm:text-[20px]">{judul(f.name)}</figcaption>
                        </figure>
                    ))}
                </div>
                {site.nav.fasilitas && <MoreLink href="/fasilitas">Lihat semua fasilitas</MoreLink>}
            </div>
        </section>
    );
}

function Prestasi() {
    const head = section('prestasi');
    if (!head || site.achievements.length === 0) return null;

    return (
        <section id="prestasi" className="band">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                <Stagger as="ul" className="grid gap-5 md:grid-cols-3">
                    {site.achievements.map((item, i) => (
                        <Rise as="li" key={i}><AchievementCard item={item} /></Rise>
                    ))}
                </Stagger>
                <MoreLink href="/prestasi">Lihat semua prestasi</MoreLink>
            </div>
        </section>
    );
}

const VIDEO_SPEED_PX_PER_S = 40;

function JejakDigital() {
    const row = useRef<HTMLDivElement>(null);
    const [paused, setPaused] = useState(false);
    // Gerak dikurangi: galeri geser manual biasa, tanpa salinan kartu (07 §6).
    const moving = !reduced();
    const head = section('video');
    const videos = site.videos;
    const shown = head !== null && videos.length > 0;

    // Gulir, bukan animasi transform, agar tetap bisa digeser jari di layar sentuh.
    useEffect(() => {
        const el = row.current;
        if (!moving || paused || !el) return;
        let position = el.scrollLeft;
        let last = performance.now();
        let frame = requestAnimationFrame(function step(now) {
            // Satu putaran = jarak kartu pertama ke salinannya, jadi lompatan baliknya tak terlihat.
            const loop = (el.children[videos.length] as HTMLElement).offsetLeft - (el.children[0] as HTMLElement).offsetLeft;
            position = (position + (Math.max(0, now - last) / 1000) * VIDEO_SPEED_PX_PER_S) % loop;
            last = now;
            el.scrollLeft = position;
            frame = requestAnimationFrame(step);
        });
        return () => cancelAnimationFrame(frame);
    }, [moving, paused, videos.length]);

    if (!shown) return null;

    return (
        <section id="video" className="band overflow-hidden">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                <div ref={row} className={`snap-x-row ${moving ? 'snap-none' : ''}`} tabIndex={0} aria-label="Galeri video"
                    onPointerEnter={() => setPaused(true)} onPointerLeave={() => setPaused(false)}
                    onFocusCapture={() => setPaused(true)} onBlurCapture={() => setPaused(false)}>
                    {(moving ? [...videos, ...videos] : videos).map((v, i) => {
                        const copy = i >= videos.length;
                        return (
                            <a key={`${v.id}-${i}`} href={`https://www.youtube.com/watch?v=${v.id}`} target="_blank" rel="noreferrer" aria-hidden={copy || undefined} tabIndex={copy ? -1 : undefined} className="group block w-[78vw] flex-none sm:w-[320px]">
                                <div className="photo relative aspect-video w-full overflow-hidden rounded-[20px] bg-deep shadow-[0_30px_60px_-30px_rgba(9,40,52,.45)]">
                                    {v.image && <MediaImage image={v.image} alt={v.title} sizes="(min-width: 640px) 320px, 78vw" className="h-full w-full object-cover" />}
                                    <span className="absolute inset-0 grid place-items-center bg-black/15 transition-colors group-hover:bg-black/25">
                                        <span className="grid h-14 w-14 place-items-center rounded-full bg-white/90 text-deep shadow-lg transition-transform group-hover:scale-110"><Play size={22} className="ml-1" fill="currentColor" /></span>
                                    </span>
                                </div>
                                <span className="mt-3 block font-display text-[16px] leading-snug text-head group-hover:underline">{judul(v.title)}</span>
                            </a>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

function Testimoni() {
    const head = section('testimoni');
    if (!head || site.testimonials.length === 0) return null;

    return (
        <section id="testimoni" className="band bg-soft">
            <div className="wrap">
                {head.title && <h2 className="sr-only">{head.title}</h2>}
                <Testimonials items={site.testimonials} />
            </div>
        </section>
    );
}

/** Nomor dari admin boleh ditulis lokal ("0812-…") atau internasional. */
const waNumber = (phone: string) => phone.replace(/\D/g, '').replace(/^0/, '62');

/** Kartu ringkas; syarat lengkap ada di halaman /ambulans. */
function Ambulans() {
    const { enabled, phone, phoneLabel, text } = site.ambulance;
    const number = waNumber(phone);
    const head = section('ambulans');
    if (!head || !enabled || !number) return null;

    return (
        <section id="ambulans" className="wrap pb-[clamp(48px,6vw,80px)]">
            <div className="reveal rounded-3xl bg-soft p-6 sm:p-7">
                <div className="flex flex-col gap-5 md:flex-row md:items-center md:gap-8">
                    <span className="grid h-14 w-14 flex-none place-items-center rounded-full bg-white text-deep"><Ambulance size={26} aria-hidden /></span>
                    <div className="flex-1">
                        <h2 className="font-display text-[21px] text-head sm:text-[24px]">{judul(head.title || 'Ambulans Gratis')}</h2>
                        {head.lead && <p className="mt-1 max-w-[52ch] text-[15px] text-ink/70">{head.lead}</p>}
                        {hasPage('ambulans') && <a href="/ambulans" className="inline-flex min-h-[44px] items-center text-[15px] font-semibold text-tint underline underline-offset-4">Syarat dan ketentuan peminjaman</a>}
                    </div>
                    {head.image && <MediaImage image={head.image} sizes="180px" flat className="hidden h-[84px] w-auto flex-none object-contain lg:block" />}
                    <div className="flex flex-none flex-col items-center gap-2 md:max-w-[240px]">
                        <a href={waLink("Assalamu'alaikum, saya membutuhkan layanan ambulans gratis Tiara Aksara.", number)} target="_blank" rel="noreferrer" className="btn btn-line !whitespace-normal py-2 text-center">{text || `Hubungi ${phoneLabel}`}</a>
                        {text && <span className="text-[13px] text-ink/70">{phoneLabel}</span>}
                    </div>
                </div>
            </div>
        </section>
    );
}

function Berita() {
    const head = section('berita');
    if (!head || site.news.length === 0) return null;

    return (
        <section id="berita" className="band overflow-hidden">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                <NewsCarousel news={site.news} />
                <MoreLink href={newsPath(null, 1)}>Lihat semua berita</MoreLink>
            </div>
        </section>
    );
}

function Agenda() {
    const head = section('agenda');
    if (!head || site.events.length === 0) return null;

    return (
        <section id="agenda" className="band pt-0">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                <ul className="grid gap-5 md:grid-cols-3">
                    {site.events.map((item, i) => (
                        <li key={i} className="reveal" style={at(i * 80)}><EventRow item={item} /></li>
                    ))}
                </ul>
                <MoreLink href="/agenda">Lihat semua agenda</MoreLink>
            </div>
        </section>
    );
}

/**
 * Lebar satu logo menurut jumlahnya, yang diatur admin. Barisnya `flex` di tengah,
 * jadi sisa baris tidak pernah menumpuk di satu sisi. Celahnya `gap-x-8` (2rem).
 */
const lebarLogo = (jumlah: number): string => {
    if (jumlah % 4 === 0) return 'w-[calc((100%-2rem)/2)] md:w-[calc((100%-6rem)/4)]';
    if (jumlah === 5) return 'w-[calc((100%-2rem)/2)] sm:w-[calc((100%-4rem)/3)] lg:w-[calc((100%-8rem)/5)]';

    return 'w-[calc((100%-2rem)/2)] sm:w-[calc((100%-4rem)/3)] lg:w-[calc((100%-10rem)/6)]';
};

function LogoStrip({ id, sectionKey, partners, soft }: { id?: string; sectionKey: SectionKey; partners: Partner[]; soft?: boolean }) {
    const head = section(sectionKey);
    if (!head || partners.length === 0) return null;

    const lebar = lebarLogo(partners.length);

    return (
        <section id={id} className={`band ${soft ? 'bg-soft' : ''}`}>
            <div className="wrap text-center">
                {head.title && <h2 className="h-section text-head">{judul(head.title)}</h2>}
                {head.lead && <p className="lead mx-auto mt-5 max-w-[58ch] text-ink/70">{head.lead}</p>}
                <ul className="reveal mt-10 flex flex-wrap items-center justify-center gap-x-8 gap-y-8">
                    {partners.map((partner, i) => {
                        const logo = partner.image
                            ? <MediaImage image={partner.image} sizes="180px" flat className="h-16 w-full object-contain" />
                            : <span className="block font-display text-[15px] text-head">{partner.name}</span>;

                        return (
                            <li key={i} className={lebar}>
                                {partner.url
                                    ? <a href={partner.url} target="_blank" rel="noreferrer" aria-label={partner.name} className="block">{logo}</a>
                                    : logo}
                            </li>
                        );
                    })}
                </ul>
            </div>
        </section>
    );
}

function FaqUmum() {
    const head = section('faq');
    if (!head || site.faqs.length === 0) return null;

    return (
        <section id="faq" className="band">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                <FaqList faqs={site.faqs} tone="night" split />
            </div>
        </section>
    );
}

export function Portal() {
    return (
        <ThemeScope theme={T}>
            <Navbar links={homeNav()} view="portal" onDark />
            {/* Urutan tetap (rancangan §5.1); seksi kosong atau draf tidak dirender. */}
            <main>
                <HeroSlider />
                <AnnouncementTicker />
                <Ribbon />
                <Angka />
                <Tentang />
                <Jenjang />
                <LembagaTerkait />
                <Berita />
                <Agenda />
                <Sambutan />
                <Pimpinan />
                <PointList id="alasan" sectionKey="alasan" items={site.reasons} />
                <PointList id="kurikulum" sectionKey="kurikulum" items={site.curriculum} more={hasPage('kurikulum') ? { href: '/kurikulum', label: 'Lihat kurikulum lengkap' } : undefined} />
                <Fasilitas />
                <Prestasi />
                <Kehidupan />
                <JejakDigital />
                <Testimoni />
                <LogoStrip id="logo" sectionKey="alumni-ptn" partners={site.partners.ptn} />
                <LogoStrip sectionKey="mitra-industri" partners={site.partners.industri} soft />
                <LogoStrip sectionKey="mitra-strategis" partners={site.partners.strategis} />
                <FaqUmum />
                <Ambulans />
            </main>
            <Footer theme={T} view="portal" />
        </ThemeScope>
    );
}

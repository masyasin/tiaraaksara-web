import { useEffect, useRef, useState } from 'react';
import { Ambulance, BookOpen, ChevronLeft, ChevronRight, Play } from 'lucide-react';
import { site, waLink } from '@/data/site';
import { unitById, units } from '@/data/units';
import { useDragScroll } from '@/lib/drag';
import { judul } from '@/lib/judul';
import { newsPath, postPath } from '@/lib/news';
import { hasPage, type NavItem } from '@/lib/pages';
import { reduced } from '@/lib/reveal';
import { hrefFor } from '@/lib/routing';
import { paragraphs, sectionOf } from '@/lib/sections';
import { Star, rgb } from '@/components/ornaments';
import { AchievementCard, EventRow, MediaImage, PersonCard, PhotoGrid } from '@/components/cards';
import { Photo } from '@/components/Photo';
import { Counter, at } from '@/components/motion';
import { Rise, Stagger } from '@/components/motion-root';
import { HeroSlider } from '@/components/HeroSlider';
import { Footer, MoreLink, Navbar, SectionHead, Testimonials, ThemeScope, themeVars } from '@/components/layout';
import { FaqList } from '@/components/FaqList';
import type { NewsTeaser, Partner, SectionKey, Unit } from '@/types/page-data';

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

    const row = (hidden: boolean) => (
        <div className="flex flex-none items-center" aria-hidden={hidden || undefined}>
            {site.ribbon.map((r, i) => (
                <span key={i} className="flex items-center whitespace-nowrap">
                    <span className="px-7 font-display text-[clamp(18px,2.2vw,30px)] font-semibold text-head">{r}</span>
                    <Star size={14} className="text-tint" />
                </span>
            ))}
        </div>
    );
    return (
        <div className="ribbon-wrap bg-soft py-6" aria-label="Keunggulan Tiara Aksara">
            <div className="wrap">
                <div className="ribbon-clip overflow-hidden"><div className="ribbon">{row(false)}{row(true)}</div></div>
            </div>
        </div>
    );
}

function Angka() {
    const head = section('angka');
    if (!head || site.stats.length === 0) return null;

    // Warna bergiliran: portal lalu jenjang yang rona-nya paling jauh berbeda (07 §3.1).
    const colors = [T, ...units.filter((u) => ['tkit', 'sdit', 'smpit'].includes(u.id)).map((u) => u.theme)];

    return (
        <section id="angka" className="pt-[clamp(36px,4.5vw,56px)]">
            <div className="wrap">
                {head.title && <h2 className="sr-only">{head.title}</h2>}
                <Stagger as="dl" className="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                    {site.stats.map((x, i) => (
                        <Rise key={x.label} style={themeVars(colors[i % colors.length] ?? T)} className="theme-scope angka-kartu flex flex-col-reverse justify-end rounded-[28px] bg-soft px-3 py-7 text-center sm:py-8">
                            <dt className="mt-3 text-[15px] leading-snug text-ink/70">{x.label}</dt>
                            <dd><Counter to={x.value} suffix={x.suffix} className="font-display text-[clamp(38px,5vw,68px)] font-bold leading-none tracking-tight text-tint" /></dd>
                        </Rise>
                    ))}
                </Stagger>
            </div>
        </section>
    );
}

/** Satu "pintu" lengkung per jenjang, bergradasi warna unitnya. */
function Pintu({ u }: { u: Unit }) {
    // Tanpa foto potong, pintunya memakai foto kegiatan unit agar tidak kosong.
    const photo = u.images.model ?? u.images.hero2 ?? u.images.hero3;
    // Pesantren dan foto kegiatan diisi penuh; foto potong (latar tembus pandang) berdiri di bawah.
    const full = u.id === 'pesantren' || !u.images.model;
    // Nama selalu dipatahkan di tempat yang sama agar keenam kartu sejajar.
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
                    ) : (
                        <span aria-hidden className="absolute inset-0 grid place-items-center text-white/70"><Star size={34} /></span>
                    )}
                    {full && photo && <span aria-hidden className="absolute inset-0" style={{ background: `linear-gradient(to top, ${rgb(u.theme.brand)}, transparent 60%)` }} />}
                </div>
                <h3 className="mt-4 font-display text-[18px] leading-snug text-head">
                    {rest ? <><span className="block">{u.short}</span> <span className="block">{rest}</span></> : u.name}
                </h3>
                <p className="mt-1 text-[14px] text-ink/60">{u.age}</p>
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
                <Stagger as="ul" className="flex snap-x snap-mandatory items-start gap-4 overflow-x-auto pb-1 pt-4 min-[600px]:grid min-[600px]:grid-cols-3 min-[600px]:gap-y-10 min-[600px]:overflow-visible lg:grid-cols-6">
                    {units.map((u) => <Pintu key={u.id} u={u} />)}
                </Stagger>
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

function Tentang() {
    const head = section('sambutan');
    const { chairman, sambutanPhoto: inset } = site;
    if (!head) return null;

    const text = paragraphs(head.lead);
    if (!head.title && text.length === 0) return null;

    return (
        <section id="tentang" className="band">
            <div className="wrap grid items-center gap-10 sm:gap-16 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] lg:gap-24">
                <div className="reveal relative mx-auto h-[380px] w-full max-w-[520px] sm:h-[580px]">
                    <Photo image={head.image} sizes="(min-width: 1024px) 400px, 70vw" alt="Halaman dan gedung sekolah Tiara Aksara" theme={T} shape="arch" frame className={`absolute left-0 top-0 ${inset ? 'h-[86%] w-[74%]' : 'h-full w-full'}`} />
                    {inset && (
                        <div data-speed="0.04" className="absolute bottom-0 right-0 h-[42%] w-[52%]">
                            <Photo image={inset} sizes="(min-width: 640px) 270px, 52vw" alt={inset.alt} theme={T} shape="soft" className="h-full w-full" />
                        </div>
                    )}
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
                            <figcaption className="mt-5 flex items-center gap-4 text-[14px] text-ink/60">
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

/** Daftar dua kolom dengan judul menempel di kiri: alasan memilih dan kurikulum. */
function PointList({ id, sectionKey, items, icon: Icon, more }: {
    id: string;
    sectionKey: SectionKey;
    items: { t: string; d: string }[];
    icon: typeof Star | typeof BookOpen;
    more?: { href: string; label: string };
}) {
    const head = section(sectionKey);
    if (!head || items.length === 0) return null;

    return (
        <section id={id} className="band">
            <div className="wrap grid gap-10 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-20">
                <div className="reveal lg:sticky lg:top-28 lg:self-start">
                    {head.title && <h2 className="h-section text-head">{judul(head.title)}</h2>}
                    {head.lead && <p className="lead mt-5 max-w-[40ch] text-ink/65">{head.lead}</p>}
                    {more && <a href={more.href} className="btn btn-line mt-6">{more.label}</a>}
                </div>
                <ul className="grid gap-x-10 gap-y-7 sm:grid-cols-2">
                    {items.map((r, i) => (
                        <li key={r.t} className="reveal flex gap-4" style={at((i % 2) * 80)}>
                            <span className="mt-1 grid h-9 w-9 flex-none place-items-center rounded-full bg-soft"><Icon size={14} className="text-tint" /></span>
                            <span>
                                <span className="block font-display text-[19px] leading-snug text-head sm:text-[21px]">{judul(r.t)}</span>
                                <span className="mt-1 block text-[15px] text-ink/60">{r.d}</span>
                            </span>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

const FASILITAS_AUTOPLAY_MS = 3500;

function Fasilitas() {
    const row = useRef<HTMLDivElement>(null);
    const [paused, setPaused] = useState(false);
    const move = (d: number) => row.current?.scrollBy({ left: d * row.current.clientWidth * 0.75, behavior: 'smooth' });
    useDragScroll(row);
    const head = section('fasilitas');
    const shown = head !== null && site.facilities.length > 0;

    useEffect(() => {
        if (reduced() || !shown) return;
        const t = setInterval(() => {
            if (paused) return;
            const el = row.current;
            if (!el) return;
            const atEnd = el.scrollLeft + el.clientWidth >= el.scrollWidth - 8;
            el.scrollTo({ left: atEnd ? 0 : el.scrollLeft + el.clientWidth * 0.75, behavior: 'smooth' });
        }, FASILITAS_AUTOPLAY_MS);
        return () => clearInterval(t);
    }, [paused, shown]);

    if (!shown) return null;

    return (
        <section id="fasilitas" className="band overflow-hidden bg-soft">
            <div className="wrap">
                <div className="flex flex-wrap items-end justify-between gap-6">
                    <SectionHead title={head.title} lead={head.lead} className="!mb-0" align="left" />
                    <div className="reveal flex gap-2">
                        <button aria-label="Fasilitas sebelumnya" onClick={() => move(-1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-deep shadow-[0_8px_24px_-12px_rgba(9,40,52,.4)]"><ChevronLeft size={20} /></button>
                        <button aria-label="Fasilitas berikutnya" onClick={() => move(1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-deep shadow-[0_8px_24px_-12px_rgba(9,40,52,.4)]"><ChevronRight size={20} /></button>
                    </div>
                </div>
                <div ref={row} className="snap-x-row drag-row mt-8" tabIndex={0} aria-label="Galeri fasilitas"
                    onKeyDown={(e) => { if (e.key === 'ArrowRight') move(1); if (e.key === 'ArrowLeft') move(-1); }}
                    onPointerEnter={() => setPaused(true)} onPointerLeave={() => setPaused(false)}
                    onFocusCapture={() => setPaused(true)} onBlurCapture={() => setPaused(false)}>
                    {site.facilities.map((f, i) => (
                        <figure key={i} className={`group w-[78vw] flex-none sm:w-[340px] ${i % 2 ? 'sm:mt-[60px]' : ''}`}>
                            <Photo image={f.image} sizes="(min-width: 640px) 340px, 78vw" alt={f.name} theme={T} shape={i % 2 ? 'soft' : 'arch'} className={`h-[340px] w-full sm:h-[420px] ${i % 2 ? 'sm:h-[410px]' : 'sm:h-[470px]'}`} />
                            <figcaption className="mt-4 font-display text-[19px] text-head sm:text-[21px]">{judul(f.name)}</figcaption>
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
                        {head.lead && <p className="mt-1 max-w-[52ch] text-[15px] text-ink/65">{head.lead}</p>}
                        {hasPage('ambulans') && <a href="/ambulans" className="inline-flex min-h-[44px] items-center text-[15px] font-semibold text-tint underline underline-offset-4">Syarat dan ketentuan peminjaman</a>}
                    </div>
                    {head.image && <MediaImage image={head.image} sizes="180px" flat className="hidden h-[84px] w-auto flex-none object-contain lg:block" />}
                    <div className="flex flex-none flex-col items-center gap-2 md:max-w-[240px]">
                        <a href={waLink("Assalamu'alaikum, saya membutuhkan layanan ambulans gratis Tiara Aksara.", number)} target="_blank" rel="noreferrer" className="btn btn-line !whitespace-normal py-2 text-center">{text || `Hubungi ${phoneLabel}`}</a>
                        {text && <span className="text-[13px] text-ink/60">{phoneLabel}</span>}
                    </div>
                </div>
            </div>
        </section>
    );
}

/** Satu berita utama besar; sisanya ringkas di sampingnya. */
function Kabar({ n, utama }: { n: NewsTeaser; utama: boolean }) {
    const u = n.unit ? unitById[n.unit] : undefined;
    // TKIT: teks kecil memakai accentText (bukan brand) — 07 §2.3, kontras ≥ 4,5:1.
    // Berita yayasan memakai warna portal yang ikut tema gelap.
    const textColor = u ? rgb(u.theme.accentText ?? u.theme.brand) : 'rgb(var(--brand))';
    const tag = <span className="mt-2 flex items-center gap-2 text-[14px] font-semibold" style={{ color: textColor }}><span className="h-2 w-2 flex-none rounded-full" style={{ background: textColor }} />{u?.name ?? 'Yayasan'}</span>;

    return (
        <a href={postPath(n.slug)} className={`group ${utama ? 'block' : 'grid grid-cols-[104px_minmax(0,1fr)] items-center gap-4 sm:grid-cols-[200px_minmax(0,1fr)] sm:gap-6'}`}>
            <Photo image={n.image} sizes={utama ? '(min-width: 1024px) 660px, 90vw' : '200px'} alt={n.t} theme={u?.theme ?? T} shape="soft" className={`w-full ${utama ? 'aspect-[16/11]' : 'aspect-square'}`} />
            <div>
                <h3 className={`font-display leading-snug text-head decoration-brand underline-offset-4 group-hover:underline ${utama ? 'mt-5 text-[clamp(22px,2.6vw,36px)]' : 'text-[17px] sm:text-[20px]'}`}>{judul(n.t)}</h3>
                {utama && <p className="mt-2 max-w-[58ch] text-[15px] text-ink/65">{n.d}</p>}
                {tag}
            </div>
        </a>
    );
}

function Berita() {
    const [utama, ...lainnya] = site.news;
    const head = section('berita');
    if (!head || !utama) return null;

    return (
        <section id="berita" className="band">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                <Stagger className={`grid gap-10 ${lainnya.length > 0 ? 'lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] lg:gap-12' : ''}`}>
                    <Rise><Kabar n={utama} utama /></Rise>
                    {lainnya.length > 0 && (
                        <Rise className="grid content-start gap-8">
                            {lainnya.map((n, i) => <Kabar key={i} n={n} utama={false} />)}
                        </Rise>
                    )}
                </Stagger>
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

function LogoStrip({ id, sectionKey, partners, soft }: { id?: string; sectionKey: SectionKey; partners: Partner[]; soft?: boolean }) {
    const head = section(sectionKey);
    if (!head || partners.length === 0) return null;

    // Kolomnya pembagi habis jumlah logo, jadi tidak ada satu logo tertinggal di baris bawah.
    const columns = partners.length % 4 === 0 ? 'grid-cols-2 md:grid-cols-4' : 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6';

    return (
        <section id={id} className={`band ${soft ? 'bg-soft' : ''}`}>
            <div className="wrap text-center">
                {head.title && <h2 className="h-section text-head">{judul(head.title)}</h2>}
                {head.lead && <p className="lead mx-auto mt-5 max-w-[58ch] text-ink/65">{head.lead}</p>}
                <ul className={`reveal mt-10 grid items-center gap-x-8 gap-y-8 ${columns}`}>
                    {partners.map((partner, i) => {
                        const logo = partner.image
                            ? <MediaImage image={partner.image} sizes="180px" flat className="h-16 w-full object-contain" />
                            : <span className="block font-display text-[15px] text-head">{partner.name}</span>;

                        return (
                            <li key={i}>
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
                <Ribbon />
                <Angka />
                <Jenjang />
                <Pimpinan />
                <Tentang />
                <PointList id="alasan" sectionKey="alasan" items={site.reasons} icon={Star} />
                <PointList id="kurikulum" sectionKey="kurikulum" items={site.curriculum} icon={BookOpen} more={hasPage('kurikulum') ? { href: '/kurikulum', label: 'Lihat kurikulum lengkap' } : undefined} />
                <Fasilitas />
                <Prestasi />
                <Kehidupan />
                <JejakDigital />
                <Testimoni />
                <Berita />
                <Agenda />
                <LogoStrip id="logo" sectionKey="alumni-ptn" partners={site.partners.ptn} soft />
                <LogoStrip sectionKey="mitra-industri" partners={site.partners.industri} />
                <LogoStrip sectionKey="mitra-strategis" partners={site.partners.strategis} soft />
                <FaqUmum />
                <Ambulans />
            </main>
            <Footer theme={T} view="portal" />
        </ThemeScope>
    );
}

import { useRef, useState, type CSSProperties, type FocusEvent, type PointerEvent as RPointerEvent } from 'react';
import { ArrowRight, ChevronLeft, ChevronRight, Pause, Play } from 'lucide-react';
import { judul } from '@/lib/judul';
import { site } from '@/data/site';
import { ownUnits } from '@/data/units';
import { scrollToId } from '@/lib/routing';
import { sectionOf } from '@/lib/sections';
import { combinedSpmb, spmbAnnouncement } from '@/lib/spmb';
import { yayasanAge } from '@/lib/yayasan';
import type { HeroSlide } from '@/types/page-data';
import { Counter, at } from './motion';
import { Star } from './ornaments';
import { Photo } from './Photo';
import { SpmbInfoLink } from './SpmbInfoLink';

const T = site.portalTheme;
const HERO_SLIDE_MS = 6000;
/** Jarak geser minimum agar dihitung sebagai ganti slide. */
const SWIPE_PX = 48;
/** Di bawah jarak ini gerakan dianggap ketukan, bukan geseran. */
const TAP_PX = 6;
/** Jumlah kartu minimum agar kartu yang berpindah ujung selalu di luar pandangan. */
const MIN_CARDS = 5;

const mod = (n: number, m: number) => ((n % m) + m) % m;

/** Posisi kartu ke-`k` terhadap tengah: 0 aktif, -1 kiri, 1 kanan. */
const offsetOf = (k: number, turn: number, total: number) => (total === 1 ? 0 : mod(k - turn + 2, total) - 2);

/** `:focus-visible` = fokus papan ketik; klik tetikus tidak menahan putaran. */
const isKeyboardFocus = (element: Element) => {
    try {
        return element.matches(':focus-visible');
    } catch {
        return false;
    }
};

/** Chip status SPMB gabungan (BR-002). */
function StatusChip({ className = '' }: { className?: string }) {
    return <span className={`chip !bg-white/10 !text-white ${className}`}><span className="h-2 w-2 rounded-full bg-glow-night" />{spmbAnnouncement('SPMB', combinedSpmb(ownUnits))}</span>;
}

/** Tautan slide: `/#bagian` menggulir di halaman ini, selain itu tautan biasa. Di ponsel tinggal ikon. */
function SlideLink({ link }: { link: HeroSlide['link'] }) {
    if (!link) return null;

    const isi = (
        <>
            <span className="max-sm:sr-only">{link.label}</span>
            <ArrowRight size={18} aria-hidden className="sm:hidden" />
        </>
    );

    return link.url.startsWith('/#')
        ? <button type="button" onClick={() => scrollToId(link.url.slice(2))} className="slider-tautan">{isi}</button>
        : <a href={link.url} className="slider-tautan">{isi}</a>;
}

/** Foto satu slide. Ponsel memakai versi tegak bila `tegak` (semua slide punya). */
function SlidePicture({ slide, tegak }: { slide: HeroSlide; tegak: boolean }) {
    const { image, imageMobile } = slide;

    if (!image) return <Photo image={null} alt={slide.title} theme={T} shape="soft" eager className="h-full w-full" />;

    return (
        <picture className="block h-full w-full">
            {tegak && imageMobile && <source media="(max-width: 639px)" srcSet={imageMobile.srcset || imageMobile.src} sizes="92vw" />}
            <img
                src={image.src}
                srcSet={image.srcset || undefined}
                sizes="(min-width: 1360px) 1240px, 92vw"
                width={image.width}
                height={image.height}
                alt={image.alt}
                decoding="async"
                draggable={false}
                className="h-full w-full object-cover"
                style={image.lqip ? { backgroundImage: `url("${image.lqip}")`, backgroundSize: 'cover' } : undefined}
            />
        </picture>
    );
}

/** Miringkan kartu aktif mengikuti kursor; nilainya dibaca `.slider-miring` di site.css. */
const tilt = (event: RPointerEvent<HTMLDivElement>) => {
    if (event.pointerType !== 'mouse' || event.buttons !== 0) return;
    const el = event.currentTarget;
    const box = el.getBoundingClientRect();
    const x = event.clientX - box.left;
    const y = event.clientY - box.top;
    el.style.setProperty('--ry', `${((x / box.width - 0.5) * 5).toFixed(2)}deg`);
    el.style.setProperty('--rx', `${((0.5 - y / box.height) * 4).toFixed(2)}deg`);
    el.style.setProperty('--gx', `${Math.round(x)}px`);
    el.style.setProperty('--gy', `${Math.round(y)}px`);
    el.dataset.sorot = '';
};

const untilt = (event: RPointerEvent<HTMLDivElement>) => {
    const el = event.currentTarget;
    delete el.dataset.sorot;
    el.style.removeProperty('--rx');
    el.style.removeProperty('--ry');
};

/** Judul di `PlainHero`: tiga ukuran, ponsel, tablet, desktop. */
const titleClass = 'hero-title h-display mx-auto mt-6 max-w-[16ch] text-[clamp(30px,8.4vw,34px)] sm:text-[44px] lg:mx-0 lg:text-[clamp(40px,4vw,56px)]';

/** Belum ada slide terbit: judul yayasan dan tombol saja, tanpa carousel. */
function PlainHero() {
    return (
        <section className="night-field on-deep relative -mt-20 overflow-hidden pt-20 text-white">
            <div className="wrap relative pb-20 pt-10 text-center lg:pb-28 lg:pt-16 lg:text-left">
                <StatusChip className="enter" />
                <h1 className={titleClass}>{site.contact.yayasan}</h1>
                <span aria-hidden className="mt-4 flex items-center justify-center gap-2.5 text-glow-night lg:justify-start">
                    <span className="h-[2px] w-12 rounded-full bg-gradient-to-l from-glow-night to-transparent lg:hidden" />
                    <Star size={13} />
                    <span className="h-[2px] w-12 rounded-full bg-gradient-to-r from-glow-night to-transparent lg:w-20" />
                </span>
                <div className="enter mx-auto mt-9 flex max-w-[300px] flex-col gap-3 sm:max-w-none sm:flex-row sm:flex-wrap sm:justify-center lg:mx-0 lg:justify-start" style={at(200)}>
                    <SpmbInfoLink className="btn btn-glow" />
                    <button type="button" onClick={() => scrollToId('jenjang')} className="btn btn-ghost">Lihat lima jenjang</button>
                </div>
            </div>
        </section>
    );
}

/**
 * Slider beranda portal (07 §3.1.1): kartu banner di tengah, tetangganya
 * mengintip, latar bercahaya dari salinan kecil tiap foto. Teks slide ada di
 * bilah kaca di bawahnya karena banner sudah memuat tulisannya sendiri.
 *
 * Geraknya SENGAJA tidak mengikuti `prefers-reduced-motion` (keputusan
 * engineer); tombol jeda menghentikan putaran, zoom, dan latar.
 */
export function HeroSlider() {
    const slides = site.heroSlides;
    const count = slides.length;
    const rotates = count > 1;
    const total = rotates ? count * Math.ceil(MIN_CARDS / count) : count;
    const [{ turn, before }, setTurn] = useState({ turn: 0, before: 0 });
    const [playing, setPlaying] = useState(true);
    const [hovered, setHovered] = useState(false);
    const [focused, setFocused] = useState(false);
    const [entering, setEntering] = useState(true);
    const koridor = useRef<HTMLDivElement>(null);
    const from = useRef<number | null>(null);
    const dragged = useRef(false);
    const held = hovered || focused;
    const index = count ? mod(turn, count) : 0;
    const tegak = count > 0 && slides.every((s) => s.imageMobile);
    // Keterangan di samping usia yayasan = paragraf seksi `angka`.
    const caption = sectionOf(site.sections, 'angka')?.lead;

    const step = (delta: number) => {
        if (rotates && delta !== 0) setTurn((now) => ({ turn: now.turn + delta, before: now.turn }));
    };

    const release = () => {
        from.current = null;
        koridor.current?.classList.remove('diseret');
        koridor.current?.style.removeProperty('--seret');
    };
    const onPointerDown = (event: RPointerEvent) => {
        const target = event.target as Element;
        dragged.current = false;
        if (target.closest('button, a')) return;
        // Tetikus hanya menyeret kartunya; teks di bawah tetap bisa disorot.
        if (event.pointerType === 'mouse' && (event.button !== 0 || !koridor.current?.contains(target))) return;
        from.current = event.clientX;
    };
    const onPointerMove = (event: RPointerEvent) => {
        if (from.current === null) return;
        const moved = event.clientX - from.current;
        if (Math.abs(moved) < TAP_PX) return;
        koridor.current?.classList.add('diseret');
        koridor.current?.style.setProperty('--seret', `${moved}px`);
    };
    const onPointerUp = (event: RPointerEvent) => {
        if (from.current === null) return;
        const moved = event.clientX - from.current;
        release();
        // Klik yang menyusul geseran tidak boleh memindahkan slide sekali lagi.
        dragged.current = Math.abs(moved) >= TAP_PX;
        if (Math.abs(moved) >= SWIPE_PX) step(moved < 0 ? 1 : -1);
    };
    const onBlur = (event: FocusEvent) => {
        if (!event.currentTarget.contains(event.relatedTarget)) setFocused(false);
    };

    if (count === 0) return <PlainHero />;

    return (
        <section
            aria-roledescription={rotates ? 'carousel' : undefined}
            aria-label="Sorotan Tiara Aksara"
            className="slider-hero on-deep relative -mt-20 touch-pan-y pt-20 text-white"
            // Kotak `overflow: hidden` masih bisa digulir browser ke arah kartu tetangga; kembalikan.
            // (`overflow: clip` mencegahnya, tetapi membuat WebKit crash di uji e2e.)
            onScroll={(event) => { event.currentTarget.scrollLeft = 0; }}
            data-masuk={entering || undefined}
            data-diam={!playing || undefined}
            data-tegak={tegak || undefined}
            onPointerDown={onPointerDown}
            onPointerMove={onPointerMove}
            onPointerUp={onPointerUp}
            onPointerCancel={release}
            onPointerLeave={release}
            onFocus={(event) => { if (isKeyboardFocus(event.target)) setFocused(true); }}
            onBlur={onBlur}
        >
            <h1 className="sr-only">{site.contact.yayasan}</h1>

            <div aria-hidden className="slider-latar">
                {slides.map((s, i) => (
                    <span key={i} data-testid="hero-ambient" data-aktif={i === index || undefined} style={s.image?.lqip ? { backgroundImage: `url("${s.image.lqip}")` } : undefined} />
                ))}
            </div>

            <div ref={koridor} className="slider-koridor">
                {Array.from({ length: total }, (_, k) => {
                    const slide = slides[k % count]!;
                    const offset = offsetOf(k, turn, total);
                    const on = offset === 0;
                    // Kartu yang pindah ke ujung seberang tidak ikut meluncur.
                    const wrapped = offset !== offsetOf(k, before, total) - (turn - before);

                    return (
                        <div
                            key={k}
                            data-testid="hero-card"
                            data-offset={offset}
                            data-aktif={on || undefined}
                            data-sisi={offset > 0 ? 'kanan' : offset < 0 ? 'kiri' : undefined}
                            data-jauh={Math.abs(offset) > 1 || undefined}
                            role={rotates && on ? 'group' : undefined}
                            aria-roledescription={rotates && on ? 'slide' : undefined}
                            aria-label={rotates && on ? `${index + 1} dari ${count}` : undefined}
                            aria-hidden={!on || undefined}
                            className="slider-kartu"
                            style={{ '--o': offset, transition: wrapped ? 'none' : undefined } as CSSProperties}
                            onClick={() => { if (!on && !dragged.current) step(offset); }}
                        >
                            <div className="slider-miring" onPointerMove={on ? tilt : undefined} onPointerLeave={untilt}>
                                <SlidePicture slide={slide} tegak={tegak} />
                                <span aria-hidden className="slider-sorot" />
                                <span aria-hidden className="slider-sapu" />
                            </div>
                        </div>
                    );
                })}

                {rotates && (
                    <>
                        <button type="button" aria-label="Slide sebelumnya" onClick={() => step(-1)} className="slider-panah slider-panah-kiri"><ChevronLeft size={22} aria-hidden /></button>
                        <button type="button" aria-label="Slide berikutnya" onClick={() => step(1)} className="slider-panah slider-panah-kanan"><ChevronRight size={22} aria-hidden /></button>
                    </>
                )}
            </div>

            <div className="slider-kaki" onAnimationEnd={(event) => { if (event.target === event.currentTarget) setEntering(false); }}>
                <StatusChip className="order-3 lg:order-1" />

                <div className="slider-kaca order-1 lg:order-2" onPointerEnter={() => setHovered(true)} onPointerLeave={() => setHovered(false)}>
                    {/* Semua judul menempati sel yang sama: lebar dan tinggi bilah tidak melompat. */}
                    <div className="slider-judul" aria-live={playing ? 'off' : 'polite'}>
                        {slides.map((s, i) => (
                            <div key={i} data-aktif={i === index || undefined} aria-hidden={i !== index || undefined}>
                                <h2>{judul(s.title)}</h2>
                                <p>{s.body}</p>
                            </div>
                        ))}
                    </div>

                    {/* Semua tautan menempati sel yang sama, seperti judulnya; yang tidak tampil disembunyikan. */}
                    {slides.some((s) => s.link) && (
                        <div className="grid flex-none">
                            {slides.map((s, i) => s.link && (
                                <div key={i} className="col-start-1 row-start-1 flex justify-center" style={{ visibility: i === index ? undefined : 'hidden' }}>
                                    <SlideLink link={s.link} />
                                </div>
                            ))}
                        </div>
                    )}

                    {rotates && (
                        <>
                            <div className="flex items-center">
                                {slides.map((_, i) => (
                                    <button key={i} type="button" aria-label={`Tampilkan slide ${i + 1}`} aria-current={i === index || undefined} onClick={() => step(i - index)} className="grid h-11 w-8 place-items-center px-0.5 sm:w-12 sm:px-1">
                                        <span className="block h-[3px] w-full overflow-hidden rounded-full bg-white/25">
                                            {i === index && (
                                                <span
                                                    data-testid="hero-progress"
                                                    className={`block h-full w-full bg-white ${playing ? 'autoplay-bar' : ''} ${held ? 'paused' : ''}`}
                                                    style={{ '--dur': `${HERO_SLIDE_MS}ms` } as CSSProperties}
                                                    onAnimationEnd={() => { if (playing && !held) step(1); }}
                                                />
                                            )}
                                        </span>
                                    </button>
                                ))}
                            </div>
                            <button
                                type="button"
                                aria-label={playing ? 'Jeda slide' : 'Putar slide otomatis'}
                                // Permintaan eksplisit untuk memutar mengalahkan jeda karena fokus.
                                onClick={() => { setFocused(false); setPlaying((p) => !p); }}
                                className="grid h-11 w-11 flex-none place-items-center rounded-full text-white/70 transition-colors hover:bg-white/10 hover:text-white focus-visible:bg-white/10 focus-visible:text-white"
                            >
                                {playing ? <Pause size={15} aria-hidden /> : <Play size={15} aria-hidden />}
                            </button>
                        </>
                    )}
                </div>

                {/*
                  Baris pemisah sampai 1023 px: bilah sendirian, chip di bawahnya. Tombolnya hanya di ponsel
                  (≥ 640 px sudah ada di header), selebar 200 px agar tidak tertindih tombol chat.
                */}
                <div className="order-2 flex basis-full justify-center sm:-my-1.5 lg:hidden">
                    <SpmbInfoLink className="btn btn-glow w-full max-w-[200px] sm:!hidden" />
                </div>

                {caption && (
                    <div className="chip order-3 !gap-2.5 !bg-white/10 py-1 !text-white">
                        <Counter to={yayasanAge()} className="font-display text-[22px] font-bold leading-none" />
                        <span className="max-w-[22ch] whitespace-pre-line text-[12px] leading-snug text-white/80">{caption}</span>
                    </div>
                )}
            </div>
        </section>
    );
}

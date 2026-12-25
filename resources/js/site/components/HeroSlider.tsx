import { useRef, useState, type CSSProperties, type FocusEvent, type PointerEvent as RPointerEvent } from 'react';
import { ChevronLeft, ChevronRight, Pause, Play } from 'lucide-react';
import { judul } from '@/lib/judul';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { reduced } from '@/lib/reveal';
import { scrollToId } from '@/lib/routing';
import { sectionOf } from '@/lib/sections';
import { combinedSpmb, spmbAnnouncement } from '@/lib/spmb';
import { yayasanAge } from '@/lib/yayasan';
import { Counter, at } from './motion';
import { Star } from './ornaments';
import { Photo } from './Photo';
import { SpmbInfoLink } from './SpmbInfoLink';

const T = site.portalTheme;
const HERO_SLIDE_MS = 6000;
/** Jarak geser jari minimum agar dihitung sebagai ganti slide, bukan ketukan. */
const SWIPE_PX = 48;

const control = 'grid h-11 w-11 flex-none place-items-center rounded-full bg-white/10 text-white transition-transform hover:-translate-y-0.5';
/** Jeda/putar sengaja halus: jarang dipakai, tetapi wajib ada (WCAG 2.2.2). */
const quietControl = 'grid h-11 w-11 flex-none place-items-center rounded-full text-white/60 transition-colors hover:bg-white/10 hover:text-white focus-visible:bg-white/10 focus-visible:text-white active:bg-white/10 active:text-white';

/** Lebar kolom hero: di ponsel gerbang di atas teks, di layar lebar bersebelahan. */
const gateSize = 'h-[clamp(230px,36svh,330px)] max-w-[270px] sm:h-[clamp(300px,46svh,600px)] sm:max-w-[440px] lg:h-[clamp(500px,74svh,660px)] lg:max-w-[480px]';

/** Bintang khatam bergaris di puncak gerbang: dua persegi bertumpuk 45°. */
function GateStar() {
    return (
        <svg className="gate-star absolute left-1/2 top-[-11%] z-10 -ml-6 -mt-6 h-12 w-12 text-glow-night" viewBox="0 0 40 40" fill="none" stroke="currentColor" strokeWidth="1.6" aria-hidden>
            <rect x="8" y="8" width="24" height="24" />
            <rect x="8" y="8" width="24" height="24" transform="rotate(45 20 20)" />
            <circle cx="20" cy="20" r="4" fill="currentColor" stroke="none" />
        </svg>
    );
}

/** Tiga lengkung sepusat di belakang foto. */
function GateRings() {
    return (
        <svg className="pointer-events-none absolute -left-[13%] -top-[11%] h-[111%] w-[126%] overflow-visible text-glow-night" viewBox="0 0 504 777" preserveAspectRatio="none" fill="none" stroke="currentColor" aria-hidden>
            {[
                'M38 777 V300 C38 175 135 77 252 77 S466 175 466 300 V777',
                'M19 777 V300 C19 160 122 48 252 48 S485 160 485 300 V777',
                'M1 777 V300 C1 145 112 19 252 19 S503 145 503 300 V777',
            ].map((d, i) => (
                <path key={d} d={d} className="gate-ring" style={{ opacity: [0.55, 0.3, 0.16][i], ...at(200 + i * 250) }} />
            ))}
        </svg>
    );
}

/** Judul yang naik per kata setiap kali slide-nya aktif. */
function RisingWords({ text }: { text: string }) {
    return (
        <>
            <span className="sr-only">{text}</span>
            <span aria-hidden>
                {text.split(' ').map((word, i) => (
                    <span key={i}>
                        <span className="word hero-rise" style={at(80 + i * 70)}>{word}</span>{' '}
                    </span>
                ))}
            </span>
        </>
    );
}

/** Tiga ukuran judul: ponsel, tablet, desktop. */
const titleClass = 'hero-title h-display mx-auto mt-6 max-w-[16ch] text-[clamp(30px,8.4vw,34px)] sm:text-[44px] lg:mx-0 lg:text-[clamp(40px,4vw,56px)]';
/** Di ponsel dua tombol selebar sama bertumpuk; mulai tablet berdampingan. */
const actionsClass = 'mx-auto flex max-w-[300px] flex-col gap-3 sm:max-w-none sm:flex-row sm:flex-wrap sm:justify-center lg:mx-0 lg:justify-start';

/** Bintang khatam dan garis memudar di bawah judul; simetris saat teksnya di tengah. */
function TitleOrnament({ delay }: { delay: number }) {
    return (
        <span aria-hidden className="hero-rise mt-4 flex items-center justify-center gap-2.5 text-glow-night lg:justify-start" style={at(delay)}>
            <span className="h-[2px] w-12 rounded-full bg-gradient-to-l from-glow-night to-transparent lg:hidden" />
            <Star size={13} />
            <span className="h-[2px] w-12 rounded-full bg-gradient-to-r from-glow-night to-transparent lg:w-20" />
        </span>
    );
}

/** `:focus-visible` = fokus papan ketik; klik tetikus tidak menahan putaran. */
const isKeyboardFocus = (element: Element) => {
    try {
        return element.matches(':focus-visible');
    } catch {
        return false;
    }
};

/** Chip status SPMB gabungan di atas judul. */
function StatusChip() {
    return <span className="enter chip !bg-white/10 !text-white" style={at(40)}><span className="h-2 w-2 rounded-full bg-glow-night" />{spmbAnnouncement('SPMB', combinedSpmb(units))}</span>;
}

/** Tombol kedua slide: `/#bagian` menggulir di halaman ini, selain itu tautan biasa. */
function SlideLink({ link }: { link: { url: string; label: string } | null }) {
    if (!link) return null;

    return link.url.startsWith('/#')
        ? <button type="button" onClick={() => scrollToId(link.url.slice(2))} className="btn btn-ghost">{link.label}</button>
        : <a href={link.url} className="btn btn-ghost">{link.label}</a>;
}

/**
 * Di ponsel tombol bertumpuk, jadi slide tanpa tautan akan memendekkan hero dan
 * halaman melompat tiap ganti slide. Label slide lain ditumpuk tak terlihat di
 * sel yang sama untuk menahan tingginya; mulai tablet tombol sebaris, tidak perlu.
 */
function SlideLinkSlot({ slides, index }: { slides: typeof site.heroSlides; index: number }) {
    if (!slides.some((s) => s.link)) return null;
    const current = slides[index]?.link ?? null;

    return (
        <div className={`grid ${current ? '' : 'sm:hidden'}`}>
            {slides.map((s, i) => {
                if (!s.link) return null;
                return i === index
                    ? <div key={i} className="grid [grid-area:1/1]"><SlideLink link={s.link} /></div>
                    : <span key={i} aria-hidden className="btn btn-ghost invisible [grid-area:1/1] sm:hidden">{s.link.label}</span>;
            })}
        </div>
    );
}

/** Belum ada slide terbit: judul yayasan dan tombol saja, tanpa carousel. */
function PlainHero() {
    return (
        <section className="night-field on-deep relative -mt-20 overflow-hidden pt-20 text-white">
            <div className="wrap relative pb-20 pt-10 text-center lg:pb-28 lg:pt-16 lg:text-left">
                <StatusChip />
                <h1 className={titleClass}>{site.contact.yayasan}</h1>
                <TitleOrnament delay={140} />
                <div className={`enter mt-9 ${actionsClass}`} style={at(200)}>
                    <SpmbInfoLink className="btn btn-glow" />
                    <button type="button" onClick={() => scrollToId('jenjang')} className="btn btn-ghost">Lihat enam jenjang</button>
                </div>
            </div>
        </section>
    );
}

export function HeroSlider() {
    const slides = site.heroSlides;
    const count = slides.length;
    const rotates = count > 1;
    const [{ index, previous }, setShown] = useState({ index: 0, previous: -1 });
    // Gerak dikurangi: tidak berputar sendiri, pengunjung bisa menyalakannya.
    const [playing, setPlaying] = useState(() => !reduced());
    const [hovered, setHovered] = useState(false);
    const [focused, setFocused] = useState(false);
    const swipeFrom = useRef<number | null>(null);
    const held = hovered || focused;
    // Keterangan di samping usia yayasan = paragraf seksi `angka`.
    const caption = sectionOf(site.sections, 'angka')?.lead;

    const show = (next: (current: number) => number) =>
        setShown((shown) => {
            const to = (next(shown.index) + count) % count;
            return to === shown.index ? shown : { index: to, previous: shown.index };
        });
    const step = (delta: number) => show((current) => current + delta);

    const onPointerDown = (event: RPointerEvent) => {
        swipeFrom.current = event.pointerType === 'mouse' ? null : event.clientX;
    };
    const onPointerUp = (event: RPointerEvent) => {
        if (swipeFrom.current === null) return;
        const moved = event.clientX - swipeFrom.current;
        swipeFrom.current = null;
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
            className="night-field on-deep relative -mt-20 touch-pan-y overflow-hidden pt-20 text-white"
            onPointerDown={onPointerDown}
            onPointerUp={onPointerUp}
            onFocus={(event) => { if (isKeyboardFocus(event.target)) setFocused(true); }}
            onBlur={onBlur}
        >
            <div className="hero-grid wrap relative grid items-end gap-2 pt-4 lg:min-h-[calc(100svh-80px)] lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-12 lg:pt-8">
                {/* Ponsel dan tablet: teks mengikuti sumbu gerbang di atasnya. Desktop: rata kiri di sampingnya. */}
                <div className="self-center pb-14 pt-6 text-center lg:pb-20 lg:text-left">
                    <StatusChip />

                    <div onPointerEnter={() => setHovered(true)} onPointerLeave={() => setHovered(false)}>
                        {/* Semua slide menempati sel yang sama: tinggi mengikuti yang terpanjang, halaman tidak melompat. */}
                        <div className="grid" aria-live={playing ? 'off' : 'polite'}>
                            {slides.map((s, i) => {
                                const on = i === index;
                                const Title = i === 0 ? 'h1' : 'h2';
                                const afterTitle = 140 + s.title.split(' ').length * 70;
                                return (
                                    <div key={i} role={rotates ? 'group' : undefined} aria-roledescription={rotates ? 'slide' : undefined} aria-label={rotates ? `${i + 1} dari ${count}` : undefined} className="hero-slide [grid-area:1/1]" data-on={on} aria-hidden={!on || undefined} inert={!on}>
                                        {/* Ukuran dijaga agar judul terpanjang tetap 3 baris: kontrol muat di layar laptop. */}
                                        <Title className={titleClass}><RisingWords text={judul(s.title)} /></Title>
                                        <TitleOrnament delay={afterTitle} />
                                        <p className="lead hero-rise mx-auto mt-4 max-w-[38ch] text-[16px] text-white/75 sm:max-w-[46ch] sm:text-[17px] lg:mx-0 lg:text-[clamp(17px,1.4vw,19px)]" style={at(afterTitle + 80)}>{s.body}</p>
                                    </div>
                                );
                            })}
                        </div>
                        <div className={`enter mt-7 ${actionsClass}`} style={at(700)}>
                            <SpmbInfoLink className="btn btn-glow" />
                            <SlideLinkSlot slides={slides} index={index} />
                        </div>
                    </div>

                    {rotates && (
                        <div className="enter mt-7 flex items-center justify-center gap-2 lg:justify-start" style={at(820)}>
                            <button type="button" aria-label="Slide sebelumnya" onClick={() => step(-1)} className={control}><ChevronLeft size={20} aria-hidden /></button>
                            <div className="flex items-center">
                                {slides.map((_, i) => (
                                    <button key={i} type="button" aria-label={`Tampilkan slide ${i + 1}`} aria-current={i === index || undefined} onClick={() => show(() => i)} className="grid h-11 w-12 place-items-center px-1">
                                        <span className="block h-[3px] w-full overflow-hidden rounded-full bg-white/20">
                                            {i === index && (
                                                <span
                                                    data-testid="hero-progress"
                                                    className={`block h-full w-full bg-glow-night ${playing ? 'autoplay-bar' : ''} ${held ? 'paused' : ''}`}
                                                    style={{ '--dur': `${HERO_SLIDE_MS}ms` } as CSSProperties}
                                                    onAnimationEnd={() => { if (playing && !held) step(1); }}
                                                />
                                            )}
                                        </span>
                                    </button>
                                ))}
                            </div>
                            <button type="button" aria-label="Slide berikutnya" onClick={() => step(1)} className={control}><ChevronRight size={20} aria-hidden /></button>
                            <button
                                type="button"
                                aria-label={playing ? 'Jeda slide' : 'Putar slide otomatis'}
                                // Permintaan eksplisit untuk memutar mengalahkan jeda karena fokus.
                                onClick={() => { setFocused(false); setPlaying((p) => !p); }}
                                className={quietControl}
                            >
                                {playing ? <Pause size={15} aria-hidden /> : <Play size={15} aria-hidden />}
                            </button>
                        </div>
                    )}
                </div>

                {/* Gerbang lengkung. Di ponsel naik ke atas agar pergantian foto terlihat bersama judulnya. */}
                <div className={`hero-gate relative order-first mx-auto mt-7 w-full lg:order-last lg:mt-12 ${gateSize}`}>
                    <GateRings />
                    <GateStar />
                    <div className="absolute inset-0 overflow-hidden rounded-t-[999px] bg-deep">
                        {slides.map((s, i) => (
                            <div key={i} className="hero-shot absolute inset-0" data-state={i === index ? 'active' : i === previous ? 'previous' : 'idle'} aria-hidden={i !== index || undefined}>
                                {/* Foto pertama dipotong agak ke atas agar wajah tidak terpangkas. */}
                                <Photo image={s.image} alt={s.title} sizes="(min-width: 1024px) 480px, (min-width: 600px) 440px, 270px" theme={T} shape="door" eager kenburns position={i === 0 ? '50% 30%' : undefined} className="h-full w-full" />
                            </div>
                        ))}
                    </div>
                    {caption && (
                        <div className="absolute bottom-3 left-0 z-10 flex items-center gap-2 rounded-2xl bg-white/95 px-3 py-2 sm:-left-8 sm:bottom-6 sm:gap-3 sm:px-5 sm:py-4">
                            <Counter to={yayasanAge()} className="font-display text-[24px] leading-none text-deep sm:text-[30px]" />
                            <span className="max-w-[24ch] whitespace-pre-line text-[12px] leading-snug text-deep/70 sm:text-[14px]">{caption}</span>
                        </div>
                    )}
                </div>
            </div>
        </section>
    );
}

import { useRef, useState, type CSSProperties, type FocusEvent, type PointerEvent as RPointerEvent } from 'react';
import { ChevronLeft, ChevronRight, Pause, Play } from 'lucide-react';
import { heroSlides } from '@/data/hero';
import { site } from '@/data/site';
import { reduced } from '@/lib/reveal';
import { scrollToId } from '@/lib/routing';
import { Counter, at } from './motion';
import { Star, rgb } from './ornaments';
import { Photo } from './Photo';
import { RegisterButton } from './RegisterButton';

const T = site.portalTheme;
const COUNT = heroSlides.length;
const HERO_SLIDE_MS = 6000;
/** Jarak geser jari minimum agar dihitung sebagai ganti slide, bukan ketukan. */
const SWIPE_PX = 48;

const control = 'grid h-11 w-11 flex-none place-items-center rounded-full bg-soft text-head transition-transform hover:-translate-y-0.5';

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

/** `:focus-visible` = fokus papan ketik; klik tetikus tidak menahan putaran. */
const isKeyboardFocus = (element: Element) => {
    try {
        return element.matches(':focus-visible');
    } catch {
        return false;
    }
};

export function HeroSlider() {
    const [{ index, previous }, setShown] = useState({ index: 0, previous: -1 });
    // Gerak dikurangi: tidak berputar sendiri, pengunjung bisa menyalakannya.
    const [playing, setPlaying] = useState(() => !reduced());
    const [hovered, setHovered] = useState(false);
    const [focused, setFocused] = useState(false);
    const swipeFrom = useRef<number | null>(null);
    const held = hovered || focused;
    const slide = heroSlides[index] ?? heroSlides[0]!;

    const show = (next: (current: number) => number) =>
        setShown((shown) => {
            const to = (next(shown.index) + COUNT) % COUNT;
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

    return (
        <section
            aria-roledescription="carousel"
            aria-label="Sorotan Tiara Aksara"
            className="relative touch-pan-y overflow-hidden"
            onPointerDown={onPointerDown}
            onPointerUp={onPointerUp}
            onFocus={(event) => { if (isKeyboardFocus(event.target)) setFocused(true); }}
            onBlur={onBlur}
        >
            <div aria-hidden className="pointer-events-none absolute -right-40 -top-40 h-[720px] w-[720px] rounded-full" style={{ background: `radial-gradient(closest-side, ${rgb(T.brand, 0.12)}, transparent)` }} />
            <div className="wrap relative grid items-center gap-10 pb-20 pt-6 md:pt-10 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:pb-24">
                <div>
                    <span className="enter chip" style={at(40)}><span className="h-2 w-2 rounded-full sheen" />SPMB 2027/2028 sudah dibuka</span>

                    <div onPointerEnter={() => setHovered(true)} onPointerLeave={() => setHovered(false)}>
                        {/* Semua slide menempati sel yang sama: tinggi mengikuti yang terpanjang, halaman tidak melompat. */}
                        <div className="grid" aria-live={playing ? 'off' : 'polite'}>
                            {heroSlides.map((s, i) => {
                                const on = i === index;
                                const Title = i === 0 ? 'h1' : 'h2';
                                const afterTitle = 140 + s.title.split(' ').length * 70;
                                return (
                                    <div key={s.title} role="group" aria-roledescription="slide" aria-label={`${i + 1} dari ${COUNT}`} className="hero-slide [grid-area:1/1]" data-on={on} aria-hidden={!on || undefined} inert={!on}>
                                        {/* Ukuran dijaga agar judul terpanjang tetap 3 baris: kontrol muat di layar laptop. */}
                                        <Title className="h-display mt-6 text-[clamp(40px,4.4vw,62px)] text-head"><RisingWords text={s.title} /></Title>
                                        <p className="lead hero-rise mt-5 max-w-[46ch] text-ink/65" style={at(afterTitle)}>{s.body}</p>
                                    </div>
                                );
                            })}
                        </div>
                        <div className="enter mt-7 flex flex-wrap gap-3" style={at(700)}>
                            <RegisterButton src="hero">Daftar sekarang</RegisterButton>
                            <button type="button" onClick={() => scrollToId(slide.cta.target)} className="btn btn-line">{slide.cta.label}</button>
                        </div>
                    </div>

                    <div className="enter mt-7 flex items-center gap-2" style={at(820)}>
                        <button type="button" aria-label="Slide sebelumnya" onClick={() => step(-1)} className={control}><ChevronLeft size={20} aria-hidden /></button>
                        <div className="flex items-center">
                            {heroSlides.map((s, i) => (
                                <button key={s.title} type="button" aria-label={`Tampilkan slide ${i + 1}`} aria-current={i === index || undefined} onClick={() => show(() => i)} className="grid h-11 w-12 place-items-center px-1">
                                    <span className="block h-1 w-full overflow-hidden rounded-full bg-brand/20">
                                        {i === index && (
                                            <span
                                                data-testid="hero-progress"
                                                className={`block h-full w-full sheen ${playing ? 'autoplay-bar' : ''} ${held ? 'paused' : ''}`}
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
                            className={control}
                        >
                            {playing ? <Pause size={18} aria-hidden /> : <Play size={18} aria-hidden />}
                        </button>
                    </div>
                </div>

                {/* Di ponsel foto naik ke atas agar pergantiannya terlihat bersama judulnya. */}
                <div className="enter relative order-first mx-auto h-[260px] w-full max-w-[560px] sm:h-[460px] lg:order-last lg:h-[clamp(440px,calc(100vh_-_200px),560px)]" style={at(200)}>
                    <div aria-hidden className="pointer-events-none absolute -inset-3 rounded-b-[28px] rounded-t-[999px] border" style={{ borderColor: rgb(T.brand, 0.35) }} />
                    {heroSlides.map((s, i) => (
                        <div key={s.photo} className="hero-shot absolute inset-0" data-state={i === index ? 'active' : i === previous ? 'previous' : 'idle'} aria-hidden={i !== index || undefined}>
                            <Photo k={s.photo} alt={s.alt} theme={T} shape="arch" eager kenburns position={s.position} className="h-full w-full" />
                        </div>
                    ))}
                    <span className="absolute -right-2 top-[8%] z-10 block"><Star size={30} className="spin-slow text-tint" /></span>
                    {[[-3, 30, 0], [101, 58, 900], [88, 101, 1800]].map(([x, y, t]) => (
                        <span key={t} className="twinkle absolute z-10 block" style={{ left: `${x}%`, top: `${y}%`, '--t': t } as CSSProperties}><Star size={12} className="text-tint" /></span>
                    ))}
                    <div data-speed="-0.04" className="absolute -bottom-7 left-3 z-10 sm:-bottom-6 sm:-left-6">
                        <div className="bob flex items-center gap-3 rounded-2xl bg-white/95 px-4 py-2.5 shadow-[0_20px_50px_-20px_rgba(9,40,52,.45)] backdrop-blur sm:px-5 sm:py-4">
                            <Counter to={29} className="font-display text-[30px] leading-none text-deep" />
                            <span className="text-[14px] leading-snug text-deep/70">tahun mendidik,<br />berawal dari sebuah TPA</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}

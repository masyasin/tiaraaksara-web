import { useCallback, useEffect, useState, type CSSProperties, type ReactNode } from 'react';
import { RevealWords } from './motion';
import { FloatingActions } from './FloatingActions';
import { AnnouncementPopup } from './Announcements';
import { useScrollProgress } from '@/lib/reveal';
import { ChevronLeft, ChevronRight, Clock, House, Mail,MapPin, Menu, MessageCircle, Monitor, Moon, Pause, Phone, Play, Quote, Sun, X } from 'lucide-react';
import { site, waLink, whatsappOf } from '@/data/site';
import { affiliates, ownUnits, unitById } from '@/data/units';
import { judul } from '@/lib/judul';
import { mapsSearch, ownBrand, useBrandIcon, type OwnBrand } from '@/lib/brand';
import { brochure, sitePages, type NavItem } from '@/lib/pages';
import { hrefFor, scrollToId, type View } from '@/lib/routing';
import { warnaTerbaca } from '@/lib/contrast';
import { sectionOf } from '@/lib/sections';
import { periodYear, spmbAnnouncement } from '@/lib/spmb';
import { isDarkFor, readStoredMode, setMode, watchSystemPreference, type ThemeMode } from '@/lib/theme';
import { InstallApp } from './InstallApp';
import { Star, rgb } from './ornaments';
import { Logo, Photo } from './Photo';
import { RegisterButton } from './RegisterButton';
import { SiteSearch } from './SiteSearch';
import { AppLinks } from './AppLinks';
import { GoogleMapsIcon, SocialIcon } from './SocialIcon';
import { SpmbInfoLink } from './SpmbInfoLink';
import type { ResponsiveImage, Testimonial, Theme, Unit, UnitId } from '@/types/page-data';

/** Variabel warna satu tema; dipakai bersama kelas `.theme-scope`, juga untuk blok berwarna jenjang lain. */
export function themeVars(theme: Theme): CSSProperties {
    // `--paper`/`--ink` SENGAJA tidak diisi di sini — keduanya global per
    // tema (terang/gelap), diatur `:root`/`.dark` di site.css.
    // `--brand`/`--soft` TIDAK diisi langsung (inline style menang mutlak
    // atas aturan stylesheet apa pun, termasuk `.dark`, sehingga akan
    // membungkam tema gelap) — hanya varian `-light`/`-dark`-nya yang diisi
    // di sini; `--brand`/`--soft` itu sendiri ditentukan murni oleh aturan
    // `.theme-scope`/`.dark .theme-scope` di site.css (07 §2.3), memilih
    // varian sesuai kelas `.dark` pada `<html>`.
    return {
        '--brand-light': theme.brand, '--soft-light': theme.soft,
        '--brand-dark': theme.brandDark, '--soft-dark': theme.softDark,
        // `--cta` = ujung terang tombol utama; TKIT memakai `accentText` demi kontras tulisan putih.
        '--deep': theme.deep, '--cta': theme.accentText ?? theme.brand,
        // Teks sorot kecil berdiri di atas kertas dan latar lembut kartu; dijamin ≥ 4,5:1 di keduanya.
        '--tint-light': warnaTerbaca(theme.brand, theme.soft, theme.deep),
        '--tint-dark': warnaTerbaca(theme.brandDark, theme.softDark, '255 255 255'),
    } as CSSProperties;
}

export function ThemeScope({ theme, children, unit }: { theme: Theme; children: ReactNode; unit?: Unit }) {
    return (
        <div style={themeVars(theme)} className="theme-scope min-h-screen bg-paper text-ink">
            {children}
            <FloatingActions about={unit?.name} whatsapp={whatsappOf(unit).number} />
            <AnnouncementPopup />
        </div>
    );
}

/** Judul seksi: di tengah dengan bintang delapan; `align="left"` bila berbagi baris dengan kendali. */
export function SectionHead({ title, lead, id, className = '', align = 'center' }: { title: string; lead?: string; id?: string; className?: string; align?: 'center' | 'left' }) {
    const center = align === 'center';

    // Blok seksinya belum ada: isinya tetap tampil, tanpa judul kosong.
    if (!title) return null;

    return (
        <div className={`mb-9 max-w-[720px] md:mb-11 ${center ? 'mx-auto text-center' : ''} ${className}`}>
            <h2 id={id} className="reveal-words h-section text-head"><RevealWords text={judul(title)} /></h2>
            <span aria-hidden className={`reveal mt-3 flex items-center gap-3 text-tint ${center ? 'justify-center' : ''}`}>
                {center && <i className="h-px w-10 bg-current opacity-30" />}
                <Star size={12} />
                <i className="h-px w-10 bg-current opacity-30" />
            </span>
            {lead && <p className={`reveal lead mt-3 max-w-[58ch] text-ink/70 ${center ? 'mx-auto' : ''}`} style={{ '--d': 260 } as CSSProperties}>{lead}</p>}
        </div>
    );
}

/** Tautan "selengkapnya" di bawah sebuah seksi. */
export function MoreLink({ href, children }: { href: string; children: ReactNode }) {
    return (
        <p className="reveal mt-10 text-center">
            <a href={href} className="btn btn-line !whitespace-normal py-2 text-center">{children}</a>
        </p>
    );
}

function Brand({ title, sub, light, own, subClassName = 'max-w-[220px] truncate' }: { title?: string; sub?: string; light?: boolean; own?: OwnBrand | null; subClassName?: string }) {
    const identity = site.sections.identitas;
    title = own?.name ?? title ?? (identity?.title || 'Tiara Aksara');
    sub ??= identity?.lead ?? '';
    const faint = light ? 'text-white/70' : 'text-ink/70';

    return (
        <span className="flex items-center min-h-[44px] gap-2 min-[420px]:gap-3 max-[419px]:[&>img]:!h-9 max-[419px]:[&>img]:!w-9 max-[359px]:gap-1.5 max-[359px]:[&>img]:!h-[30px] max-[359px]:[&>img]:!w-[30px]">
            {/* Namanya tertulis di sebelahnya, jadi gambarnya dekoratif. */}
            <Logo size={44} alt="" src={own?.logo} />
            <span className="leading-tight">
                {/* Merek jenjang: sebutannya di atas nama, juga di ponsel. */}
                {own?.kicker && <span className={`block text-[12px] sm:text-[13px] ${faint}`}>{own.kicker}</span>}
                {/* Nama jenjang bermerek lebih panjang: di 360 px ia merapat ke tombol bila 16 px. */}
                <span className={`block font-display text-[16px] font-bold tracking-tight max-[359px]:text-[15px] min-[420px]:text-[18px] lg:max-xl:!text-[16px] xl:text-[20px] ${own ? 'max-[379px]:text-[15px]' : ''} ${light ? 'text-white' : 'text-head'}`}>{title}</span>
                {!own && <span className={`hidden text-[13px] sm:block ${subClassName} ${faint}`}>{sub}</span>}
            </span>
        </span>
    );
}

const THEME_SEQUENCE: ThemeMode[] = ['light', 'dark', 'system'];
const THEME_LABEL: Record<ThemeMode, string> = { light: 'Terang', dark: 'Gelap', system: 'Ikuti perangkat' };

function useThemeMode(): [ThemeMode, () => void] {
    const [mode, setLocalMode] = useState<ThemeMode>(readStoredMode);

    useEffect(() => watchSystemPreference(() => setLocalMode((m) => m)), []);

    const cycle = () => {
        const next = THEME_SEQUENCE[(THEME_SEQUENCE.indexOf(mode) + 1) % THEME_SEQUENCE.length] ?? 'light';
        setMode(next);
        setLocalMode(next);
    };

    return [mode, cycle];
}

/** Toggle tema 3-keadaan (FR-008, 07 §5): Terang → Gelap → Ikuti perangkat. */
function ThemeToggle({ mode, onCycle, light = false }: { mode: ThemeMode; onCycle: () => void; light?: boolean }) {
    const Icon = mode === 'system' ? Monitor : isDarkFor(mode) ? Moon : Sun;

    return (
        <button
            type="button"
            onClick={onCycle}
            aria-label={`Tema: ${THEME_LABEL[mode]}. Tekan untuk ganti.`}
            className={`grid h-11 w-11 flex-none place-items-center rounded-full transition-colors ${light ? 'bg-white/10 text-white' : 'bg-soft text-head'}`}
        >
            <Icon size={18} className="transition-transform duration-200" aria-hidden />
        </button>
    );
}

/** Baris menu ponsel: teks sedang, garis tipis pemisah, panah di kanan. */
const MENU_ROW = 'menu-item flex min-h-[56px] items-center justify-between gap-3 border-b border-line text-left font-display text-[19px] font-semibold';

/** Butir tanpa `href` menggulir ke seksi di halaman ini; dengan `href` berupa tautan. */
export function Navbar({ links, title, sub, view, onDark, current }: { links: NavItem[]; title?: string; sub?: string; view: View; onDark?: boolean; current?: 'spmb' | 'berita' }) {
    // Halaman SPMB dibuka di tab baru, jadi cukup jalan pulang tanpa menu.
    const standalone = current === 'spmb';
    const [open, setOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);
    const unitId = view === 'portal' ? undefined : (view as UnitId);
    const go = (id: string) => { setOpen(false); scrollToId(id); };
    const closeMenu = useCallback(() => setOpen(false), []);
    const solid = scrolled || open;
    // Di atas hero gelap header transparan bertulisan putih sampai digulir.
    const light = !!onDark && !solid;
    const [mode, cycleTheme] = useThemeMode();
    const [mark, setMark] = useState({ x: 0, width: 0, on: false });
    const own = ownBrand(view);
    useBrandIcon(own?.logo);
    const pointAt =(item: HTMLElement) => setMark({ x: item.offsetLeft + 8, width: item.offsetWidth - 16, on: true });
    const unpoint = () => setMark((m) => ({ ...m, on: false }));

    useEffect(() => {
        const on = () => setScrolled(window.scrollY > 24);
        on();
        window.addEventListener('scroll', on, { passive: true });
        return () => window.removeEventListener('scroll', on);
    }, []);

    useEffect(() => {
        if (!open) return;
        const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape') setOpen(false); };
        const onWide = () => { if (window.innerWidth >= 1024) setOpen(false); };
        window.addEventListener('keydown', onKey);
        window.addEventListener('resize', onWide);
        document.documentElement.style.overflow = 'hidden';
        return () => {
            window.removeEventListener('keydown', onKey);
            window.removeEventListener('resize', onWide);
            document.documentElement.style.overflow = '';
        };
    }, [open]);

    return (
        <header data-solid={solid} className={`sticky top-0 z-40 transition-[background-color,box-shadow] duration-300 ${solid ? 'bg-paper shadow-[0_10px_30px_-20px_rgba(9,40,52,.35)]' : 'bg-paper/0'}`}>
            <div className="wrap flex h-[80px] items-center justify-between gap-1 min-[380px]:gap-2 sm:gap-4 lg:max-xl:!gap-2">
                {/* Nama tautan = teks yang terlihat + tujuannya (WCAG 2.5.3). */}
                <a href={hrefFor(view)}>
                    <Brand title={title} sub={sub} light={light} own={own} />
                    <span className="sr-only">, ke beranda</span>
                </a>
                {/* Menu dan tombol tidak menyusut; bila header penuh, judul yang turun baris. */}
                <nav className="relative hidden shrink-0 items-center gap-1 lg:flex lg:max-xl:gap-0" onPointerLeave={unpoint} onBlur={unpoint}>
                    {links.map((l) => {
                        const active = l.id === current;
                        const item = {
                            onPointerEnter: (e: { currentTarget: HTMLElement }) => pointAt(e.currentTarget),
                            onFocus: (e: { currentTarget: HTMLElement }) => pointAt(e.currentTarget),
                            'aria-current': active ? ('page' as const) : undefined,
                            className: `inline-flex min-h-[44px] items-center whitespace-nowrap rounded-full px-2 text-[15px] font-medium transition-colors lg:max-xl:px-1.5 xl:px-3.5 ${active ? 'bg-soft !text-head' : ''} ${light ? 'text-white/80 hover:bg-white/10 hover:text-white' : 'text-ink/70 hover:bg-soft hover:text-head'}`,
                        };

                        return l.href
                            ? <a key={l.id} href={l.href} {...item}>{l.label}</a>
                            : <button key={l.id} type="button" onClick={() => go(l.id)} {...item}>{l.label}</button>;
                    })}
                    {/* Satu garis untuk semua menu: meluncur ke menu yang disorot. */}
                    <span
                        aria-hidden
                        data-testid="nav-indicator"
                        className={`pointer-events-none absolute bottom-1 left-0 h-[2px] w-[100px] origin-left ${light ? 'bg-white' : 'sheen'} transition-[transform,opacity] duration-300 motion-reduce:transition-opacity ${mark.on ? 'opacity-100' : 'opacity-0'}`}
                        style={{ transform: `translateX(${mark.x}px) scaleX(${mark.width / 100})` }}
                    />
                </nav>
                <div className="flex shrink-0 items-center gap-1 max-[359px]:gap-0.5 min-[380px]:gap-1.5 min-[420px]:gap-2 lg:max-xl:gap-1">
                    {view !== 'portal' && (
                        // Di bawah 1024 px ada di menu; sampai 1535 px tinggal ikon rumah agar header muat.
                        <a href={hrefFor('portal')} title="Semua Jenjang" className={`hidden h-11 w-11 flex-none items-center justify-center whitespace-nowrap rounded-full text-[14px] font-medium lg:flex 2xl:w-auto 2xl:bg-transparent 2xl:px-3 ${light ? 'bg-white/10 text-white 2xl:text-white/70 2xl:hover:text-white' : 'bg-soft text-head 2xl:text-ink/70 2xl:hover:text-head'}`}>
                            <House size={18} className="2xl:hidden" aria-hidden />
                            <span className="sr-only 2xl:not-sr-only">Semua Jenjang</span>
                        </a>
                    )}
                    <SiteSearch light={light} onOpen={closeMenu} />
                    <ThemeToggle mode={mode} onCycle={cycleTheme} light={light} />
                    {standalone ? (
                        // Di bawah 360 px tinggal ikon rumah, agar nama yayasan tetap satu baris.
                        <a href={hrefFor(view)} className="btn btn-line !min-h-[44px] !px-3 text-[13px] max-[359px]:!w-11 max-[359px]:!px-0 sm:!px-5 sm:text-[15px]">
                            <House size={18} className="min-[360px]:hidden" aria-hidden />
                            <span className="max-[359px]:sr-only">Beranda</span>
                        </a>
                    ) : view === 'portal' ? (
                        // Di ponsel tombolnya hanya ada di dalam menu (dan di hero).
                        <SpmbInfoLink className={`btn !min-h-[44px] !px-5 text-[15px] max-sm:!hidden ${light ? 'btn-glow' : 'btn-primary'} ${open ? 'max-lg:!hidden' : ''}`} />
                    ) : (
                        // Status "soon" berisi dua tombol: di ponsel semuanya disembunyikan (ada di
                        // menu); di 1024–1279 px hanya label nonaktifnya, agar header muat.
                        <div className="hidden sm:flex lg:max-xl:[&_[aria-disabled]]:hidden">
                            <RegisterButton unit={unitId} src="nav" className={`btn lg:max-xl:!px-3.5 ${light ? 'btn-light' : 'btn-primary'}`} />
                        </div>
                    )}
                    {!standalone && (
                        <button
                            aria-label={open ? 'Tutup menu' : 'Buka menu'}
                            aria-expanded={open}
                            aria-controls="menu-ponsel"
                            onClick={() => setOpen((o) => !o)}
                            className={`relative grid h-11 w-11 place-items-center rounded-full lg:hidden ${light ? 'bg-white/10 text-white' : 'bg-soft text-head'}`}
                        >
                            <span className="swap-icon absolute inset-0 grid place-items-center" data-on={open}><X size={20} /></span>
                            <span className="swap-icon grid place-items-center" data-on={!open}><Menu size={20} /></span>
                        </button>
                    )}
                </div>
            </div>

            {!standalone && <div id="menu-ponsel" className={`menu-panel absolute inset-x-0 top-full h-[calc(100dvh-80px)] overflow-y-auto bg-paper lg:hidden ${open ? 'is-open' : ''}`} inert={!open}>
                <div className="wrap flex flex-col pb-12 pt-1">
                    {links.map((l, i) => {
                        const style = { '--i': i } as CSSProperties;
                        const inner = <>{l.label}<ChevronRight size={18} className="flex-none text-tint" aria-hidden /></>;

                        return l.href
                            ? <a key={l.id} href={l.href} onClick={() => setOpen(false)} style={style} className={`${MENU_ROW} text-head`}>{inner}</a>
                            : <button key={l.id} type="button" onClick={() => go(l.id)} style={style} className={`${MENU_ROW} text-head`}>{inner}</button>;
                    })}
                    {view !== 'portal' && (
                        <a href={hrefFor('portal')} onClick={() => setOpen(false)} style={{ '--i': links.length } as CSSProperties} className={`${MENU_ROW} text-tint`}>
                            Semua Jenjang<ChevronRight size={18} className="flex-none" aria-hidden />
                        </a>
                    )}
                    {view === 'portal' ? (
                        <SpmbInfoLink className="menu-item btn btn-primary mt-7 w-full justify-center" style={{ '--i': links.length + 1 } as CSSProperties} />
                    ) : (
                        <RegisterButton unit={unitId} src="nav" className="menu-item btn btn-primary mt-7 w-full justify-center" />
                    )}
                    <InstallApp className="menu-item mt-4 self-center" style={{ '--i': links.length + 2 } as CSSProperties} />
                </div>
            </div>}
        </header>
    );
}

const AUTOPLAY_MS = 6500;

/** Huruf awal dua kata pertama nama, untuk lencana pengganti foto. */
const inisial = (nama: string) => nama.split(/\s+/).slice(0, 2).map((kata) => kata.charAt(0)).join('').toUpperCase();

const PANAH = 'grid h-11 w-11 flex-none place-items-center rounded-full bg-soft text-head transition-transform hover:-translate-y-0.5 sm:h-12 sm:w-12';

export function Testimonials({ items }: { items: Testimonial[] }) {
    const [i, setI] = useState(0);
    const [paused, setPaused] = useState(false);
    // Dijeda lewat tombol; terpisah dari tahanan sementara karena disorot atau fokus.
    const [stopped, setStopped] = useState(false);
    const held = paused || stopped;
    const n = items.length;
    const go = (d: number) => setI((x) => (x + d + n) % n);
    useEffect(() => {
        if (held || n < 2) return;
        const t = setTimeout(() => setI((x) => (x + 1) % n), AUTOPLAY_MS);
        return () => clearTimeout(t);
    }, [i, held, n]);
    return (
        <div className="reveal kartu-testimoni relative isolate mx-auto max-w-[940px] overflow-hidden px-5 py-8 text-center sm:px-14 sm:py-10"
            onPointerEnter={() => setPaused(true)} onPointerLeave={() => setPaused(false)}
            onFocusCapture={() => setPaused(true)} onBlurCapture={() => setPaused(false)}>
            <div className="grid" aria-live="polite">
                {items.map((t, k) => (
                    <figure key={t.name} className="quote-slide flex flex-col items-center justify-center" data-on={k === i} aria-hidden={k !== i}>
                        <Quote size={40} strokeWidth={1.5} className="text-tint" aria-hidden />
                        <blockquote className="mt-6 max-w-[34ch] text-balance font-display text-[clamp(21px,2.4vw,31px)] leading-[1.45] text-head">{t.summary}</blockquote>
                        <figcaption className="mt-8 flex items-center gap-3 text-left">
                            <span className="lencana-inisial grid h-12 w-12 flex-none place-items-center rounded-full font-display text-[15px] font-bold text-white" aria-hidden>{inisial(t.name)}</span>
                            <span>
                                <span className="block font-semibold text-head">{t.name}</span>
                                <span className="block text-[15px] text-ink/70">{t.role}</span>
                            </span>
                        </figcaption>
                    </figure>
                ))}
            </div>
            <div className="mt-6 flex items-center justify-center gap-2 sm:gap-4">
                <button aria-label="Testimoni sebelumnya" onClick={() => go(-1)} className={PANAH}><ChevronLeft size={20} /></button>
                <span className="relative block h-[3px] w-12 overflow-hidden rounded-full bg-brand/20 sm:w-20" aria-hidden>
                    <span key={i} className={`autoplay-bar absolute inset-0 sheen ${held ? 'paused' : ''}`} style={{ '--dur': `${AUTOPLAY_MS}ms` } as CSSProperties} />
                </span>
                <span className="whitespace-nowrap text-[14px] tabular-nums text-ink/70">{i + 1} / {n}</span>
                <button aria-label="Testimoni berikutnya" onClick={() => go(1)} className={PANAH}><ChevronRight size={20} /></button>
                {n > 1 && (
                    <button
                        type="button"
                        aria-label={stopped ? 'Putar testimoni' : 'Jeda testimoni'}
                        // Permintaan memutar mengalahkan tahanan karena fokus pada tombol ini.
                        onClick={() => { setPaused(false); setStopped((s) => !s); }}
                        className="grid h-11 w-11 flex-none place-items-center rounded-full text-ink/60 transition-colors hover:bg-soft hover:text-head focus-visible:bg-soft focus-visible:text-head active:bg-soft active:text-head"
                    >
                        {stopped ? <Play size={15} aria-hidden /> : <Pause size={15} aria-hidden />}
                    </button>
                )}
            </div>
        </div>
    );
}

/** Panel pendaftaran halaman jenjang; mengikuti status SPMB jenjang itu sendiri. Portal tidak memakainya. */
export function EnrollPanel({ theme, unitName, unit, image }: { theme: Theme; unitName: string; unit: UnitId; image?: ResponsiveImage | null }) {
    const { spmb, sections, whatsapp } = unitById[unit];
    const year = periodYear(spmb.periodLabel).slice(0, 4);
    const msg = `Assalamu'alaikum, saya ingin informasi ${['SPMB', year, unitName].filter(Boolean).join(' ')}.`;
    const section = sectionOf(sections, 'spmb');
    const file = brochure(unit);

    if (!section) return null;

    return (
        <section id="spmb" className="band">
            <div className="wrap">
                <div className="on-deep reveal relative grid overflow-hidden rounded-[36px] text-white lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]" style={{ background: `radial-gradient(120% 120% at 0% 0%, ${rgb(theme.brand)}, ${rgb(theme.deep)} 70%)` }}>
                    <div className="p-8 sm:p-12 lg:p-16">
                        <h2 className="h-section">{judul(spmbAnnouncement('Pendaftaran', spmb))}</h2>
                        <p className="lead mt-5 max-w-[46ch] text-white/75">{[spmb.status !== 'closed' ? section.title : '', section.lead].filter(Boolean).join(' ')}</p>
                        {site.spmbSteps.length > 0 && (
                            <ol className="mt-9 grid gap-3 sm:grid-cols-2">
                                {site.spmbSteps.map((s, k) => (
                                    <li key={k} className="flex items-center gap-3 text-[15px] text-white/85">
                                        <span className="grid h-8 w-8 flex-none place-items-center rounded-full bg-white font-display text-[15px] text-deep">{k + 1}</span>
                                        {s}
                                    </li>
                                ))}
                            </ol>
                        )}
                        <div className="mt-10 flex flex-wrap gap-3">
                            <RegisterButton unit={unit} src="panel" className="btn btn-light">Isi formulir pendaftaran</RegisterButton>
                            <a href={waLink(msg, whatsappOf({ whatsapp }).number)} target="_blank" rel="noreferrer" className="btn border border-white/30 text-white hover:bg-white/10">Tanya lewat WhatsApp</a>
                        </div>
                        {file && (
                            <p className="mt-4 text-[14px]">
                                <a className="inline-flex min-h-[44px] items-center text-white/75 underline underline-offset-4 hover:text-white" href={file.href} target={file.external ? '_blank' : undefined} rel={file.external ? 'noreferrer' : undefined}>Unduh brosur dan biaya</a>
                            </p>
                        )}
                    </div>
                    <div className="relative hidden min-h-[420px] p-8 lg:block">
                        <Photo image={image} sizes="460px" alt={`Suasana ${unitName}`} theme={theme} shape="arch" className="absolute inset-y-10 right-10 left-6" />
                    </div>
                </div>
            </div>
        </section>
    );
}

function FooterHeading({ children }: { children: ReactNode }) {
    return (
        <h3 className="font-display text-[19px] text-glow">
            {children}
            <span className="mt-3 block h-px w-8 bg-glow/40" aria-hidden />
        </h3>
    );
}

const contactRows = (whatsappLabel: string) => [
    { k: 'Telepon', v: site.contact.phone, Icon: Phone },
    { k: 'WhatsApp', v: whatsappLabel, Icon: MessageCircle },
    { k: 'Email', v: site.contact.email, Icon: Mail },
    { k: 'Jam layanan', v: site.contact.hours, Icon: Clock },
];

const FOOTER_UNIT = 'inline-flex min-h-[34px] items-center whitespace-nowrap text-white/75 transition-colors hover:text-white aria-[current=page]:text-glow';

export function Footer({ theme, view }: { theme: Theme; view: View }) {
    // Jenjang bermerek sendiri tidak memakai teks, media sosial, dan aplikasi Tiara Aksara.
    const own = ownBrand(view);
    const about = own && view !== 'portal' ? unitById[view].tagline : sectionOf(site.sections, 'footer')?.lead;
    const socials = own ? (own.instagram ? [{ label: 'Instagram', href: own.instagram }] : []) : site.contact.socials;
    const holder = own?.holder || site.contact.yayasan;
    const address = own?.address || site.contact.address;
    const maps = own?.address ? mapsSearch(own.address) : site.contact.maps;
    const pages = sitePages();
    // Di halaman lembaga terkait, "terkait"-nya adalah sekolah-sekolah yayasan.
    const affiliated = view !== 'portal' && !!unitById[view].affiliated;
    const terkait = affiliated ? ownUnits : affiliates;
    const terkaitHref = (u: Unit) => (u.affiliated ? sectionOf(site.sections, 'lembaga-terkait')?.link : undefined) ?? hrefFor(u.id);

    return (
        <footer id="kontak" className="text-white" style={{ background: view === 'portal' ? 'rgb(var(--night))' : rgb(theme.deep) }}>
            <div className="wrap grid gap-x-10 gap-y-14 py-20 md:grid-cols-2 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,0.85fr)_minmax(0,1fr)_minmax(0,1.15fr)]">
                <div>
                    <Brand sub={site.contact.yayasan} subClassName="max-w-[260px]" own={own} light />
                    {about && <p className="mt-6 max-w-[40ch] text-[15px] leading-relaxed text-white/65">{about}</p>}
                    <div className="mt-7 flex flex-wrap gap-2.5">
                        {socials.map((s) => (
                            <a key={s.label} href={s.href} target="_blank" rel="noreferrer" aria-label={s.label} title={s.label} className="grid h-11 w-11 place-items-center rounded-full border border-white/15 transition-[border-color,translate] duration-300 hover:-translate-y-0.5 hover:border-glow/70">
                                <SocialIcon label={s.label} />
                            </a>
                        ))}
                    </div>
                    {!own && <AppLinks />}
                </div>
                <div>
                    {!affiliated && (
                        <div className="mb-8">
                            <FooterHeading>Jenjang</FooterHeading>
                            {/* Di ponsel nama-nama pendek ini bersanding, agar tidak memanjang ke bawah. */}
                            <ul aria-label="Jenjang" className="mt-5 grid grid-cols-3 gap-x-4 gap-y-1 text-[15px] md:grid-cols-1">
                                {ownUnits.map((u) => (
                                    <li key={u.id}><a href={hrefFor(u.id)} aria-current={view === u.id ? 'page' : undefined} className={FOOTER_UNIT}>{u.short}</a></li>
                                ))}
                            </ul>
                        </div>
                    )}
                    <FooterHeading>Lembaga Terkait</FooterHeading>
                    <ul aria-label="Lembaga Terkait"className={`mt-5 grid gap-x-4 gap-y-1 text-[15px] ${affiliated ? 'grid-cols-3 md:grid-cols-1' : 'grid-cols-1'}`}>
                        {terkait.map((u) => (
                            <li key={u.id}><a href={terkaitHref(u)} className={`${FOOTER_UNIT} ${affiliated ? '' : '!whitespace-normal'}`}>{affiliated ? u.short : u.name}</a></li>
                        ))}
                    </ul>
                </div>
                <div>
                    <FooterHeading>Alamat</FooterHeading>
                    <p className="mt-5 flex gap-2.5 text-[15px] leading-relaxed text-white/75"><MapPin size={17} className="mt-0.5 flex-none text-glow/70" aria-hidden />{address}</p>
                    <a href={maps} target="_blank" rel="noreferrer" className="mt-3 inline-flex min-h-[44px] items-center gap-2.5 text-[14px] font-medium text-glow underline-offset-4 hover:underline"><GoogleMapsIcon />Buka di Google Maps</a>
                </div>
                <div>
                    <FooterHeading>Hubungi Kami</FooterHeading>
                    <dl className="mt-5 grid gap-4 text-[15px]">
                        {/* `dt`/`dd` anak langsung pembungkus `dl`; ikon diletakkan di dalam `dt`. */}
                        {contactRows(whatsappOf(view === 'portal' ? undefined : unitById[view]).label).map(({ k, v, Icon }) => (
                            <div key={k} className="relative pl-[27px]">
                                <dt className="text-[12px] uppercase tracking-wider text-white/70"><Icon size={17} className="absolute left-0 top-0.5 text-glow/70" aria-hidden />{k}</dt>
                                <dd className="text-balance break-words text-white/90">{k === 'Email' ? <>{v.split('@')[0]}@<wbr />{v.split('@')[1]}</> : v}</dd>
                            </div>
                        ))}
                    </dl>
                </div>
            </div>
            {pages.length > 0 && (
                <nav aria-label="Halaman" className="border-t border-white/10">
                    <ul className="wrap flex flex-wrap gap-x-6 py-3 text-[15px]">
                        {pages.map((p) => (
                            <li key={p.id}><a href={p.path} className="inline-flex min-h-[44px] items-center text-white/75 transition-colors hover:text-white">{p.label}</a></li>
                        ))}
                    </ul>
                </nav>
            )}
            <div className="border-t border-white/10">
                {/* Ruang untuk tombol melayang (FloatingActions): bawah untuk pil chat, kanan untuk
                    panah naik yang lebih tinggi. Di atas 1400 px tepi `.wrap` sudah cukup jauh.
                    Di ponsel ruangnya sama di kiri dan kanan agar teksnya benar-benar di tengah. */}
                <div className="wrap flex flex-wrap items-center justify-between gap-3 pb-24 pt-6 text-[13px] text-white/70 max-[1399px]:pr-20 max-sm:flex-col max-sm:px-[72px] max-sm:text-center">
                    <span>© {new Date().getFullYear()} {holder}</span>
                    <span>
                        Dikembangkan oleh{' '}
                        <a href="https://sintechabadi.com/" target="_blank" rel="noopener noreferrer" className="whitespace-nowrap font-medium text-white/90 underline-offset-4 hover:text-white hover:underline">PT Sintech Berkah Abadi</a>
                    </span>
                </div>
            </div>
        </footer>
    );
}

/** Di luar `ThemeScope`, jadi warnanya diberikan langsung; `brandDark` terbaca di tema terang maupun gelap. */
export function ScrollProgress({ theme }: { theme: Theme }) {
    const ref = useScrollProgress();
    return <div ref={ref} aria-hidden className="scroll-progress sheen" style={{ '--brand': theme.brandDark } as CSSProperties} />;
}

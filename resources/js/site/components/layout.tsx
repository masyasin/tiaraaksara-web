import { useEffect, useState, type CSSProperties, type ReactNode } from 'react';
import { RevealWords } from './motion';
import { useScrollProgress } from '@/lib/reveal';
import { ChevronLeft, ChevronRight, Clock, Mail, MapPin, Menu, MessageCircle, Monitor, Moon, Phone, Sun, X } from 'lucide-react';
import { site, waLink } from '@/data/site';
import { unitById, units } from '@/data/units';
import { domainFor, hrefFor, scrollToId, type View } from '@/lib/routing';
import { combinedSpmb, periodYear, spmbAnnouncement } from '@/lib/spmb';
import { isDarkFor, readStoredMode, setMode, watchSystemPreference, type ThemeMode } from '@/lib/theme';
import { InstallApp } from './InstallApp';
import { Star, rgb } from './ornaments';
import { Logo, Photo } from './Photo';
import { RegisterButton } from './RegisterButton';
import { SocialIcon } from './SocialIcon';
import { SpmbInfoLink } from './SpmbInfoLink';
import type { ResponsiveImage, Testimonial, Theme, UnitId } from '@/types/page-data';

export function ThemeScope({ theme, children }: { theme: Theme; children: ReactNode }) {
    // `--paper`/`--ink` SENGAJA tidak diisi di sini — keduanya global per
    // tema (terang/gelap), diatur `:root`/`.dark` di site.css.
    // `--brand`/`--soft` TIDAK diisi langsung (inline style menang mutlak
    // atas aturan stylesheet apa pun, termasuk `.dark`, sehingga akan
    // membungkam tema gelap) — hanya varian `-light`/`-dark`-nya yang diisi
    // di sini; `--brand`/`--soft` itu sendiri ditentukan murni oleh aturan
    // `.theme-scope`/`.dark .theme-scope` di site.css (07 §2.3), memilih
    // varian sesuai kelas `.dark` pada `<html>`.
    const style = {
        '--brand-light': theme.brand, '--soft-light': theme.soft,
        '--brand-dark': theme.brandDark, '--soft-dark': theme.softDark,
        // `--cta` = ujung terang tombol utama; TKIT memakai `accentText` demi kontras tulisan putih.
        '--deep': theme.deep, '--cta': theme.accentText ?? theme.brand,
    } as CSSProperties;
    return <div style={style} className="theme-scope min-h-screen bg-paper text-ink">{children}</div>;
}

/** Judul seksi: di tengah dengan bintang delapan; `align="left"` bila berbagi baris dengan kendali. */
export function SectionHead({ title, lead, id, className = '', align = 'center' }: { title: string; lead?: string; id?: string; className?: string; align?: 'center' | 'left' }) {
    const center = align === 'center';

    return (
        <div className={`mb-9 max-w-[720px] md:mb-11 ${center ? 'mx-auto text-center' : ''} ${className}`}>
            <h2 id={id} className="reveal-words h-section text-head"><RevealWords text={title} /></h2>
            <span aria-hidden className={`reveal mt-3 flex items-center gap-3 text-tint ${center ? 'justify-center' : ''}`}>
                {center && <i className="h-px w-10 bg-current opacity-30" />}
                <Star size={12} />
                <i className="h-px w-10 bg-current opacity-30" />
            </span>
            {lead && <p className={`reveal lead mt-3 max-w-[58ch] text-ink/65 ${center ? 'mx-auto' : ''}`} style={{ '--d': 260 } as CSSProperties}>{lead}</p>}
        </div>
    );
}

function Brand({ theme, title = 'Tiara Aksara', sub = 'Sekolah Islam di Kota Tangerang', light, subClassName = 'max-w-[220px] truncate' }: { theme: Theme; title?: string; sub?: string; light?: boolean; subClassName?: string }) {
    return (
        <span className="flex items-center min-h-[44px] gap-2 min-[420px]:gap-3 max-[419px]:[&>img]:!h-9 max-[419px]:[&>img]:!w-9">
            <Logo size={44} theme={theme} />
            <span className="leading-tight">
                <span className={`block font-display text-[16px] font-bold tracking-tight min-[420px]:text-[18px] xl:text-[20px] ${light ? 'text-white' : 'text-head'}`}>{title}</span>
                <span className={`hidden text-[13px] sm:block ${subClassName} ${light ? 'text-white/70' : 'text-ink/55'}`}>{sub}</span>
            </span>
        </span>
    );
}

const THEME_SEQUENCE: ThemeMode[] = ['light', 'dark', 'system'];
const THEME_LABEL: Record<ThemeMode, string> = { light: 'Terang', dark: 'Gelap', system: 'Ikuti perangkat' };

/** Mode tema dipegang Navbar, agar pengalih di header dan di menu selalu sama. */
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
function ThemeToggle({ mode, onCycle, light = false, className = '' }: { mode: ThemeMode; onCycle: () => void; light?: boolean; className?: string }) {
    const Icon = mode === 'system' ? Monitor : isDarkFor(mode) ? Moon : Sun;

    return (
        <button
            type="button"
            onClick={onCycle}
            aria-label={`Tema: ${THEME_LABEL[mode]}. Tekan untuk ganti.`}
            className={`h-11 w-11 flex-none place-items-center rounded-full transition-colors ${light ? 'bg-white/10 text-white' : 'bg-soft text-head'} ${className || 'grid'}`}
        >
            <Icon size={18} className="transition-transform duration-200" aria-hidden />
        </button>
    );
}

export function Navbar({ theme, links, title, sub, view, onDark, current }: { theme: Theme; links: { id: string; label: string }[]; title?: string; sub?: string; view: View; onDark?: boolean; current?: 'spmb' }) {
    // Halaman SPMB tak punya jangkar beranda maupun tautan ke dirinya sendiri: cukup jalan pulang.
    const standalone = current === 'spmb';
    const [open, setOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);
    const unitId = view === 'portal' ? undefined : (view as UnitId);
    const go = (id: string) => { setOpen(false); scrollToId(id); };
    const solid = scrolled || open;
    // Di atas hero gelap header transparan bertulisan putih sampai digulir.
    const light = !!onDark && !solid;
    const [mode, cycleTheme] = useThemeMode();
    const [mark, setMark] = useState({ x: 0, width: 0, on: false });
    const pointAt = (item: HTMLElement) => setMark({ x: item.offsetLeft + 8, width: item.offsetWidth - 16, on: true });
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
            <div className="wrap flex h-[80px] items-center justify-between gap-2 min-[420px]:gap-4">
                <a href={hrefFor('portal')} aria-label="Ke beranda">
                    <Brand theme={theme} title={title} sub={sub} light={light} />
                </a>
                {/* Menu dan tombol tidak menyusut; bila header penuh, judul yang turun baris. */}
                <nav className="relative hidden shrink-0 items-center gap-1 lg:flex" onPointerLeave={unpoint} onBlur={unpoint}>
                    {links.map((l) => (
                        <button key={l.id} onClick={() => go(l.id)} onPointerEnter={(e) => pointAt(e.currentTarget)} onFocus={(e) => pointAt(e.currentTarget)} className={`min-h-[44px] whitespace-nowrap rounded-full px-2 text-[15px] font-medium transition-colors xl:px-3.5 ${light ? 'text-white/80 hover:bg-white/10 hover:text-white' : 'text-ink/70 hover:bg-soft hover:text-head'}`}>
                            {l.label}
                        </button>
                    ))}
                    {/* Satu garis untuk semua menu: meluncur ke menu yang disorot. */}
                    <span
                        aria-hidden
                        data-testid="nav-indicator"
                        className={`pointer-events-none absolute bottom-1 left-0 h-[2px] w-[100px] origin-left ${light ? 'bg-white' : 'sheen'} transition-[transform,opacity] duration-300 motion-reduce:transition-opacity ${mark.on ? 'opacity-100' : 'opacity-0'}`}
                        style={{ transform: `translateX(${mark.x}px) scaleX(${mark.width / 100})` }}
                    />
                </nav>
                <div className="flex shrink-0 items-center gap-2">
                    {view !== 'portal' && (
                        <a href={hrefFor('portal')} className={`hidden min-h-[44px] items-center whitespace-nowrap px-3 text-[14px] font-medium 2xl:flex ${light ? 'text-white/70 hover:text-white' : 'text-ink/60 hover:text-head'}`}>Semua jenjang</a>
                    )}
                    <ThemeToggle mode={mode} onCycle={cycleTheme} light={light} className={standalone ? '' : 'hidden min-[420px]:grid'} />
                    {standalone ? (
                        <a href={hrefFor('portal')} className="btn btn-line">Beranda</a>
                    ) : view === 'portal' ? (
                        <SpmbInfoLink className={`btn !min-h-[44px] !px-3 text-[13px] sm:!px-5 sm:text-[15px] ${light ? 'btn-glow' : 'btn-primary'}`} />
                    ) : (
                        // Status "soon" berisi dua tombol: di ponsel semuanya disembunyikan (ada di
                        // menu); di 1024–1279 px hanya label nonaktifnya, agar header muat.
                        <div className="hidden sm:flex lg:max-xl:[&_[aria-disabled]]:hidden">
                            <RegisterButton unit={unitId} src="nav" className={`btn ${light ? 'btn-light' : 'btn-primary'}`} />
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
                <div className="wrap flex flex-col pb-12 pt-2">
                    {links.map((l, i) => (
                        <button key={l.id} onClick={() => go(l.id)} style={{ '--i': i } as CSSProperties} className="menu-item py-3.5 text-left font-display text-[30px] text-head">{l.label}</button>
                    ))}
                    {view !== 'portal' && (
                        <a href={hrefFor('portal')} onClick={() => setOpen(false)} style={{ '--i': links.length } as CSSProperties} className="menu-item py-3.5 font-display text-[30px] text-tint">Semua jenjang</a>
                    )}
                    {view === 'portal' ? (
                        <SpmbInfoLink className="menu-item btn btn-primary mt-8 self-start" style={{ '--i': links.length + 1 } as CSSProperties} />
                    ) : (
                        <RegisterButton unit={unitId} src="nav" className="menu-item btn btn-primary mt-8 self-start" />
                    )}
                    <InstallApp className="menu-item mt-4 self-start" style={{ '--i': links.length + 2 } as CSSProperties} />
                    <div className="menu-item mt-6 flex items-center gap-3 text-[15px] text-ink/70 min-[420px]:hidden" style={{ '--i': links.length + 3 } as CSSProperties}>
                        <ThemeToggle mode={mode} onCycle={cycleTheme} />
                        Tampilan {THEME_LABEL[mode].toLowerCase()}
                    </div>
                </div>
            </div>}
        </header>
    );
}

const AUTOPLAY_MS = 6500;

export function Testimonials({ items }: { items: Testimonial[] }) {
    const [i, setI] = useState(0);
    const [paused, setPaused] = useState(false);
    const n = items.length;
    const go = (d: number) => setI((x) => (x + d + n) % n);
    useEffect(() => {
        if (paused || n < 2) return;
        const t = setTimeout(() => setI((x) => (x + 1) % n), AUTOPLAY_MS);
        return () => clearTimeout(t);
    }, [i, paused, n]);
    return (
        <div className="reveal grid gap-10 md:grid-cols-[minmax(0,1fr)_auto] md:items-end"
            onPointerEnter={() => setPaused(true)} onPointerLeave={() => setPaused(false)}
            onFocusCapture={() => setPaused(true)} onBlurCapture={() => setPaused(false)}>
            <div className="grid" aria-live="polite">
                {items.map((t, k) => (
                    <figure key={t.name} className="quote-slide" data-on={k === i} aria-hidden={k !== i}>
                        <Star size={22} className="text-tint" />
                        <blockquote className="mt-6 max-w-[30ch] font-display text-[clamp(26px,3.2vw,40px)] leading-[1.25] text-head">{t.summary}</blockquote>
                        <figcaption className="mt-8">
                            <span className="block font-semibold text-head">{t.name}</span>
                            <span className="text-[15px] text-ink/60">{t.role}</span>
                        </figcaption>
                    </figure>
                ))}
            </div>
            <div className="flex items-center gap-4">
                <span className="relative block h-[2px] w-20 overflow-hidden rounded-full bg-brand/20" aria-hidden>
                    <span key={i} className={`autoplay-bar absolute inset-0 sheen ${paused ? 'paused' : ''}`} style={{ '--dur': `${AUTOPLAY_MS}ms` } as CSSProperties} />
                </span>
                <span className="text-[14px] tabular-nums text-ink/50">{i + 1} / {n}</span>
                <button aria-label="Testimoni sebelumnya" onClick={() => go(-1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-deep shadow-[0_8px_24px_-12px_rgba(9,40,52,.4)] transition-transform hover:-translate-y-0.5"><ChevronLeft size={20} /></button>
                <button aria-label="Testimoni berikutnya" onClick={() => go(1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-deep shadow-[0_8px_24px_-12px_rgba(9,40,52,.4)] transition-transform hover:-translate-y-0.5"><ChevronRight size={20} /></button>
            </div>
        </div>
    );
}

/** `photo` = foto bawaan situs (portal); `image` = foto media library (unit). */
export function EnrollPanel({ theme, unitName, unit, photo, image }: { theme: Theme; unitName?: string; unit?: UnitId; photo?: string; image?: ResponsiveImage | null }) {
    // Halaman unit mengikuti statusnya sendiri; portal memakai status gabungan (BR-002).
    const spmb = unit ? unitById[unit].spmb : combinedSpmb(units);
    const year = periodYear(spmb.periodLabel).slice(0, 4);
    const msg = `Assalamu'alaikum, saya ingin informasi ${['SPMB', year, unitName ?? 'Tiara Aksara'].filter(Boolean).join(' ')}.`;
    const seats = unitName ? `Kursi ${unitName} terbatas. ` : 'Kursi setiap jenjang terbatas. ';
    const brosur = <a className="underline underline-offset-4 hover:text-white" href={site.contact.brochure} target="_blank" rel="noreferrer">tiaraaksara.sch.id/ppdb</a>;

    // Portal: kubah malam berlengkung, satu pintu ke halaman Informasi SPMB (07 §4).
    if (!unit) {
        return (
            <section id="spmb" className="pb-[clamp(48px,6vw,80px)] pt-2">
                <div className="wrap">
                    <div className="dome night-field on-deep reveal relative overflow-hidden px-[7%] pb-16 text-center text-white sm:pb-20">
                        <svg className="pointer-events-none absolute inset-0 h-full w-full text-glow-night opacity-20" viewBox="0 0 1200 620" preserveAspectRatio="xMidYMax slice" fill="none" stroke="currentColor" aria-hidden>
                            <path d="M250 620V350C250 170 420 40 600 40S950 170 950 350V620" />
                            <path d="M180 620V350C180 130 380 -20 600 -20s420 150 420 370V620" />
                            <path d="M320 620V350C320 210 450 100 600 100s280 110 280 250V620" />
                        </svg>
                        <div className="relative">
                            <h2 className="h-section mx-auto max-w-[18ch]">{spmbAnnouncement('Pendaftaran', spmb)}</h2>
                            <p className="lead mx-auto mt-5 max-w-[50ch] text-white/75">{spmb.status !== 'closed' && seats}Tim kami siap membantu dari konsultasi sampai kunjungan sekolah.</p>
                            {site.spmbSteps.length > 0 && (
                                // `auto-fit`: 3 atau 4 langkah sama-sama mengisi lebar tanpa kolom kosong.
                                <ol className="mt-12 grid grid-cols-[repeat(auto-fit,minmax(130px,1fr))] gap-5">
                                    {site.spmbSteps.map((s, k) => (
                                        <li key={k} className="border-t border-white/20 pt-4 text-[15px] font-semibold">
                                            <span className="mb-2 block font-display text-[30px] font-bold leading-none text-glow-night">{k + 1}</span>
                                            {s}
                                        </li>
                                    ))}
                                </ol>
                            )}
                            <div className="mt-11 flex flex-wrap justify-center gap-3">
                                <SpmbInfoLink className="btn btn-glow" />
                                <a href={waLink(msg)} target="_blank" rel="noreferrer" className="btn btn-ghost">Tanya lewat WhatsApp</a>
                            </div>
                            <p className="mt-6 text-[14px] text-white/60">Brosur dan biaya: {brosur}</p>
                        </div>
                    </div>
                </div>
            </section>
        );
    }

    return (
        <section id="spmb" className="band">
            <div className="wrap">
                <div className="on-deep reveal relative grid overflow-hidden rounded-[36px] text-white lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]" style={{ background: `radial-gradient(120% 120% at 0% 0%, ${rgb(theme.brand)}, ${rgb(theme.deep)} 70%)` }}>
                    <div className="p-8 sm:p-12 lg:p-16">
                        <h2 className="h-section">{spmbAnnouncement('Pendaftaran', spmb)}</h2>
                        <p className="lead mt-5 max-w-[46ch] text-white/75">{spmb.status !== 'closed' && seats}Tim kami siap membantu dari konsultasi sampai kunjungan sekolah.</p>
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
                            <a href={waLink(msg)} target="_blank" rel="noreferrer" className="btn border border-white/30 text-white hover:bg-white/10">Tanya lewat WhatsApp</a>
                        </div>
                        <p className="mt-6 text-[14px] text-white/55">Brosur dan biaya: {brosur}</p>
                    </div>
                    <div className="relative hidden min-h-[420px] p-8 lg:block">
                        <Photo k={photo} image={image} sizes="460px" alt="Suasana sekolah Tiara Aksara" theme={theme} shape="arch" className="absolute inset-y-10 right-10 left-6" />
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

const CONTACT_ROWS = [
    { k: 'Telepon', v: site.contact.phone, Icon: Phone },
    { k: 'WhatsApp', v: site.contact.whatsappLabel, Icon: MessageCircle },
    { k: 'Email', v: site.contact.email, Icon: Mail },
    { k: 'Jam layanan', v: site.contact.hours, Icon: Clock },
] as const;

export function Footer({ theme, view }: { theme: Theme; view: View }) {
    return (
        <footer id="kontak" className="text-white" style={{ background: view === 'portal' ? 'rgb(var(--night))' : rgb(theme.deep) }}>
            <div className="wrap grid gap-x-10 gap-y-14 py-20 md:grid-cols-2 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,0.85fr)_minmax(0,1fr)_minmax(0,1.15fr)]">
                <div>
                    <Brand theme={theme} sub={site.contact.yayasan} subClassName="max-w-[260px]" light />
                    <p className="mt-6 max-w-[40ch] text-[15px] leading-relaxed text-white/65">Sekolah Islam ramah anak berbasis Multiple Intelligence di Kota Tangerang, sejak 1997.</p>
                    <div className="mt-7 flex flex-wrap gap-2.5">
                        {site.contact.socials.map((s) => (
                            <a key={s.label} href={s.href} target="_blank" rel="noreferrer" aria-label={s.label} title={s.label} className="grid h-11 w-11 place-items-center rounded-full border border-white/15 text-white/75 transition-colors duration-300 hover:border-glow/70 hover:text-glow">
                                <SocialIcon label={s.label} />
                            </a>
                        ))}
                    </div>
                </div>
                <div className="lg:border-l lg:border-white/10 lg:pl-10">
                    <FooterHeading>Jenjang</FooterHeading>
                    <ul className="mt-5 grid gap-1 text-[15px]">
                        {units.map((u) => (
                            <li key={u.id}><a href={hrefFor(u.id)} aria-current={view === u.id ? 'page' : undefined} className="inline-flex min-h-[34px] items-center whitespace-nowrap text-white/75 transition-colors hover:text-white aria-[current=page]:text-glow">{u.short}</a></li>
                        ))}
                    </ul>
                </div>
                <div className="lg:border-l lg:border-white/10 lg:pl-10">
                    <FooterHeading>Alamat</FooterHeading>
                    <p className="mt-5 flex gap-2.5 text-[15px] leading-relaxed text-white/75"><MapPin size={17} className="mt-0.5 flex-none text-glow/70" aria-hidden />{site.contact.address}</p>
                    <a href={site.contact.maps} target="_blank" rel="noreferrer" className="mt-3 inline-flex min-h-[44px] items-center text-[14px] font-medium text-glow underline-offset-4 hover:underline">Buka di Google Maps</a>
                </div>
                <div className="lg:border-l lg:border-white/10 lg:pl-10">
                    <FooterHeading>Hubungi kami</FooterHeading>
                    <dl className="mt-5 grid gap-4 text-[15px]">
                        {CONTACT_ROWS.map(({ k, v, Icon }) => (
                            <div key={k} className="flex items-start gap-2.5">
                                <Icon size={17} className="mt-0.5 flex-none text-glow/70" aria-hidden />
                                <div>
                                    <dt className="text-[12px] uppercase tracking-wider text-white/45">{k}</dt>
                                    <dd className="text-balance break-words text-white/90">{k === 'Email' ? <>{v.split('@')[0]}@<wbr />{v.split('@')[1]}</> : v}</dd>
                                </div>
                            </div>
                        ))}
                    </dl>
                </div>
            </div>
            <div className="border-t border-white/10">
                <div className="wrap flex flex-wrap items-center justify-between gap-3 py-6 text-[13px] text-white/50">
                    <span>© {new Date().getFullYear()} {site.contact.yayasan}</span>
                    <span>{domainFor(view)}</span>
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

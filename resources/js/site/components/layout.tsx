import { useEffect, useRef, useState, type CSSProperties, type ReactNode } from 'react';
import { RevealWords } from './motion';
import { useScrollProgress } from '@/lib/reveal';
import { ChevronDown, ChevronLeft, ChevronRight, Clock, Mail, MapPin, Menu, MessageCircle, Monitor, Moon, Phone, Sun, X } from 'lucide-react';
import { site, waLink } from '@/data/site';
import { units } from '@/data/units';
import { domainFor, hrefFor, scrollToId, type View } from '@/lib/routing';
import { isDarkFor, readStoredMode, setMode, watchSystemPreference, type ThemeMode } from '@/lib/theme';
import { Star, rgb } from './ornaments';
import { Logo, Photo } from './Photo';
import { RegisterButton } from './RegisterButton';
import { SocialIcon } from './SocialIcon';
import type { Testimonial, Theme, UnitId } from '@/types/page-data';

export function ThemeScope({ theme, children }: { theme: Theme; children: ReactNode }) {
    // `--paper`/`--ink`/`--gold` SENGAJA tidak diisi di sini — ketiganya
    // global per tema (terang/gelap), diatur `:root`/`.dark` di site.css.
    // `--brand`/`--soft` TIDAK diisi langsung (inline style menang mutlak
    // atas aturan stylesheet apa pun, termasuk `.dark`, sehingga akan
    // membungkam tema gelap) — hanya varian `-light`/`-dark`-nya yang diisi
    // di sini; `--brand`/`--soft` itu sendiri ditentukan murni oleh aturan
    // `.theme-scope`/`.dark .theme-scope` di site.css (07 §2.3), memilih
    // varian sesuai kelas `.dark` pada `<html>`.
    const style = {
        '--brand-light': theme.brand, '--soft-light': theme.soft,
        '--brand-dark': theme.brandDark, '--soft-dark': theme.softDark,
        '--deep': theme.deep, '--accent': theme.accent,
    } as CSSProperties;
    return <div style={style} className="theme-scope min-h-screen bg-paper text-ink">{children}</div>;
}

export function SectionHead({ title, lead, id, className = '' }: { title: string; lead?: string; id?: string; className?: string }) {
    return (
        <div className={`mb-12 max-w-[720px] md:mb-16 ${className}`}>
            <h2 id={id} className="reveal-words h-section text-head"><RevealWords text={title} /></h2>
            {lead && <p className="reveal lead mt-5 max-w-[58ch] text-ink/65" style={{ '--d': 260 } as CSSProperties}>{lead}</p>}
        </div>
    );
}

function Brand({ theme, title = 'Tiara Aksara', sub = 'Sekolah Islam di Kota Tangerang', light, subClassName = 'max-w-[220px] truncate' }: { theme: Theme; title?: string; sub?: string; light?: boolean; subClassName?: string }) {
    return (
        <span className="flex items-center gap-3">
            <Logo size={44} theme={theme} />
            <span className="leading-tight">
                <span className={`block font-display text-[18px] xl:text-[21px] ${light ? 'text-white' : 'text-head'}`}>{title}</span>
                <span className={`block text-[13px] ${subClassName} ${light ? 'text-white/60' : 'text-ink/55'}`}>{sub}</span>
            </span>
        </span>
    );
}

/** Pemilih jenjang (07 §4): menu kecil 6 unit, tiap item ke `/daftar?unit=…&src=nav`. */
function JenjangPicker() {
    const [open, setOpen] = useState(false);
    const ref = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) return;
        const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape') setOpen(false); };
        const onClick = (e: MouseEvent) => { if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false); };
        window.addEventListener('keydown', onKey);
        window.addEventListener('click', onClick);
        return () => {
            window.removeEventListener('keydown', onKey);
            window.removeEventListener('click', onClick);
        };
    }, [open]);

    return (
        <div ref={ref} className="relative hidden sm:block">
            <button
                type="button"
                aria-haspopup="menu"
                aria-expanded={open}
                onClick={() => setOpen((o) => !o)}
                className="btn btn-gold inline-flex items-center gap-1.5"
            >
                Daftar
                <ChevronDown size={16} aria-hidden className={`transition-transform duration-200 ${open ? 'rotate-180' : ''}`} />
            </button>
            {open && (
                <div role="menu" aria-label="Pilih jenjang untuk mendaftar" className="absolute right-0 top-[calc(100%+8px)] z-50 grid w-[260px] gap-1 rounded-2xl bg-paper p-2 shadow-[0_24px_60px_-20px_rgba(7,37,25,.35)]">
                    {units.map((u) => (
                        <RegisterButton
                            key={u.id}
                            unit={u.id}
                            src="nav"
                            className="min-h-[44px] justify-between rounded-xl px-3 text-[15px] font-medium text-head hover:bg-soft"
                        >
                            {u.name}
                        </RegisterButton>
                    ))}
                </div>
            )}
        </div>
    );
}

const THEME_SEQUENCE: ThemeMode[] = ['light', 'dark', 'system'];
const THEME_LABEL: Record<ThemeMode, string> = { light: 'Terang', dark: 'Gelap', system: 'Ikuti perangkat' };

/** Toggle tema 3-keadaan (FR-008, 07 §5): Terang → Gelap → Ikuti perangkat. */
function ThemeToggle({ light }: { light: boolean }) {
    const [mode, setLocalMode] = useState<ThemeMode>(readStoredMode);

    useEffect(() => watchSystemPreference(() => setLocalMode((m) => m)), []);

    const cycle = () => {
        const next = THEME_SEQUENCE[(THEME_SEQUENCE.indexOf(mode) + 1) % THEME_SEQUENCE.length] ?? 'light';
        setMode(next);
        setLocalMode(next);
    };

    const Icon = mode === 'system' ? Monitor : isDarkFor(mode) ? Moon : Sun;

    return (
        <button
            type="button"
            onClick={cycle}
            aria-label={`Tema: ${THEME_LABEL[mode]}. Tekan untuk ganti.`}
            className={`grid h-11 w-11 flex-none place-items-center rounded-full transition-colors ${light ? 'bg-white/10 text-white' : 'bg-soft text-head'}`}
        >
            <Icon size={18} className="transition-transform duration-200" aria-hidden />
        </button>
    );
}

export function Navbar({ theme, links, title, sub, view, onDark }: { theme: Theme; links: { id: string; label: string }[]; title?: string; sub?: string; view: View; onDark?: boolean }) {
    const [open, setOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);
    const unitId = view === 'portal' ? undefined : (view as UnitId);
    const go = (id: string) => { setOpen(false); scrollToId(id); };
    const light = !!onDark && !scrolled && !open;
    // Mengecil lewat `transform`, bukan tinggi (CLAUDE §5 motion): header naik 12 px,
    // isinya turun 6 px agar tetap di tengah. Menu ponsel terbuka = ukuran penuh.
    const compact = scrolled && !open;
    const [mark, setMark] = useState({ x: 0, width: 0, on: false });
    const pointAt = (item: HTMLElement) => setMark({ x: item.offsetLeft + 8, width: item.offsetWidth - 16, on: true });
    const unpoint = () => setMark((m) => ({ ...m, on: false }));

    useEffect(() => {
        const on = () => setScrolled(window.scrollY > 12);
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
        <header className={`sticky top-0 z-40 transition-[background-color,box-shadow,transform] duration-300 motion-reduce:transition-[background-color,box-shadow] ${compact ? '-translate-y-3' : ''} ${scrolled || open ? 'bg-paper/90 shadow-[0_10px_30px_-20px_rgba(7,37,25,.35)] backdrop-blur-xl' : 'bg-paper/0'}`}>
            <div className={`wrap flex h-[80px] items-center justify-between gap-4 transition-transform duration-300 motion-reduce:transition-none ${compact ? 'translate-y-1.5' : ''}`}>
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
                        className={`pointer-events-none absolute bottom-1 left-0 h-[2px] w-[100px] origin-left gilt transition-[transform,opacity] duration-300 motion-reduce:transition-opacity ${mark.on ? 'opacity-100' : 'opacity-0'}`}
                        style={{ transform: `translateX(${mark.x}px) scaleX(${mark.width / 100})` }}
                    />
                </nav>
                <div className="flex shrink-0 items-center gap-2">
                    {view !== 'portal' && (
                        <a href={hrefFor('portal')} className={`hidden min-h-[44px] items-center whitespace-nowrap px-3 text-[14px] font-medium 2xl:flex ${light ? 'text-white/70 hover:text-white' : 'text-ink/60 hover:text-head'}`}>Semua jenjang</a>
                    )}
                    <ThemeToggle light={light} />
                    {view === 'portal' ? (
                        <JenjangPicker />
                    ) : (
                        // Status "soon" berisi dua tombol: di ponsel semuanya disembunyikan (ada di
                        // menu); di 1024–1279 px hanya label nonaktifnya, agar header muat.
                        <div className="hidden sm:flex lg:max-xl:[&_[aria-disabled]]:hidden">
                            <RegisterButton unit={unitId} src="nav" className="btn btn-gold" />
                        </div>
                    )}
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
                </div>
            </div>

            <div id="menu-ponsel" className={`menu-panel absolute inset-x-0 top-full h-[calc(100dvh-80px)] overflow-y-auto bg-paper lg:hidden ${open ? 'is-open' : ''}`} inert={!open}>
                <div className="wrap flex flex-col pb-12 pt-2">
                    {links.map((l, i) => (
                        <button key={l.id} onClick={() => go(l.id)} style={{ '--i': i } as CSSProperties} className="menu-item py-3.5 text-left font-display text-[30px] text-head">{l.label}</button>
                    ))}
                    {view !== 'portal' && (
                        <a href={hrefFor('portal')} onClick={() => setOpen(false)} style={{ '--i': links.length } as CSSProperties} className="menu-item py-3.5 font-display text-[30px] text-gold">Semua jenjang</a>
                    )}
                    {view === 'portal' ? (
                        units.map((u, i) => (
                            <span key={u.id} style={{ '--i': links.length + 1 + i } as CSSProperties} className="contents">
                                <RegisterButton unit={u.id} src="nav" className="menu-item btn btn-gold mt-3 self-start">
                                    {`Daftar di ${u.short}`}
                                </RegisterButton>
                            </span>
                        ))
                    ) : (
                        <RegisterButton unit={unitId} src="nav" className="menu-item btn btn-gold mt-8 self-start" />
                    )}
                </div>
            </div>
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
                        <Star size={22} className="text-gold" />
                        <blockquote className="mt-6 max-w-[30ch] font-display text-[clamp(26px,3.2vw,40px)] leading-[1.25] text-head">{t.summary}</blockquote>
                        <figcaption className="mt-8">
                            <span className="block font-semibold text-head">{t.name}</span>
                            <span className="text-[15px] text-ink/60">{t.role}</span>
                        </figcaption>
                    </figure>
                ))}
            </div>
            <div className="flex items-center gap-4">
                <span className="relative block h-[2px] w-20 overflow-hidden rounded-full bg-gold/20" aria-hidden>
                    <span key={i} className={`autoplay-bar absolute inset-0 gilt ${paused ? 'paused' : ''}`} style={{ '--dur': `${AUTOPLAY_MS}ms` } as CSSProperties} />
                </span>
                <span className="text-[14px] tabular-nums text-ink/50">{i + 1} / {n}</span>
                <button aria-label="Testimoni sebelumnya" onClick={() => go(-1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-deep shadow-[0_8px_24px_-12px_rgba(7,37,25,.4)] transition-transform hover:-translate-y-0.5"><ChevronLeft size={20} /></button>
                <button aria-label="Testimoni berikutnya" onClick={() => go(1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-deep shadow-[0_8px_24px_-12px_rgba(7,37,25,.4)] transition-transform hover:-translate-y-0.5"><ChevronRight size={20} /></button>
            </div>
        </div>
    );
}

export function EnrollPanel({ theme, unitName, unit, photo }: { theme: Theme; unitName?: string; unit?: UnitId; photo: string }) {
    const msg = `Assalamu'alaikum, saya ingin informasi SPMB 2027 ${unitName ?? 'Tiara Aksara'}.`;
    const steps = ['Isi formulir pendaftaran', 'Tim SPMB menghubungi Anda', 'Kunjungi sekolah', 'Selesaikan administrasi'];
    return (
        <section id="spmb" className="band">
            <div className="wrap">
                <div className="reveal relative grid overflow-hidden rounded-[36px] text-white lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]" style={{ background: `radial-gradient(120% 120% at 0% 0%, ${rgb(theme.brand)}, ${rgb(theme.deep)} 70%)` }}>
                    <div className="p-8 sm:p-12 lg:p-16">
                        <h2 className="h-section">Pendaftaran 2027/2028 sudah dibuka</h2>
                        <p className="lead mt-5 max-w-[46ch] text-white/75">{unitName ? `Kursi ${unitName} terbatas.` : 'Kursi setiap jenjang terbatas.'} Tim kami siap membantu dari konsultasi sampai kunjungan sekolah.</p>
                        <ol className="mt-9 grid gap-3 sm:grid-cols-2">
                            {steps.map((s, k) => (
                                <li key={s} className="flex items-center gap-3 text-[15px] text-white/85">
                                    <span className="grid h-8 w-8 flex-none place-items-center rounded-full font-display text-[15px] text-[#2b1f08] gilt">{k + 1}</span>
                                    {s}
                                </li>
                            ))}
                        </ol>
                        <div className="mt-10 flex flex-wrap gap-3">
                            <RegisterButton unit={unit} src="panel" className="btn btn-gold">Isi formulir pendaftaran</RegisterButton>
                            <a href={waLink(msg)} target="_blank" rel="noreferrer" className="btn border border-white/30 text-white hover:bg-white/10">Tanya lewat WhatsApp</a>
                        </div>
                        <p className="mt-6 text-[14px] text-white/55">Brosur dan biaya: <a className="underline underline-offset-4 hover:text-white" href={site.contact.brochure} target="_blank" rel="noreferrer">tiaraaksara.sch.id/ppdb</a></p>
                    </div>
                    <div className="relative hidden min-h-[420px] p-8 lg:block">
                        <Photo k={photo} alt="Suasana sekolah Tiara Aksara" theme={theme} shape="arch" className="absolute inset-y-10 right-10 left-6" />
                    </div>
                </div>
            </div>
        </section>
    );
}

function FooterHeading({ children }: { children: ReactNode }) {
    return (
        <h3 className="font-display text-[19px] text-[#e3c98a]">
            {children}
            <span className="mt-3 block h-px w-8 bg-[#e3c98a]/40" aria-hidden />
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
        <footer id="kontak" className="text-white" style={{ background: rgb(theme.deep) }}>
            <div className="wrap grid gap-x-10 gap-y-14 py-20 md:grid-cols-2 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,0.85fr)_minmax(0,1fr)_minmax(0,1.15fr)]">
                <div>
                    <Brand theme={theme} sub={site.contact.yayasan} subClassName="max-w-[260px]" light />
                    <p className="mt-6 max-w-[40ch] text-[15px] leading-relaxed text-white/65">Sekolah Islam ramah anak berbasis Multiple Intelligence di Kota Tangerang, sejak 1997.</p>
                    <div className="mt-7 flex flex-wrap gap-2.5">
                        {site.contact.socials.map((s) => (
                            <a key={s.label} href={s.href} target="_blank" rel="noreferrer" aria-label={s.label} title={s.label} className="grid h-11 w-11 place-items-center rounded-full border border-white/15 text-white/75 transition-colors duration-300 hover:border-[#e3c98a]/70 hover:text-[#e3c98a]">
                                <SocialIcon label={s.label} />
                            </a>
                        ))}
                    </div>
                </div>
                <div className="lg:border-l lg:border-white/10 lg:pl-10">
                    <FooterHeading>Jenjang</FooterHeading>
                    <ul className="mt-5 grid gap-1 text-[15px]">
                        {units.map((u) => (
                            <li key={u.id}><a href={hrefFor(u.id)} aria-current={view === u.id ? 'page' : undefined} className="inline-flex min-h-[34px] items-center whitespace-nowrap text-white/75 transition-colors hover:text-white aria-[current=page]:text-[#e3c98a]">{u.short}</a></li>
                        ))}
                    </ul>
                </div>
                <div className="lg:border-l lg:border-white/10 lg:pl-10">
                    <FooterHeading>Alamat</FooterHeading>
                    <p className="mt-5 flex gap-2.5 text-[15px] leading-relaxed text-white/75"><MapPin size={17} className="mt-0.5 flex-none text-[#e3c98a]/70" aria-hidden />{site.contact.address}</p>
                    <a href={site.contact.maps} target="_blank" rel="noreferrer" className="mt-3 inline-flex min-h-[44px] items-center text-[14px] font-medium text-[#e3c98a] underline-offset-4 hover:underline">Buka di Google Maps</a>
                </div>
                <div className="lg:border-l lg:border-white/10 lg:pl-10">
                    <FooterHeading>Hubungi kami</FooterHeading>
                    <dl className="mt-5 grid gap-4 text-[15px]">
                        {CONTACT_ROWS.map(({ k, v, Icon }) => (
                            <div key={k} className="flex items-start gap-2.5">
                                <Icon size={17} className="mt-0.5 flex-none text-[#e3c98a]/70" aria-hidden />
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

export function ScrollProgress() {
    const ref = useScrollProgress();
    return <div ref={ref} aria-hidden className="scroll-progress gilt" style={{ '--gold': '180 138 60' } as CSSProperties} />;
}

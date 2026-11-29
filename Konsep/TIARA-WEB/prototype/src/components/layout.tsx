import { useEffect, useRef, useState, type CSSProperties, type ReactNode } from "react";
import { RevealWords } from "./motion";
import { useScrollProgress } from "@/lib/reveal";
import { ChevronLeft, ChevronRight, Menu, X } from "lucide-react";
import { contact, waLink, type Testimonial } from "@/data/site";
import { units, type Theme } from "@/data/units";
import { domainFor, hrefFor, onProductionDomain, scrollToId, type View } from "@/lib/routing";
import { Star, rgb } from "./ornaments";
import { Logo, Photo } from "./Photo";
import { RegisterButton, useRegistration } from "./Registration";
import type { UnitId } from "@/data/units";

export function ThemeScope({ theme, children }: { theme: Theme; children: ReactNode }) {
  const style = {
    "--paper": theme.paper, "--ink": theme.ink, "--brand": theme.brand, "--deep": theme.deep,
    "--gold": theme.gold, "--accent": theme.accent, "--soft": theme.soft,
    "--light": "255 255 255", "--head": theme.deep, "--tint": theme.brand,
  } as CSSProperties;
  return <div style={style} className="min-h-screen bg-paper text-ink">{children}</div>;
}

export function SectionHead({ title, lead, id, className = "" }: { title: string; lead?: string; id?: string; className?: string }) {
  return (
    <div className={`mb-12 max-w-[720px] md:mb-16 ${className}`}>
      <h2 id={id} className="reveal-words h-section text-head"><RevealWords text={title} /></h2>
      {lead && <p className="reveal lead mt-5 max-w-[58ch] text-ink/65" style={{ "--d": 260 } as CSSProperties}>{lead}</p>}
    </div>
  );
}

function Brand({ theme, title = "Tiara Aksara", sub = "Sekolah Islam di Kota Tangerang", light }: { theme: Theme; title?: string; sub?: string; light?: boolean }) {
  return (
    <span className="flex items-center gap-3">
      <Logo size={44} theme={theme} />
      <span className="leading-tight">
        <span className={`block whitespace-nowrap font-display text-[21px] ${light ? "text-white" : "text-head"}`}>{title}</span>
        <span className={`block max-w-[220px] truncate text-[13px] ${light ? "text-white/60" : "text-ink/55"}`}>{sub}</span>
      </span>
    </span>
  );
}

export function Navbar({ theme, links, title, sub, view, onDark }: { theme: Theme; links: { id: string; label: string }[]; title?: string; sub?: string; view: View; onDark?: boolean }) {
  const [open, setOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const register = useRegistration();
  const unitId = view === "portal" ? undefined : (view as UnitId);
  const go = (id: string) => { setOpen(false); scrollToId(id); };
  const light = !!onDark && !scrolled && !open;

  useEffect(() => {
    const on = () => setScrolled(window.scrollY > 12);
    on();
    window.addEventListener("scroll", on, { passive: true });
    return () => window.removeEventListener("scroll", on);
  }, []);

  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => { if (e.key === "Escape") setOpen(false); };
    const onWide = () => { if (window.innerWidth >= 1024) setOpen(false); };
    window.addEventListener("keydown", onKey);
    window.addEventListener("resize", onWide);
    document.documentElement.style.overflow = "hidden";
    return () => {
      window.removeEventListener("keydown", onKey);
      window.removeEventListener("resize", onWide);
      document.documentElement.style.overflow = "";
    };
  }, [open]);

  return (
    <header className={`sticky top-0 z-40 transition-[background-color,box-shadow] duration-300 ${scrolled || open ? "bg-white/90 shadow-[0_10px_30px_-20px_rgba(7,37,25,.35)] backdrop-blur-xl" : "bg-white/0"}`}>
      <div className="wrap flex h-[80px] items-center justify-between gap-4">
        <a href={hrefFor(view)} aria-label="Ke atas halaman" onClick={(e) => { if (!onProductionDomain()) { e.preventDefault(); setOpen(false); window.scrollTo({ top: 0, behavior: "smooth" }); } }}>
          <Brand theme={theme} title={title} sub={sub} light={light} />
        </a>
        <nav className="hidden items-center gap-1 lg:flex">
          {links.map((l) => (
            <button key={l.id} onClick={() => go(l.id)} className={`min-h-[44px] whitespace-nowrap rounded-full px-3.5 text-[15px] font-medium transition-colors ${light ? "text-white/80 hover:bg-white/10 hover:text-white" : "text-ink/70 hover:bg-soft hover:text-head"}`}>
              {l.label}
            </button>
          ))}
        </nav>
        <div className="flex items-center gap-2">
          {view !== "portal" && (
            <a href={hrefFor("portal")} className={`hidden min-h-[44px] items-center whitespace-nowrap px-3 text-[14px] font-medium 2xl:flex ${light ? "text-white/70 hover:text-white" : "text-ink/60 hover:text-head"}`}>Semua jenjang</a>
          )}
          <RegisterButton unit={unitId} className="btn btn-gold hidden sm:inline-flex" />
          <button
            aria-label={open ? "Tutup menu" : "Buka menu"}
            aria-expanded={open}
            aria-controls="menu-ponsel"
            onClick={() => setOpen((o) => !o)}
            className={`relative grid h-11 w-11 place-items-center rounded-full lg:hidden ${light ? "bg-white/10 text-white" : "bg-soft text-head"}`}
          >
            <span className="swap-icon absolute inset-0 grid place-items-center" data-on={open}><X size={20} /></span>
            <span className="swap-icon grid place-items-center" data-on={!open}><Menu size={20} /></span>
          </button>
        </div>
      </div>

      <div id="menu-ponsel" className={`menu-panel absolute inset-x-0 top-full h-[calc(100dvh-80px)] overflow-y-auto bg-white lg:hidden ${open ? "is-open" : ""}`} inert={!open}>
        <div className="wrap flex flex-col pb-12 pt-2">
          {links.map((l, i) => (
            <button key={l.id} onClick={() => go(l.id)} style={{ "--i": i } as CSSProperties} className="menu-item py-3.5 text-left font-display text-[30px] text-head">{l.label}</button>
          ))}
          {view !== "portal" && (
            <a href={hrefFor("portal")} onClick={() => setOpen(false)} style={{ "--i": links.length } as CSSProperties} className="menu-item py-3.5 font-display text-[30px] text-gold">Semua jenjang</a>
          )}
          <button type="button" onClick={() => { setOpen(false); register(unitId); }} style={{ "--i": links.length + 1 } as CSSProperties} className="menu-item btn btn-gold mt-8 self-start">Daftar SPMB 2027</button>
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
          <span key={i} className={`autoplay-bar absolute inset-0 gilt ${paused ? "paused" : ""}`} style={{ "--dur": `${AUTOPLAY_MS}ms` } as CSSProperties} />
        </span>
        <span className="text-[14px] tabular-nums text-ink/50">{i + 1} / {n}</span>
        <button aria-label="Testimoni sebelumnya" onClick={() => go(-1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-head shadow-[0_8px_24px_-12px_rgba(7,37,25,.4)] transition-transform hover:-translate-y-0.5"><ChevronLeft size={20} /></button>
        <button aria-label="Testimoni berikutnya" onClick={() => go(1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-head shadow-[0_8px_24px_-12px_rgba(7,37,25,.4)] transition-transform hover:-translate-y-0.5"><ChevronRight size={20} /></button>
      </div>
    </div>
  );
}

export function EnrollPanel({ theme, unitName, unit, photo }: { theme: Theme; unitName?: string; unit?: UnitId; photo: string }) {
  const msg = `Assalamu'alaikum, saya ingin informasi SPMB 2027 ${unitName ?? "Tiara Aksara"}.`;
  const steps = ["Isi formulir pendaftaran", "Tim SPMB menghubungi Anda", "Kunjungi sekolah", "Selesaikan administrasi"];
  return (
    <section id="spmb" className="band">
      <div className="wrap">
        <div className="reveal relative grid overflow-hidden rounded-[36px] text-white lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]" style={{ background: `radial-gradient(120% 120% at 0% 0%, ${rgb(theme.brand)}, ${rgb(theme.deep)} 70%)` }}>
          <div className="p-8 sm:p-12 lg:p-16">
            <h2 className="h-section">Pendaftaran 2027/2028 sudah dibuka</h2>
            <p className="lead mt-5 max-w-[46ch] text-white/75">{unitName ? `Kursi ${unitName} terbatas.` : "Kursi setiap jenjang terbatas."} Tim kami siap membantu dari konsultasi sampai kunjungan sekolah.</p>
            <ol className="mt-9 grid gap-3 sm:grid-cols-2">
              {steps.map((s, k) => (
                <li key={s} className="flex items-center gap-3 text-[15px] text-white/85">
                  <span className="grid h-8 w-8 flex-none place-items-center rounded-full font-display text-[15px] text-[#2b1f08] gilt">{k + 1}</span>
                  {s}
                </li>
              ))}
            </ol>
            <div className="mt-10 flex flex-wrap gap-3">
              <RegisterButton unit={unit} className="btn btn-gold">Isi formulir pendaftaran</RegisterButton>
              <a href={waLink(msg)} target="_blank" rel="noreferrer" className="btn border border-white/30 text-white hover:bg-white/10">Tanya lewat WhatsApp</a>
            </div>
            <p className="mt-6 text-[14px] text-white/55">Brosur dan biaya: <a className="underline underline-offset-4 hover:text-white" href={contact.brochure} target="_blank" rel="noreferrer">tiaraaksara.sch.id/ppdb</a></p>
          </div>
          <div className="relative hidden min-h-[420px] p-8 lg:block">
            <Photo k={photo} alt="Suasana sekolah Tiara Aksara" theme={theme} shape="arch" className="absolute inset-y-10 right-10 left-6" />
          </div>
        </div>
      </div>
    </section>
  );
}

export function Footer({ theme, view }: { theme: Theme; view: View }) {
  return (
    <footer id="kontak" className="text-white" style={{ background: rgb(theme.deep) }}>
      <div className="wrap grid gap-12 py-20 md:grid-cols-2 lg:grid-cols-[minmax(0,1.3fr)_repeat(3,minmax(0,1fr))]">
        <div>
          <Brand theme={theme} sub={contact.yayasan} light />
          <p className="mt-6 max-w-[40ch] text-[15px] text-white/65">Sekolah Islam ramah anak berbasis Multiple Intelligence di Kota Tangerang, sejak 1997.</p>
          <div className="mt-6 flex flex-wrap gap-2">
            {contact.socials.map((s) => (
              <a key={s.label} href={s.href} target="_blank" rel="noreferrer" className="inline-flex min-h-[40px] items-center rounded-full border border-white/20 px-4 text-[14px] text-white/80 hover:border-[#d9bd7a] hover:text-white">{s.label}</a>
            ))}
          </div>
        </div>
        <div>
          <h3 className="font-display text-[19px] text-[#e3c98a]">Jenjang</h3>
          <ul className="mt-4 grid gap-1 text-[15px]">
            {units.map((u) => (
              <li key={u.id}><a href={hrefFor(u.id)} aria-current={view === u.id ? "page" : undefined} className="inline-flex min-h-[34px] items-center text-white/75 hover:text-white aria-[current=page]:text-[#e3c98a]">{u.name}</a></li>
            ))}
          </ul>
        </div>
        <div>
          <h3 className="font-display text-[19px] text-[#e3c98a]">Alamat</h3>
          <p className="mt-4 text-[15px] text-white/75">{contact.address}</p>
          <a href={contact.maps} target="_blank" rel="noreferrer" className="mt-2 inline-flex min-h-[44px] items-center text-[14px] text-[#e3c98a] underline-offset-4 hover:underline">Buka di Google Maps</a>
        </div>
        <div>
          <h3 className="font-display text-[19px] text-[#e3c98a]">Hubungi kami</h3>
          <dl className="mt-4 grid gap-3 text-[15px]">
            {[["Telepon", contact.phone], ["WhatsApp", contact.whatsappLabel], ["Email", contact.email], ["Jam layanan", contact.hours]].map(([k, v]) => (
              <div key={k}><dt className="text-[13px] text-white/50">{k}</dt><dd className="break-words text-white/85">{v}</dd></div>
            ))}
          </dl>
        </div>
      </div>
      <div className="border-t border-white/10">
        <div className="wrap flex flex-wrap items-center justify-between gap-3 py-6 text-[13px] text-white/50">
          <span>© {new Date().getFullYear()} {contact.yayasan}</span>
          <span>{domainFor(view)}</span>
        </div>
      </div>
    </footer>
  );
}

export function DomainPreview({ view }: { view: View }) {
  if (onProductionDomain()) return null;
  const options: View[] = ["portal", ...units.map((u) => u.id)];
  return (
    <label className="fixed bottom-3 right-3 z-50 flex max-w-[calc(100vw-24px)] items-center gap-3 rounded-full border border-[#e7d7ae] bg-white/95 py-1 pl-4 pr-2 text-[13px] text-[#1c2621] shadow-[0_12px_40px_-12px_rgba(7,37,25,.45)] backdrop-blur sm:bottom-4 sm:right-4">
      <span className="hidden text-[#1c2621]/60 sm:inline">Pratinjau subdomain</span>
      <select
        value={view}
        onChange={(e) => { window.location.hash = e.target.value === "portal" ? "utama" : e.target.value; }}
        className="min-h-[40px] cursor-pointer bg-transparent pr-2 text-[14px] font-semibold text-[#0d3a2d] outline-none"
        aria-label="Pilih halaman subdomain"
      >
        {options.map((o) => <option key={o} value={o}>{domainFor(o)}</option>)}
      </select>
    </label>
  );
}

export function ScrollProgress() {
  const ref = useRef<HTMLDivElement>(null);
  useScrollProgress(ref);
  return <div ref={ref} aria-hidden className="scroll-progress gilt" style={{ "--gold": "180 138 60" } as CSSProperties} />;
}

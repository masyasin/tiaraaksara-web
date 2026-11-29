import { useRef, type CSSProperties } from "react";
import { Ambulance, ChevronLeft, ChevronRight } from "lucide-react";
import { contact, news, programs, reasons, stats, testimonials, waLink } from "@/data/site";
import { portalTheme, unitById, units, type Unit } from "@/data/units";
import { domainFor, hrefFor, scrollToId } from "@/lib/routing";
import { Star, rgb } from "@/components/ornaments";
import { Photo } from "@/components/Photo";
import { Counter, Words, at, heroTiming, useTilt } from "@/components/motion";
import { RegisterButton } from "@/components/Registration";
import { EnrollPanel, Footer, Navbar, SectionHead, Testimonials, ThemeScope } from "@/components/layout";

const T = portalTheme;
const links = [
  { id: "jenjang", label: "Jenjang" },
  { id: "tentang", label: "Tentang" },
  { id: "kehidupan", label: "Kegiatan" },
  { id: "fasilitas", label: "Fasilitas" },
  { id: "berita", label: "Berita" },
  { id: "kontak", label: "Kontak" },
];

const HERO = "Mahkota ilmu untuk generasi berakhlak mulia.";
const H = heroTiming(HERO.split(" ").length, 120);

function Hero() {
  return (
    <section className="relative overflow-hidden">
      <div aria-hidden className="pointer-events-none absolute -right-40 -top-40 h-[720px] w-[720px] rounded-full" style={{ background: `radial-gradient(closest-side, ${rgb(T.gold, 0.16)}, transparent)` }} />
      <div className="wrap relative grid items-center gap-14 pb-20 pt-8 md:pt-14 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-10 lg:pb-28">
        <div>
          <span className="enter chip" style={at(40)}><span className="h-2 w-2 rounded-full gilt" />SPMB 2027/2028 sudah dibuka</span>
          <h1 className="h-display mt-7 text-[clamp(44px,6.2vw,80px)] text-head"><Words text={HERO} start={H.title} /></h1>
          <p className="lead enter mt-7 max-w-[44ch] text-ink/65" style={at(H.body)}>
            Sekolah Islam ramah anak di Kota Tangerang. Dari TKQ hingga pesantren, dalam satu yayasan sejak 1997.
          </p>
          <div className="enter mt-9 flex flex-wrap gap-3" style={at(H.actions)}>
            <RegisterButton>Daftar sekarang</RegisterButton>
            <button type="button" onClick={() => scrollToId("jenjang")} className="btn btn-line">Lihat enam jenjang</button>
          </div>
        </div>

        <div className="enter relative mx-auto h-[440px] w-full max-w-[600px] sm:h-[560px]" style={at(H.extra - 200)}>
          <Photo k="hero-1" alt="Siswi Tiara Aksara dalam upacara bendera" theme={T} shape="arch" frame eager kenburns position="50% 30%" className="absolute bottom-0 left-0 h-[92%] w-[58%]" />
          <div data-speed="-0.04" className="absolute right-0 top-0 h-[40%] w-[44%]">
            <Photo k="hero-2" alt="Siswa TKIT bermain bersama guru" theme={T} shape="soft" eager kenburns className="h-full w-full" />
          </div>
          <div data-speed="0.05" className="absolute bottom-[4%] right-[2%] h-[50%] w-[38%]">
            <Photo k="hero-3" alt="Siswa SDIT membaca bersama" theme={T} shape="arch" eager kenburns className="h-full w-full" />
          </div>
          <span className="absolute left-[54%] top-[6%] block"><Star size={30} className="spin-slow text-gold" /></span>
          {[[4, 18, 0], [96, 52, 900], [48, 96, 1800]].map(([x, y, t]) => (
            <span key={t} className="twinkle absolute block" style={{ left: `${x}%`, top: `${y}%`, "--t": t } as CSSProperties}><Star size={12} className="text-gold" /></span>
          ))}
          <div className="bob absolute -bottom-6 left-[8%] flex items-center gap-3 rounded-2xl bg-white/95 px-5 py-4 shadow-[0_20px_50px_-20px_rgba(7,37,25,.45)] backdrop-blur sm:left-[18%]">
            <Counter to={29} className="font-display text-[30px] leading-none text-gold" />
            <span className="text-[14px] leading-snug text-ink/70">tahun mendidik,<br />berawal dari sebuah TPA</span>
          </div>
        </div>
      </div>
    </section>
  );
}

const RIBBON = ["Tahfidz Al-Qur'an", "Multiple Intelligence", "Terakreditasi A", "Pembiasaan ibadah", "Kelas industri", "Ramah anak", "Kolam renang", "Sejak 1997"];

function Ribbon() {
  const row = (hidden: boolean) => (
    <div className="flex flex-none items-center" aria-hidden={hidden || undefined}>
      {RIBBON.map((r) => (
        <span key={r} className="flex items-center whitespace-nowrap">
          <span className="px-7 font-display text-[clamp(22px,2.6vw,34px)] text-head">{r}</span>
          <Star size={14} className="text-gold" />
        </span>
      ))}
    </div>
  );
  return (
    <div className="ribbon-wrap overflow-hidden border-y border-gold/20 bg-white py-6" aria-label="Keunggulan Tiara Aksara">
      <div className="ribbon">{row(false)}{row(true)}</div>
    </div>
  );
}

function JenjangCard({ u, i }: { u: Unit; i: number }) {
  const tilt = useTilt(5);
  return (
    <a href={hrefFor(u.id)} className="reveal group block" style={{ "--d": (i % 3) * 90 } as CSSProperties}>
      <div className="tilt" onPointerMove={tilt.onPointerMove} onPointerLeave={tilt.onPointerLeave}>
        <Photo k={u.id} alt={`Siswa ${u.name}`} theme={u.theme} shape="arch" cutout={u.id !== "pesantren"} position="center 30%" className="aspect-[4/5] w-full" />
      </div>
      <div className="mt-6 flex items-start justify-between gap-4">
        <div>
          <h3 className="font-display text-[28px] leading-tight text-head">{u.name}</h3>
          <p className="mt-1 text-[15px] text-ink/60">{u.age}</p>
        </div>
        <span className="mt-2 h-3 w-3 flex-none rounded-full transition-transform duration-500 group-hover:scale-150" style={{ background: rgb(u.theme.brand) }} aria-hidden />
      </div>
      <p className="mt-3 text-[16px] text-ink/75">{u.tagline}</p>
      <span className="mt-4 inline-block text-[14px] font-semibold text-tint underline decoration-gold/50 underline-offset-[6px] transition-colors group-hover:decoration-gold">{domainFor(u.id)}</span>
    </a>
  );
}

function Jenjang() {
  return (
    <section id="jenjang" className="band bg-soft">
      <div className="wrap">
        <SectionHead title="Enam jenjang, satu keluarga" lead="Setiap unit punya situsnya sendiri. Pilih jenjang anak Anda untuk melihat program, keseharian, dan cara mendaftar." />
        <div className="grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
          {units.map((u, i) => <JenjangCard key={u.id} u={u} i={i} />)}
        </div>
      </div>
    </section>
  );
}

function Tentang() {
  return (
    <section id="tentang" className="band">
      <div className="wrap grid items-center gap-16 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] lg:gap-24">
        <div className="reveal relative mx-auto h-[460px] w-full max-w-[520px] sm:h-[580px]">
          <Photo k="about" alt="Halaman dan gedung sekolah Tiara Aksara" theme={T} shape="arch" frame className="absolute left-0 top-0 h-[86%] w-[74%]" />
          <div data-speed="0.04" className="absolute bottom-0 right-0 h-[42%] w-[52%]">
            <Photo k="campus" alt="Lapangan dan kompleks sekolah dari atas" theme={T} shape="soft" className="h-full w-full" />
          </div>
        </div>
        <div className="reveal" style={at(120)}>
          <h2 className="h-section text-head">Berawal dari sebuah TPA kecil di Kampung Gebang</h2>
          <p className="lead mt-6 text-ink/70">Pada 25 April 1997, Abah Saiful Milah merintis Taman Pendidikan Al-Qur'an sederhana. Rintisan itu kini tumbuh menjadi Yayasan Lembaga Islam Tiara Aksara dengan enam jenjang pendidikan.</p>
          <p className="lead mt-4 text-ink/70">Tiara Aksara berarti mahkota ilmu: harapan agar ilmu menjadi kemuliaan yang dikenakan setiap anak sepanjang hidupnya.</p>
          <figure className="mt-10 rounded-3xl bg-soft p-7">
            <blockquote className="font-display text-[24px] leading-snug text-head">“Melahirkan generasi yang berilmu, beriman, dan berakhlak mulia.”</blockquote>
            <figcaption className="mt-3 text-[14px] text-ink/60">H. Saiful Milah, S.Pd.I, Ketua Yayasan</figcaption>
          </figure>
          <dl className="mt-10 grid grid-cols-2 gap-x-8 gap-y-7 sm:grid-cols-4">
            {stats.map((x) => (
              <div key={x.label} className="flex flex-col-reverse justify-end">
                <dt className="mt-1 text-[14px] leading-snug text-ink/60">{x.label}</dt>
                <dd><Counter to={x.value} suffix={x.suffix} className="font-display text-[clamp(34px,3.4vw,44px)] leading-none text-gold" /></dd>
              </div>
            ))}
          </dl>
        </div>
      </div>
    </section>
  );
}

const ACTS = [
  { k: "act-ibadah", p: programs[0], cls: "lg:col-span-5 lg:row-span-2", shape: "arch" as const, alt: "Siswa membaca Al-Qur'an saat munaqosyah" },
  { k: "act-seni", p: programs[1], cls: "lg:col-span-7", shape: "soft" as const, alt: "Penampilan tari siswa" },
  { k: "act-ekskul", p: programs[2], cls: "lg:col-span-4", shape: "soft" as const, alt: "Pramuka Tiara Aksara" },
  { k: "act-outing", p: programs[3], cls: "lg:col-span-3", shape: "soft" as const, alt: "Siswa saat outing class" },
];

function Kehidupan() {
  return (
    <section id="kehidupan" className="band bg-soft">
      <div className="wrap">
        <SectionHead title="Hari-hari yang penuh makna" lead="Ibadah, seni, organisasi, dan belajar di luar kelas berjalan di semua jenjang, disesuaikan dengan usia." />
        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-12 lg:grid-rows-[300px_300px]">
          {ACTS.map((a, i) => (
            <figure key={a.k} className={`reveal group relative min-h-[320px] lg:min-h-0 ${a.cls}`} style={at(i * 90)}>
              <Photo k={a.k} alt={a.alt} theme={T} shape={a.shape} className="absolute inset-0" />
              <figcaption className={`pointer-events-none absolute inset-x-0 bottom-0 p-6 text-white ${a.shape === "arch" ? "rounded-b-[28px]" : "rounded-b-[28px]"}`} style={{ background: "linear-gradient(to top, rgba(4,24,16,.82), rgba(4,24,16,0))" }}>
                <span className="block font-display text-[26px]">{a.p.t}</span>
                <span className="mt-1 block text-[14px] text-white/80">{a.p.items.join(", ")}</span>
              </figcaption>
            </figure>
          ))}
        </div>
      </div>
    </section>
  );
}

function Alasan() {
  return (
    <section id="alasan" className="band">
      <div className="wrap grid gap-12 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-20">
        <div className="reveal lg:sticky lg:top-28 lg:self-start">
          <h2 className="h-section text-head">Sepuluh alasan keluarga memilih kami</h2>
          <p className="lead mt-5 max-w-[40ch] text-ink/65">Yang paling sering disebut orang tua, dari mutu akademik hingga pembiasaan ibadah.</p>
        </div>
        <ul className="grid gap-x-10 gap-y-7 sm:grid-cols-2">
          {reasons.map((r, i) => (
            <li key={r.t} className="reveal flex gap-4" style={at((i % 2) * 80)}>
              <span className="mt-1 grid h-9 w-9 flex-none place-items-center rounded-full bg-soft"><Star size={14} className="text-gold" /></span>
              <span>
                <span className="block font-display text-[21px] leading-snug text-head">{r.t}</span>
                <span className="mt-1 block text-[15px] text-ink/60">{r.d}</span>
              </span>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}

const FACS = [
  { k: "fac-kolam", t: "Kolam renang" },
  { k: "fac-perpus", t: "Perpustakaan" },
  { k: "fac-lab", t: "Laboratorium komputer" },
  { k: "fac-taman", t: "Taman bermain" },
  { k: "fac-mushola", t: "Mushola" },
  { k: "fac-lapangan", t: "Lapangan olahraga" },
  { k: "fac-bankmini", t: "Bank Mini & Tiara Mart" },
];

const EDGE = "max(calc((100vw - 1240px) / 2 + max(5vw, 20px)), max(5vw, 20px))";

function Fasilitas() {
  const row = useRef<HTMLDivElement>(null);
  const move = (d: number) => row.current?.scrollBy({ left: d * row.current.clientWidth * 0.75, behavior: "smooth" });
  return (
    <section id="fasilitas" className="band overflow-hidden bg-soft">
      <div className="wrap">
        <div className="flex flex-wrap items-end justify-between gap-6">
          <SectionHead title="Fasilitas yang membuat anak betah" lead="Juga tersedia ruang kelas ber-AC, UKS, ruang bimbingan konseling, dan gazebo." className="!mb-0" />
          <div className="reveal flex gap-2">
            <button aria-label="Fasilitas sebelumnya" onClick={() => move(-1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-head shadow-[0_8px_24px_-12px_rgba(7,37,25,.4)]"><ChevronLeft size={20} /></button>
            <button aria-label="Fasilitas berikutnya" onClick={() => move(1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-head shadow-[0_8px_24px_-12px_rgba(7,37,25,.4)]"><ChevronRight size={20} /></button>
          </div>
        </div>
      </div>
      <div ref={row} className="snap-x-row mt-12" style={{ paddingInline: EDGE, scrollPaddingInline: EDGE }} tabIndex={0} aria-label="Galeri fasilitas"
        onKeyDown={(e) => { if (e.key === "ArrowRight") move(1); if (e.key === "ArrowLeft") move(-1); }}>
        {FACS.map((f, i) => (
          <figure key={f.k} className="group w-[78vw] flex-none sm:w-[380px]">
            <Photo k={f.k} alt={f.t} theme={T} shape={i % 2 ? "soft" : "arch"} className="h-[420px] w-full" />
            <figcaption className="mt-4 font-display text-[21px] text-head">{f.t}</figcaption>
          </figure>
        ))}
      </div>
    </section>
  );
}

function Berita() {
  return (
    <section id="berita" className="band">
      <div className="wrap">
        <SectionHead title="Kabar terbaru dari kelas" />
        <div className="grid gap-x-8 gap-y-12 md:grid-cols-3">
          {news.map((n, i) => {
            const u = unitById[n.unit as keyof typeof unitById];
            return (
              <a key={n.t} href="https://tiaraaksara.sch.id/blog-grid/" target="_blank" rel="noreferrer" className="reveal group block" style={at(i * 90)}>
                <Photo k={`news-${i + 1}`} alt={n.t} theme={u.theme} shape="soft" className="aspect-[4/3] w-full" />
                <span className="mt-5 inline-flex items-center gap-2 text-[14px] font-semibold" style={{ color: rgb(u.theme.brand) }}><span className="h-2 w-2 rounded-full" style={{ background: rgb(u.theme.brand) }} />{u.name}</span>
                <h3 className="mt-2 font-display text-[23px] leading-snug text-head decoration-gold underline-offset-4 group-hover:underline">{n.t}</h3>
                <p className="mt-2 text-[15px] text-ink/65">{n.d}</p>
              </a>
            );
          })}
        </div>
      </div>
    </section>
  );
}

export function Portal() {
  return (
    <ThemeScope theme={T}>
      <Navbar theme={T} links={links} view="portal" />
      <main>
        <Hero />
        <Ribbon />
        <Jenjang />
        <Tentang />
        <Kehidupan />
        <Alasan />
        <Fasilitas />
        <section className="band bg-soft">
          <div className="wrap"><Testimonials items={testimonials} /></div>
        </section>
        <Berita />
        <div className="wrap">
          <div className="reveal flex flex-col gap-5 rounded-3xl bg-soft p-7 sm:flex-row sm:items-center sm:gap-8">
            <span className="grid h-14 w-14 flex-none place-items-center rounded-full bg-white text-gold"><Ambulance size={26} /></span>
            <div className="flex-1">
              <h2 className="font-display text-[24px] text-head">Ambulans gratis untuk keluarga dan warga sekitar</h2>
              <p className="mt-1 text-[15px] text-ink/65">Layanan sosial Tiara Aksara bagi siswa, orang tua, guru, dan masyarakat sekitar.</p>
            </div>
            <a href={waLink("Assalamu'alaikum, saya membutuhkan layanan ambulans gratis Tiara Aksara.")} target="_blank" rel="noreferrer" className="btn btn-line">Hubungi {contact.whatsappLabel}</a>
          </div>
        </div>
        <EnrollPanel theme={T} photo="spmb" />
      </main>
      <Footer theme={T} view="portal" />
    </ThemeScope>
  );
}

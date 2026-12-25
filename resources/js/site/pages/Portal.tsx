import { useEffect, useRef, useState } from 'react';
import { Ambulance, BookOpen, ChevronLeft, ChevronRight, Play } from 'lucide-react';
import { site, waLink } from '@/data/site';
import { unitById, units } from '@/data/units';
import { hasMedia, media } from '@/data/media';
import { useDragScroll } from '@/lib/drag';
import { judul } from '@/lib/judul';
import { newsPath, postPath } from '@/lib/news';
import { reduced } from '@/lib/reveal';
import { hrefFor } from '@/lib/routing';
import { Star, rgb } from '@/components/ornaments';
import { Photo } from '@/components/Photo';
import { Counter, at } from '@/components/motion';
import { Rise, Stagger } from '@/components/motion-root';
import { HeroSlider } from '@/components/HeroSlider';
import { Footer, Navbar, SectionHead, Testimonials, ThemeScope, themeVars } from '@/components/layout';
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@/components/ui/accordion';
import { FaqList } from '@/components/FaqList';
import type { NewsTeaser, Unit } from '@/types/page-data';

const T = site.portalTheme;
/** Menu beranda (rancangan §5.1); "Profil" menuju seksi Tentang sampai halaman /profil ada. */
const links = [
    { id: 'tentang', label: 'Profil' },
    { id: 'jenjang', label: 'Jenjang' },
    { id: 'fasilitas', label: 'Fasilitas' },
    { id: 'kehidupan', label: 'Kegiatan' },
    { id: 'berita', label: 'Berita' },
];

// Sumber: tiaraaksara.sch.id/ambulance-gratis (halaman resmi yayasan).
const AMBULANCE_TERMS = [
    'Biaya perjalanan (e-toll & bensin PP) ditanggung pengguna.',
    'Jika antar pulau, biaya kapal (PP) ditanggung pengguna.',
    'Mohon perhatikan konsumsi driver (makan, minum, kopi, rokok) secukupnya.',
    'Biaya steam mobil Rp 60.000 ditanggung pengguna.',
    'Berikan tip sepantasnya sebagai bentuk apresiasi untuk driver.',
];

// Sumber: tiaraaksara.sch.id/struktur-personalia-3 (halaman resmi yayasan,
// Masa Khidmat 2026-2027). Hanya kepala sekolah tiap jenjang yang ditampilkan
// di situs publik — bukan seluruh ~70 staf (banyak rangkap unit & data
// kontradiktif di sumbernya), dan tanpa NUPTK/tanggal lahir (data pribadi
// yang tak perlu tampil publik meski ada di halaman sumber).
const LEADERS = [
    { photo: 'kepala-tkit', name: 'Lisnawati, S.Pd.I', role: 'Kepala TKQ & TKIT Tiara Aksara' },
    { photo: 'kepala-sdit', name: 'Fitria Rachmawati, S.P., S.Pd', role: 'Kepala SDIT Tiara Aksara' },
    { photo: 'kepala-smpit', name: 'Sukma Sanjaya, S.Kom', role: 'Kepala SMPIT Tiara Aksara' },
    { photo: 'kepala-smkit', name: 'H. Sayuti, S.Pd., M.Si', role: 'Kepala SMK Tiara Aksara' },
] as const;

// Sumber: tiaraaksara.sch.id (galeri "Jejak Alumni di Perguruan Tinggi Negeri
// Favorit"). 2 logo generik ("uin-a"/"uin-b") tak bertuliskan nama kampus di
// gambarnya sendiri — belum dipastikan kampus mana, lihat Implementasi_Plan.
const PTN_LOGOS = ['ptn-1', 'ptn-2', 'ptn-3', 'ptn-4', 'ptn-5', 'ptn-6'];

// Sumber: tiaraaksara.sch.id, galeri "Kerja sama Industri SMK Tiara Aksara"
// dan "Kemitraan Strategis Tiara Aksara" di beranda resmi.
const INDUSTRI_LOGOS = ['mitra-industri-1', 'mitra-industri-2', 'mitra-industri-3', 'mitra-industri-4', 'mitra-industri-5', 'mitra-industri-6', 'mitra-industri-7', 'mitra-industri-8'];
const STRATEGIS_LOGOS = ['mitra-strategis-1', 'mitra-strategis-2', 'mitra-strategis-3', 'mitra-strategis-4'];

// Sumber: galeri "Jejak Digital di Tiara Aksara" di beranda live — video
// YouTube diverifikasi nyata lewat oembed resmi (bukan ditebak; thumbnail
// unduh langsung, judul disederhanakan dari judul asli yang gaya media
// sosial). Separuh item lain di galeri sumber ternyata tak bertaut video
// sama sekali (atribut videonya kosong di markup aslinya) — tak disalin.
const VIDEOS = [
    { id: 'ONrVLuG27os', thumb: 'video-1', title: 'Highlight wisuda Yayasan Lembaga Islam Tiara Aksara 2024' },
    { id: 'QX0i0Gb1c4Y', thumb: 'video-2', title: 'Podcast T.A.L.K — Hari Guru Nasional' },
    { id: 'jCwCxuzmw1Y', thumb: 'video-3', title: 'Teaser program spesial Ramadhan Tiara Aksara' },
    { id: 'WFuIJHF7EL4', thumb: 'video-4', title: 'Latihan dasar kepemimpinan & sertijab OSIS SMKIT' },
    { id: 'dgnywbTYMDM', thumb: 'video-5', title: 'Orasi & puisi memperingati Sumpah Pemuda' },
    { id: 'SxxIgGlxeRQ', thumb: 'video-6', title: 'Sketsa Ramadhan: latihan puasa untuk anak-anak' },
    { id: 'PKDQvisBpR4', thumb: 'video-7', title: 'Podcast: mengapa buku penting untuk anak?' },
    { id: 'PQOlqRs-7Mg', thumb: 'video-8', title: 'Leadership starts here' },
    { id: '5QpVhVxYpB8', thumb: 'video-9', title: 'Bersholawat bersama Alma Esbeye di Maulid Nabi Muhammad SAW' },
] as const;

const RIBBON = ["Tahfidz Al-Qur'an", 'Multiple Intelligence', 'Terakreditasi A', 'Pembiasaan Ibadah', 'Kelas Industri', 'Ramah Anak', 'Kolam Renang', 'Sejak 1997'];

function Ribbon() {
    const row = (hidden: boolean) => (
        <div className="flex flex-none items-center" aria-hidden={hidden || undefined}>
            {RIBBON.map((r) => (
                <span key={r} className="flex items-center whitespace-nowrap">
                    <span className="px-7 font-display text-[clamp(20px,2.2vw,30px)] font-semibold text-deep">{r}</span>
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
    if (site.stats.length === 0) return null;

    // Warna bergiliran: portal lalu jenjang yang rona-nya paling jauh berbeda (07 §3.1).
    const colors = [T, ...units.filter((u) => ['tkit', 'sdit', 'smpit'].includes(u.id)).map((u) => u.theme)];

    return (
        <section id="angka" className="pt-[clamp(36px,4.5vw,56px)]">
            <div className="wrap">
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
    return (
        <section id="jenjang" className="band">
            <div className="wrap">
                <SectionHead title="Enam Pintu, Satu Keluarga" lead="Setiap jenjang punya situsnya sendiri. Pilih pintu anak Anda untuk melihat program, keseharian, dan cara mendaftar." />
                <Stagger as="ul" className="flex snap-x snap-mandatory items-start gap-4 overflow-x-auto pb-1 pt-4 min-[600px]:grid min-[600px]:grid-cols-3 min-[600px]:gap-y-10 min-[600px]:overflow-visible lg:grid-cols-6">
                    {units.map((u) => <Pintu key={u.id} u={u} />)}
                </Stagger>
            </div>
        </section>
    );
}

function Pimpinan() {
    return (
        <section id="pimpinan" className="band bg-soft">
            <div className="wrap">
                <SectionHead title="Dipimpin Guru-Guru Terbaik" lead="Kepala sekolah di tiap jenjang, mendampingi langsung keseharian belajar anak Anda." />
                <Stagger className="grid grid-cols-2 gap-x-6 gap-y-10 sm:grid-cols-4">
                    {LEADERS.map((l) => (
                        <Rise key={l.name} className="text-center">
                            <figure>
                                <img src={media[l.photo]} alt={l.name} loading="lazy" decoding="async" className="mx-auto aspect-[3/4] w-full max-w-[220px] rounded-t-[999px] rounded-b-[22px] bg-soft object-cover object-top" />
                                <figcaption className="mt-4">
                                    <span className="block font-display text-[17px] leading-snug text-head">{l.name}</span>
                                    <span className="mt-1 block text-[13px] text-ink/60">{l.role}</span>
                                </figcaption>
                            </figure>
                        </Rise>
                    ))}
                </Stagger>
            </div>
        </section>
    );
}

function LogoStrip({ id, title, lead, logos, alt, soft }: { id?: string; title: string; lead: string; logos: readonly string[]; alt: string; soft?: boolean }) {
    // Kolomnya pembagi habis jumlah logo, jadi tidak ada satu logo tertinggal di baris bawah.
    const columns = logos.length % 4 === 0 ? 'grid-cols-2 md:grid-cols-4' : 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6';
    return (
        <section id={id} className={`band ${soft ? 'bg-soft' : ''}`}>
            <div className="wrap text-center">
                <h2 className="h-section text-head">{title}</h2>
                <p className="lead mx-auto mt-5 max-w-[58ch] text-ink/65">{lead}</p>
                <div className={`reveal mt-10 grid items-center gap-x-8 gap-y-8 ${columns}`}>
                    {logos.map((k) => (
                        <img key={k} src={media[k]} alt={alt} className="h-16 w-full object-contain" />
                    ))}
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
                    <h2 className="h-section text-head">Berawal dari Sebuah TPA Kecil di Kampung Gebang</h2>
                    <p className="lead mt-6 text-ink/70">Pada 25 April 1997, Abah Saiful Milah merintis Taman Pendidikan Al-Qur&apos;an sederhana. Rintisan itu kini tumbuh menjadi Yayasan Lembaga Islam Tiara Aksara dengan enam jenjang pendidikan.</p>
                    <p className="lead mt-4 text-ink/70">Tiara Aksara berarti mahkota ilmu: harapan agar ilmu menjadi kemuliaan yang dikenakan setiap anak sepanjang hidupnya.</p>
                    <figure className="mt-10">
                        <blockquote className="font-display text-[24px] leading-snug text-head">&ldquo;Melahirkan generasi yang berilmu, beriman, dan berakhlak mulia.&rdquo;</blockquote>
                        <figcaption className="mt-5 flex items-center gap-4 text-[14px] text-ink/60">
                            {hasMedia('ketua-yayasan') && <img src={media['ketua-yayasan']} alt="H. Saiful Milah, S.Pd.I" loading="lazy" className="h-[72px] w-[72px] flex-none rounded-full object-cover" />}
                            <span><span className="block font-display text-[18px] text-head">H. Saiful Milah, S.Pd.I</span>Ketua Yayasan</span>
                        </figcaption>
                    </figure>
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
    return (
        <section id="kehidupan" className="band bg-soft">
            <div className="wrap">
                <SectionHead title="Hari-Hari yang Penuh Makna" lead="Ibadah, seni, organisasi, dan belajar di luar kelas berjalan di semua jenjang, disesuaikan dengan usia." />
                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-12 lg:auto-rows-[300px]">
                    {site.programs.map((p, i) => {
                        const slot = ACT_LAYOUT[i % ACT_LAYOUT.length]!;
                        return (
                            <figure key={i} className={`reveal group relative min-h-[320px] lg:min-h-0 ${slot.cls}`} style={at(i * 90)}>
                                <Photo image={p.image} sizes="(min-width: 640px) 50vw, 90vw" alt={p.t} theme={T} shape={slot.shape} className="absolute inset-0" />
                                <figcaption className="pointer-events-none absolute inset-x-0 bottom-0 rounded-b-[28px] p-6 text-white" style={{ background: 'linear-gradient(to top, rgba(6,32,42,.82), rgba(6,32,42,0))' }}>
                                    <span className="block font-display text-[26px]">{judul(p.t)}</span>
                                    <span className="mt-1 block text-[14px] text-white/80">{p.items.join(', ')}</span>
                                </figcaption>
                            </figure>
                        );
                    })}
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
                    <h2 className="h-section text-head">Sepuluh Alasan Keluarga Memilih Kami</h2>
                    <p className="lead mt-5 max-w-[40ch] text-ink/65">Yang paling sering disebut orang tua, dari mutu akademik hingga pembiasaan ibadah.</p>
                </div>
                <ul className="grid gap-x-10 gap-y-7 sm:grid-cols-2">
                    {site.reasons.map((r, i) => (
                        <li key={r.t} className="reveal flex gap-4" style={at((i % 2) * 80)}>
                            <span className="mt-1 grid h-9 w-9 flex-none place-items-center rounded-full bg-soft"><Star size={14} className="text-tint" /></span>
                            <span>
                                <span className="block font-display text-[21px] leading-snug text-head">{judul(r.t)}</span>
                                <span className="mt-1 block text-[15px] text-ink/60">{r.d}</span>
                            </span>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

const KURIKULUM_PROGRAM = [
    { t: 'Kurikulum Nasional', d: 'Capaian pembelajaran resmi tiap jenjang, dipadukan literasi, numerasi, dan keterampilan abad ke-21.' },
    { t: 'Kurikulum Khas Islami', d: 'Pelajaran diniyah — akidah, fikih, sirah, dan bahasa Arab — di setiap jenjang.' },
    { t: 'Program Akademik', d: 'Mata pelajaran inti dengan metode belajar aktif untuk kreativitas dan berpikir kritis.' },
    { t: 'Program Khusus', d: 'Bimbingan belajar tambahan, remedial, pengembangan minat bakat, hingga persiapan karier siswa SMKIT.' },
];

function Kurikulum() {
    return (
        <section id="kurikulum" className="band">
            <div className="wrap grid gap-12 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-20">
                <div className="reveal lg:sticky lg:top-28 lg:self-start">
                    <h2 className="h-section text-head">Kurikulum &amp; Program Pembelajaran</h2>
                    <p className="lead mt-5 max-w-[40ch] text-ink/65">Memadukan kurikulum nasional dengan nilai keislaman, didukung program akademik dan program khusus di setiap jenjang.</p>
                </div>
                <ul className="grid gap-x-10 gap-y-7 sm:grid-cols-2">
                    {KURIKULUM_PROGRAM.map((r, i) => (
                        <li key={r.t} className="reveal flex gap-4" style={at((i % 2) * 80)}>
                            <span className="mt-1 grid h-9 w-9 flex-none place-items-center rounded-full bg-soft"><BookOpen size={14} className="text-tint" /></span>
                            <span>
                                <span className="block font-display text-[21px] leading-snug text-head">{judul(r.t)}</span>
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

    useEffect(() => {
        if (reduced()) return;
        const t = setInterval(() => {
            if (paused) return;
            const el = row.current;
            if (!el) return;
            const atEnd = el.scrollLeft + el.clientWidth >= el.scrollWidth - 8;
            el.scrollTo({ left: atEnd ? 0 : el.scrollLeft + el.clientWidth * 0.75, behavior: 'smooth' });
        }, FASILITAS_AUTOPLAY_MS);
        return () => clearInterval(t);
    }, [paused]);

    return (
        <section id="fasilitas" className="band overflow-hidden bg-soft">
            <div className="wrap">
                <div className="flex flex-wrap items-end justify-between gap-6">
                    <SectionHead title="Tempat Anak Betah" lead="Geser untuk melihat fasilitas. Juga tersedia ruang kelas ber-AC dan ruang bimbingan konseling." className="!mb-0" align="left" />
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
                            <Photo image={f.image} sizes="(min-width: 640px) 340px, 78vw" alt={f.name} theme={T} shape={i % 2 ? 'soft' : 'arch'} className={`h-[420px] w-full ${i % 2 ? 'sm:h-[410px]' : 'sm:h-[470px]'}`} />
                            <figcaption className="mt-4 font-display text-[21px] text-head">{judul(f.name)}</figcaption>
                        </figure>
                    ))}
                </div>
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

    // Gulir, bukan animasi transform, agar tetap bisa digeser jari di layar sentuh.
    useEffect(() => {
        const el = row.current;
        if (!moving || paused || !el) return;
        let position = el.scrollLeft;
        let last = performance.now();
        let frame = requestAnimationFrame(function step(now) {
            // Satu putaran = jarak kartu pertama ke salinannya, jadi lompatan baliknya tak terlihat.
            const loop = (el.children[VIDEOS.length] as HTMLElement).offsetLeft - (el.children[0] as HTMLElement).offsetLeft;
            position = (position + (Math.max(0, now - last) / 1000) * VIDEO_SPEED_PX_PER_S) % loop;
            last = now;
            el.scrollLeft = position;
            frame = requestAnimationFrame(step);
        });
        return () => cancelAnimationFrame(frame);
    }, [moving, paused]);

    return (
        <section id="video" className="band overflow-hidden">
            <div className="wrap">
                <SectionHead title="Jejak Digital di Tiara Aksara" lead="Rekaman keseharian, acara, dan karya siswa di kanal YouTube resmi kami." />
                <div ref={row} className={`snap-x-row ${moving ? 'snap-none' : ''}`} tabIndex={0} aria-label="Galeri video"
                    onPointerEnter={() => setPaused(true)} onPointerLeave={() => setPaused(false)}
                    onFocusCapture={() => setPaused(true)} onBlurCapture={() => setPaused(false)}>
                    {(moving ? [...VIDEOS, ...VIDEOS] : VIDEOS).map((v, i) => {
                        const copy = i >= VIDEOS.length;
                        return (
                            <a key={`${v.id}-${copy}`} href={`https://www.youtube.com/watch?v=${v.id}`} target="_blank" rel="noreferrer" aria-hidden={copy || undefined} tabIndex={copy ? -1 : undefined} className="group block w-[78vw] flex-none sm:w-[320px]">
                                <div className="photo relative aspect-video w-full overflow-hidden rounded-[20px] shadow-[0_30px_60px_-30px_rgba(9,40,52,.45)]">
                                    <img src={media[v.thumb]} alt={v.title} loading="lazy" className="h-full w-full object-cover" />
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

/** Nomor dari admin boleh ditulis lokal ("0812-…") atau internasional. */
const waNumber = (phone: string) => phone.replace(/\D/g, '').replace(/^0/, '62');

function Ambulans() {
    const { enabled, phone, phoneLabel, text } = site.ambulance;
    const number = waNumber(phone);
    if (!enabled || !number) return null;

    return (
        <div className="wrap pb-[clamp(48px,6vw,80px)]">
            <div className="reveal rounded-3xl bg-soft p-7">
                <div className="flex flex-col gap-5 sm:flex-row sm:items-center sm:gap-8">
                    <span className="grid h-14 w-14 flex-none place-items-center rounded-full bg-white text-deep"><Ambulance size={26} /></span>
                    <div className="flex-1">
                        <h2 className="font-display text-[24px] text-head">Ambulans Gratis untuk Keluarga dan Warga Sekitar</h2>
                        <p className="mt-1 max-w-[52ch] text-[15px] text-ink/65">Tiara Aksara selalu berkomitmen menebar kebaikan dan kepedulian. Melalui program ambulans gratis, kami siap melayani murid, wali murid, dewan guru, serta masyarakat sekitar — wujud nyata nilai Islami yang mengajarkan berbagi, tolong-menolong, dan membantu sesama.</p>
                    </div>
                    {hasMedia('ambulans') && <img src={media.ambulans} alt="Armada ambulans gratis Tiara Aksara" className="hidden h-[84px] w-auto flex-none object-contain sm:block" />}
                    <div className="flex flex-none flex-col items-center gap-2 sm:max-w-[240px]">
                        <a href={waLink("Assalamu'alaikum, saya membutuhkan layanan ambulans gratis Tiara Aksara.", number)} target="_blank" rel="noreferrer" className="btn btn-line !whitespace-normal py-2 text-center">{text || `Hubungi ${phoneLabel}`}</a>
                        {text && <span className="text-[13px] text-ink/60">{phoneLabel}</span>}
                    </div>
                </div>
                <Accordion type="single" collapsible className="mt-5 border-t border-ink/10 pt-1">
                    <AccordionItem value="syarat">
                        <AccordionTrigger className="min-h-[52px] text-left text-[15px] font-semibold text-head hover:no-underline">Syarat dan Ketentuan Peminjaman</AccordionTrigger>
                        <AccordionContent className="pb-4">
                            <ul className="grid gap-2 text-[15px] text-ink/70">
                                {AMBULANCE_TERMS.map((t) => <li key={t} className="flex gap-2"><span className="mt-[9px] h-1 w-1 flex-none rounded-full bg-brand" aria-hidden />{t}</li>)}
                            </ul>
                        </AccordionContent>
                    </AccordionItem>
                </Accordion>
            </div>
        </div>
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
        <a href={postPath(n.slug)} className={`group ${utama ? 'block' : 'grid grid-cols-[120px_minmax(0,1fr)] items-center gap-4 sm:grid-cols-[200px_minmax(0,1fr)] sm:gap-6'}`}>
            <Photo image={n.image} sizes={utama ? '(min-width: 1024px) 660px, 90vw' : '200px'} alt={n.t} theme={u?.theme ?? T} shape="soft" className={`w-full ${utama ? 'aspect-[16/11]' : 'aspect-square'}`} />
            <div>
                <h3 className={`font-display leading-snug text-head decoration-brand underline-offset-4 group-hover:underline ${utama ? 'mt-5 text-[clamp(26px,2.6vw,36px)]' : 'text-[18px] sm:text-[20px]'}`}>{judul(n.t)}</h3>
                {utama && <p className="mt-2 max-w-[58ch] text-[15px] text-ink/65">{n.d}</p>}
                {tag}
            </div>
        </a>
    );
}

function Berita() {
    const [utama, ...lainnya] = site.news;
    if (!utama) return null;

    return (
        <section id="berita" className="band">
            <div className="wrap">
                <SectionHead title="Kabar Sekolah" />
                <Stagger className={`grid gap-10 ${lainnya.length > 0 ? 'lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] lg:gap-12' : ''}`}>
                    <Rise><Kabar n={utama} utama /></Rise>
                    {lainnya.length > 0 && (
                        <Rise className="grid content-start gap-8">
                            {lainnya.map((n, i) => <Kabar key={i} n={n} utama={false} />)}
                        </Rise>
                    )}
                </Stagger>
                <p className="reveal mt-10 text-center">
                    <a href={newsPath(null, 1)} className="btn btn-line">Lihat semua berita</a>
                </p>
            </div>
        </section>
    );
}

function FaqUmum() {
    return (
        <section id="faq" className="band">
            <div className="wrap">
                <SectionHead title="Yang Sering Ditanyakan" lead="Pertanyaan umum seputar Tiara Aksara dan SPMB." />
                <FaqList faqs={site.faqs} tone="night" split />
            </div>
        </section>
    );
}

export function Portal() {
    // Seksi tanpa isi tidak dirender, begitu juga menu yang menuju ke sana.
    const empty: Record<string, boolean> = {
        kehidupan: site.programs.length === 0,
        fasilitas: site.facilities.length === 0,
        berita: site.news.length === 0,
    };

    return (
        <ThemeScope theme={T}>
            <Navbar theme={T} links={links.filter((l) => !empty[l.id])} view="portal" onDark />
            {/* Urutan tetap (rancangan §5.1). */}
            <main>
                <HeroSlider />
                <Ribbon />
                <Angka />
                <Jenjang />
                <Pimpinan />
                <Tentang />
                <Alasan />
                <Kurikulum />
                {!empty.fasilitas && <Fasilitas />}
                {!empty.kehidupan && <Kehidupan />}
                <JejakDigital />
                {site.testimonials.length > 0 && (
                    <section id="testimoni" className="band bg-soft">
                        <div className="wrap"><Testimonials items={site.testimonials} /></div>
                    </section>
                )}
                <Berita />
                <LogoStrip id="logo" title="Jejak Alumni di PTN Favorit" lead="Lulusan Tiara Aksara melanjutkan ke berbagai perguruan tinggi negeri." logos={PTN_LOGOS} alt="Logo perguruan tinggi negeri" soft />
                <LogoStrip title="Kerja Sama Industri SMKIT" lead="Mitra perusahaan untuk kunjungan industri, praktik kerja, dan penyaluran lulusan SMKIT." logos={INDUSTRI_LOGOS} alt="Logo mitra industri" />
                <LogoStrip title="Kemitraan Strategis Tiara Aksara" lead="Perusahaan dan institusi yang mendukung program pendidikan Tiara Aksara." logos={STRATEGIS_LOGOS} alt="Logo mitra kemitraan strategis" soft />
                <FaqUmum />
                <Ambulans />
            </main>
            <Footer theme={T} view="portal" />
        </ThemeScope>
    );
}

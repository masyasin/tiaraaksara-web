import { useEffect, useRef, useState, type CSSProperties } from 'react';
import { Ambulance, BookOpen, ChevronLeft, ChevronRight, Play } from 'lucide-react';
import { site, waLink } from '@/data/site';
import { unitById, units } from '@/data/units';
import { hasMedia, media } from '@/data/media';
import { reduced } from '@/lib/reveal';
import { domainFor, hrefFor, scrollToId } from '@/lib/routing';
import { Star, rgb } from '@/components/ornaments';
import { Photo } from '@/components/Photo';
import { Counter, Words, at, heroTiming, useTilt } from '@/components/motion';
import { RegisterButton } from '@/components/RegisterButton';
import { EnrollPanel, Footer, Navbar, SectionHead, Testimonials, ThemeScope } from '@/components/layout';
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@/components/ui/accordion';
import type { Unit } from '@/types/page-data';

const T = site.portalTheme;
const links = [
    { id: 'jenjang', label: 'Jenjang' },
    { id: 'tentang', label: 'Tentang' },
    { id: 'kehidupan', label: 'Kegiatan' },
    { id: 'fasilitas', label: 'Fasilitas' },
    { id: 'berita', label: 'Berita' },
    { id: 'faq', label: 'FAQ' },
    { id: 'kontak', label: 'Kontak' },
];

const HERO = 'Mahkota ilmu untuk generasi berakhlak mulia.';
const H = heroTiming(HERO.split(' ').length, 120);
const HERO_SLIDE_MS = 5000;

// Tiap slot kolase hero berganti isi secara bergilir (posisi & ukuran tetap
// sama seperti desain prototipe — hanya kontennya hidup, atas permintaan
// engineer). hero-1 memakai `position` yang sudah disetel khusus; foto lain
// memakai posisi tengah default `Photo`.
const HERO_SLOT_A = [
    { k: 'hero-1', alt: 'Siswi Tiara Aksara dalam upacara bendera', position: '50% 30%' },
    { k: 'tkq', alt: 'Siswa TKQ Tiara Aksara' },
    { k: 'sdit', alt: 'Siswa SDIT Tiara Aksara' },
] as const;
const HERO_SLOT_B = [
    { k: 'hero-2', alt: 'Siswa TKIT bermain bersama guru' },
    { k: 'act-seni', alt: 'Siswa Tiara Aksara berkreasi seni' },
    { k: 'tkit', alt: 'Siswa TKIT Tiara Aksara' },
] as const;
const HERO_SLOT_C = [
    { k: 'hero-3', alt: 'Siswa SDIT membaca bersama' },
    { k: 'act-ibadah', alt: 'Siswa Tiara Aksara membiasakan ibadah' },
    { k: 'smpit', alt: 'Siswa SMPIT Tiara Aksara' },
] as const;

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

// Sumber pertanyaan: tiaraaksara.sch.id/faq (halaman resmi yayasan). Jawaban
// disesuaikan dengan mekanisme situs baru ini — live menjawab "daftar lewat
// Aplikasi Tiara Aksara Mobile", tapi proyek ini pendaftarannya lewat
// aplikasi SPMB terpisah via tombol "Daftar" (CLAUDE §7, BR-001) — Aplikasi
// Tiara Aksara Mobile juga akan diganti (dikonfirmasi ke engineer). Jenjang
// di jawaban asli juga diperbaiki — live hanya menyebut 5 jenjang, tak
// menyebut Pesantren.
const FAQ_UMUM = [
    { q: 'Mengapa memilih sekolah di Tiara Aksara?', a: 'Tiara Aksara memadukan kurikulum nasional, nilai-nilai Islam, dan pembinaan karakter secara seimbang — siswa unggul akademik sekaligus berakhlak mulia.' },
    { q: 'Kapan pendaftaran siswa baru dibuka?', a: 'Pendaftaran dibuka setiap tahun ajaran baru, biasanya mulai bulan Oktober hingga kuota terpenuhi.' },
    { q: 'Bagaimana cara mendaftar?', a: 'Klik tombol "Daftar" di situs ini untuk menuju aplikasi SPMB resmi, atau datang langsung ke sekolah.' },
    { q: 'Apa saja persyaratan pendaftaran?', a: 'Fotokopi akta kelahiran, kartu keluarga, pas foto terbaru, dan dokumen pendukung lain sesuai jenjang.' },
    { q: 'Berapa biaya pendaftaran dan pendidikan?', a: 'Informasi biaya dapat diperoleh langsung ke sekolah atau lewat brosur resmi.' },
    { q: 'Apakah menerima siswa pindahan?', a: 'Ya, sesuai kuota yang tersedia.' },
    { q: 'Jenjang pendidikan apa saja yang tersedia?', a: 'TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren — dengan kurikulum terpadu berbasis nilai Islam.' },
    { q: 'Bagaimana cara mendapat informasi lebih lanjut?', a: 'Hubungi kami lewat telepon/WhatsApp, media sosial, atau kunjungi sekolah langsung.' },
    { q: 'Apakah ada kegiatan ekstrakurikuler?', a: 'Ya, beragam ekstrakurikuler olahraga, seni, sains, dan keagamaan.' },
    { q: 'Apakah siswa mendapat seragam dari sekolah?', a: 'Ya, seragam disediakan setelah pendaftaran dan administrasi selesai.' },
    { q: 'Apakah ada daftar tunggu bila kuota penuh?', a: 'Ya, calon siswa dimasukkan daftar tunggu dan dihubungi bila ada kursi kosong.' },
    { q: 'Apakah pendaftaran dibatasi kuota per kelas?', a: 'Ya, tiap kelas punya kuota tertentu, sehingga pendaftaran ditutup bila kuota telah terpenuhi.' },
    { q: 'Apakah ada program pengenalan sekolah untuk siswa baru?', a: 'Ya, sekolah menerapkan masa adaptasi (MPLS) di awal masuk.' },
    { q: 'Apakah di Tiara Aksara ada Wisuda Tahfidz?', a: 'Ada, dilaksanakan bersamaan dengan wisuda akademik sebagai penghargaan bagi siswa yang telah menghafal Al-Qur’an.' },
] as const;

type HeroPhoto = { k: string; alt: string; position?: string };

function HeroSlide({ photos, index, shape, frame }: { photos: readonly HeroPhoto[]; index: number; shape: 'arch' | 'soft'; frame?: boolean }) {
    return (
        <>
            {photos.map((p, i) => (
                <div key={p.k} className="absolute inset-0 transition-opacity duration-700" style={{ opacity: i === index ? 1 : 0 }} aria-hidden={i !== index || undefined}>
                    <Photo k={p.k} alt={p.alt} theme={T} shape={shape} frame={frame} eager kenburns position={p.position} className="h-full w-full" />
                </div>
            ))}
        </>
    );
}

function Hero() {
    const [slide, setSlide] = useState(0);
    useEffect(() => {
        if (reduced()) return;
        const t = setInterval(() => setSlide((i) => (i + 1) % HERO_SLOT_A.length), HERO_SLIDE_MS);
        return () => clearInterval(t);
    }, []);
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
                        <RegisterButton src="hero">Daftar sekarang</RegisterButton>
                        <button type="button" onClick={() => scrollToId('jenjang')} className="btn btn-line">Lihat enam jenjang</button>
                    </div>
                </div>

                <div className="enter relative mx-auto h-[440px] w-full max-w-[600px] sm:h-[560px]" style={at(H.extra - 200)}>
                    <div className="absolute bottom-0 left-0 h-[92%] w-[58%]">
                        <HeroSlide photos={HERO_SLOT_A} index={slide} shape="arch" frame />
                    </div>
                    <div data-speed="-0.04" className="absolute right-0 top-0 h-[40%] w-[44%]">
                        <HeroSlide photos={HERO_SLOT_B} index={slide} shape="soft" />
                    </div>
                    <div data-speed="0.05" className="absolute bottom-[4%] right-[2%] h-[50%] w-[38%]">
                        <HeroSlide photos={HERO_SLOT_C} index={slide} shape="arch" />
                    </div>
                    <span className="absolute left-[54%] top-[6%] block"><Star size={30} className="spin-slow text-gold" /></span>
                    {[[4, 18, 0], [96, 52, 900], [48, 96, 1800]].map(([x, y, t]) => (
                        <span key={t} className="twinkle absolute block" style={{ left: `${x}%`, top: `${y}%`, '--t': t } as CSSProperties}><Star size={12} className="text-gold" /></span>
                    ))}
                    <div className="bob absolute -bottom-6 left-[8%] flex items-center gap-3 rounded-2xl bg-white/95 px-5 py-4 shadow-[0_20px_50px_-20px_rgba(7,37,25,.45)] backdrop-blur sm:left-[18%]">
                        <Counter to={29} className="font-display text-[30px] leading-none text-gold" />
                        <span className="text-[14px] leading-snug text-deep/70">tahun mendidik,<br />berawal dari sebuah TPA</span>
                    </div>
                </div>
            </div>
        </section>
    );
}

const RIBBON = ["Tahfidz Al-Qur'an", 'Multiple Intelligence', 'Terakreditasi A', 'Pembiasaan ibadah', 'Kelas industri', 'Ramah anak', 'Kolam renang', 'Sejak 1997'];

function Ribbon() {
    const row = (hidden: boolean) => (
        <div className="flex flex-none items-center" aria-hidden={hidden || undefined}>
            {RIBBON.map((r) => (
                <span key={r} className="flex items-center whitespace-nowrap">
                    <span className="px-7 font-display text-[clamp(22px,2.6vw,34px)] text-deep">{r}</span>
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
        <a href={hrefFor(u.id)} className="reveal group block" style={{ '--d': (i % 3) * 90 } as CSSProperties}>
            <div className="tilt" onPointerMove={tilt.onPointerMove} onPointerLeave={tilt.onPointerLeave}>
                <Photo k={u.id} alt={`Siswa ${u.name}`} theme={u.theme} shape="arch" cutout={u.id !== 'pesantren'} position="center 30%" className="aspect-[4/5] w-full" />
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

function Pimpinan() {
    return (
        <section className="band">
            <div className="wrap">
                <SectionHead title="Dipimpin guru-guru terbaik" lead="Kepala sekolah di tiap jenjang, mendampingi langsung keseharian belajar anak Anda." />
                <div className="grid grid-cols-2 gap-x-6 gap-y-10 sm:grid-cols-4">
                    {LEADERS.map((l) => (
                        <figure key={l.name} className="reveal text-center">
                            <img src={media[l.photo]} alt={l.name} className="mx-auto h-[140px] w-[140px] rounded-full object-cover object-top shadow-[0_20px_40px_-20px_rgba(7,37,25,.4)] sm:h-[160px] sm:w-[160px]" />
                            <figcaption className="mt-4">
                                <span className="block font-display text-[17px] leading-snug text-head">{l.name}</span>
                                <span className="mt-1 block text-[13px] text-ink/60">{l.role}</span>
                            </figcaption>
                        </figure>
                    ))}
                </div>
            </div>
        </section>
    );
}

function LogoStrip({ title, lead, logos, alt, soft }: { title: string; lead: string; logos: readonly string[]; alt: string; soft?: boolean }) {
    return (
        <section className={`band ${soft ? 'bg-soft' : ''}`}>
            <div className="wrap text-center">
                <h2 className="h-section text-head">{title}</h2>
                <p className="lead mx-auto mt-5 max-w-[58ch] text-ink/65">{lead}</p>
                <div className="reveal mt-10 flex flex-wrap items-center justify-center gap-x-10 gap-y-6">
                    {logos.map((k) => (
                        <img key={k} src={media[k]} alt={alt} className="h-16 w-auto object-contain opacity-80 grayscale transition-all duration-300 hover:opacity-100 hover:grayscale-0" />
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
                    <h2 className="h-section text-head">Berawal dari sebuah TPA kecil di Kampung Gebang</h2>
                    <p className="lead mt-6 text-ink/70">Pada 25 April 1997, Abah Saiful Milah merintis Taman Pendidikan Al-Qur&apos;an sederhana. Rintisan itu kini tumbuh menjadi Yayasan Lembaga Islam Tiara Aksara dengan enam jenjang pendidikan.</p>
                    <p className="lead mt-4 text-ink/70">Tiara Aksara berarti mahkota ilmu: harapan agar ilmu menjadi kemuliaan yang dikenakan setiap anak sepanjang hidupnya.</p>
                    <figure className="mt-10 rounded-3xl bg-soft p-7">
                        <blockquote className="font-display text-[24px] leading-snug text-head">&ldquo;Melahirkan generasi yang berilmu, beriman, dan berakhlak mulia.&rdquo;</blockquote>
                        <figcaption className="mt-4 flex items-center gap-3 text-[14px] text-ink/60">
                            {hasMedia('ketua-yayasan') && <img src={media['ketua-yayasan']} alt="H. Saiful Milah, S.Pd.I" className="h-11 w-11 flex-none rounded-full object-cover" />}
                            H. Saiful Milah, S.Pd.I, Ketua Yayasan
                        </figcaption>
                    </figure>
                    <dl className="mt-10 grid grid-cols-2 gap-x-8 gap-y-7 sm:grid-cols-4">
                        {site.stats.map((x) => (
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

const EMPTY_PROGRAM = { t: '', items: [] as string[] };
const programAt = (i: number) => site.programs[i] ?? EMPTY_PROGRAM;

const ACTS = [
    { k: 'act-ibadah', p: programAt(0), cls: 'lg:col-span-5 lg:row-span-2', shape: 'arch' as const, alt: 'Siswa membaca Al-Qur\'an saat munaqosyah' },
    { k: 'act-seni', p: programAt(1), cls: 'lg:col-span-7', shape: 'soft' as const, alt: 'Penampilan tari siswa' },
    { k: 'act-ekskul', p: programAt(2), cls: 'lg:col-span-4', shape: 'soft' as const, alt: 'Pramuka Tiara Aksara' },
    { k: 'act-outing', p: programAt(3), cls: 'lg:col-span-3', shape: 'soft' as const, alt: 'Siswa saat outing class' },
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
                            <figcaption className="pointer-events-none absolute inset-x-0 bottom-0 rounded-b-[28px] p-6 text-white" style={{ background: 'linear-gradient(to top, rgba(4,24,16,.82), rgba(4,24,16,0))' }}>
                                <span className="block font-display text-[26px]">{a.p.t}</span>
                                <span className="mt-1 block text-[14px] text-white/80">{a.p.items.join(', ')}</span>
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
                    {site.reasons.map((r, i) => (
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

const KURIKULUM_PROGRAM = [
    { t: 'Kurikulum Nasional', d: 'Capaian pembelajaran resmi tiap jenjang, dipadukan literasi, numerasi, dan keterampilan abad ke-21.' },
    { t: 'Kurikulum Khas Islami', d: 'Pelajaran diniyah — akidah, fikih, sirah, dan bahasa Arab — di setiap jenjang.' },
    { t: 'Program akademik', d: 'Mata pelajaran inti dengan metode belajar aktif untuk kreativitas dan berpikir kritis.' },
    { t: 'Program khusus', d: 'Bimbingan belajar tambahan, remedial, pengembangan minat bakat, hingga persiapan karier siswa SMKIT.' },
];

function Kurikulum() {
    return (
        <section id="kurikulum" className="band">
            <div className="wrap grid gap-12 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-20">
                <div className="reveal lg:sticky lg:top-28 lg:self-start">
                    <h2 className="h-section text-head">Kurikulum &amp; program pembelajaran</h2>
                    <p className="lead mt-5 max-w-[40ch] text-ink/65">Memadukan kurikulum nasional dengan nilai keislaman, didukung program akademik dan program khusus di setiap jenjang.</p>
                </div>
                <ul className="grid gap-x-10 gap-y-7 sm:grid-cols-2">
                    {KURIKULUM_PROGRAM.map((r, i) => (
                        <li key={r.t} className="reveal flex gap-4" style={at((i % 2) * 80)}>
                            <span className="mt-1 grid h-9 w-9 flex-none place-items-center rounded-full bg-soft"><BookOpen size={14} className="text-gold" /></span>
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
    { k: 'fac-kolam', t: 'Kolam renang' },
    { k: 'fac-perpus', t: 'Perpustakaan' },
    { k: 'fac-lab', t: 'Laboratorium komputer' },
    { k: 'fac-taman', t: 'Taman bermain' },
    { k: 'fac-mushola', t: 'Mushola' },
    { k: 'fac-lapangan', t: 'Lapangan olahraga' },
    { k: 'fac-bankmini', t: 'Bank Mini & Tiara Mart' },
    { k: 'fac-uks', t: 'UKS' },
    { k: 'fac-gazebo', t: 'Gazebo' },
];

const EDGE = 'max(calc((100vw - 1240px) / 2 + max(5vw, 20px)), max(5vw, 20px))';

const FASILITAS_AUTOPLAY_MS = 3500;

function Fasilitas() {
    const row = useRef<HTMLDivElement>(null);
    const [paused, setPaused] = useState(false);
    const move = (d: number) => row.current?.scrollBy({ left: d * row.current.clientWidth * 0.75, behavior: 'smooth' });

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
                    <SectionHead title="Fasilitas yang membuat anak betah" lead="Juga tersedia ruang kelas ber-AC dan ruang bimbingan konseling." className="!mb-0" />
                    <div className="reveal flex gap-2">
                        <button aria-label="Fasilitas sebelumnya" onClick={() => move(-1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-deep shadow-[0_8px_24px_-12px_rgba(7,37,25,.4)]"><ChevronLeft size={20} /></button>
                        <button aria-label="Fasilitas berikutnya" onClick={() => move(1)} className="grid h-12 w-12 place-items-center rounded-full bg-white text-deep shadow-[0_8px_24px_-12px_rgba(7,37,25,.4)]"><ChevronRight size={20} /></button>
                    </div>
                </div>
            </div>
            <div ref={row} className="snap-x-row mt-12" style={{ paddingInline: EDGE, scrollPaddingInline: EDGE }} tabIndex={0} aria-label="Galeri fasilitas"
                onKeyDown={(e) => { if (e.key === 'ArrowRight') move(1); if (e.key === 'ArrowLeft') move(-1); }}
                onPointerEnter={() => setPaused(true)} onPointerLeave={() => setPaused(false)}
                onFocusCapture={() => setPaused(true)} onBlurCapture={() => setPaused(false)}>
                {FACS.map((f, i) => (
                    <figure key={f.k} className="group w-[78vw] flex-none sm:w-[380px]">
                        <Photo k={f.k} alt={f.t} theme={T} shape={i % 2 ? 'soft' : 'arch'} className="h-[420px] w-full" />
                        <figcaption className="mt-4 font-display text-[21px] text-head">{f.t}</figcaption>
                    </figure>
                ))}
            </div>
        </section>
    );
}

function JejakDigital() {
    return (
        <section className="band overflow-hidden">
            <div className="wrap">
                <SectionHead title="Jejak digital di Tiara Aksara" lead="Rekaman keseharian, acara, dan karya siswa di kanal YouTube resmi kami." />
            </div>
            <div className="snap-x-row" style={{ paddingInline: EDGE, scrollPaddingInline: EDGE }} tabIndex={0} aria-label="Galeri video">
                {VIDEOS.map((v) => (
                    <a key={v.id} href={`https://www.youtube.com/watch?v=${v.id}`} target="_blank" rel="noreferrer" className="group block w-[78vw] flex-none sm:w-[320px]">
                        <div className="photo relative aspect-video w-full overflow-hidden rounded-[20px] shadow-[0_30px_60px_-30px_rgba(7,37,25,.45)]">
                            <img src={media[v.thumb]} alt={v.title} loading="lazy" className="h-full w-full object-cover" />
                            <span className="absolute inset-0 grid place-items-center bg-black/15 transition-colors group-hover:bg-black/25">
                                <span className="grid h-14 w-14 place-items-center rounded-full bg-white/90 text-deep shadow-lg transition-transform group-hover:scale-110"><Play size={22} className="ml-1" fill="currentColor" /></span>
                            </span>
                        </div>
                        <span className="mt-3 block font-display text-[16px] leading-snug text-head group-hover:underline">{v.title}</span>
                    </a>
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
                    {site.news.map((n, i) => {
                        const u = unitById[n.unit];
                        // TKIT: teks kecil memakai accentText (bukan brand) — 07 §2.3, kontras ≥ 4,5:1.
                        const textColor = rgb(u.theme.accentText ?? u.theme.brand);
                        return (
                            <a key={n.t} href="https://tiaraaksara.sch.id/blog-grid/" target="_blank" rel="noreferrer" className="reveal group block" style={at(i * 90)}>
                                <Photo k={`news-${i + 1}`} alt={n.t} theme={u.theme} shape="soft" className="aspect-[4/3] w-full" />
                                <span className="mt-5 inline-flex items-center gap-2 text-[14px] font-semibold" style={{ color: textColor }}><span className="h-2 w-2 rounded-full" style={{ background: textColor }} />{u.name}</span>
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

function FaqUmum() {
    return (
        <section id="faq" className="band">
            <div className="wrap">
                <SectionHead title="Yang sering ditanyakan" lead="Pertanyaan umum seputar Tiara Aksara dan SPMB." />
                <Accordion type="single" collapsible className="reveal grid gap-3">
                    {FAQ_UMUM.map((f, i) => (
                        <AccordionItem key={f.q} value={`q${i}`} className="rounded-3xl border-0 bg-soft px-6">
                            <AccordionTrigger className="min-h-[68px] text-left font-display text-[18px] font-normal text-head hover:no-underline">{f.q}</AccordionTrigger>
                            <AccordionContent className="max-w-[62ch] pb-6 text-[15px] text-ink/70">{f.a}</AccordionContent>
                        </AccordionItem>
                    ))}
                </Accordion>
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
                <Pimpinan />
                <LogoStrip title="Jejak alumni di PTN favorit" lead="Lulusan Tiara Aksara melanjutkan ke berbagai perguruan tinggi negeri." logos={PTN_LOGOS} alt="Logo perguruan tinggi negeri" soft />
                <LogoStrip title="Kerja sama industri SMKIT" lead="Mitra perusahaan untuk kunjungan industri, praktik kerja, dan penyaluran lulusan SMKIT." logos={INDUSTRI_LOGOS} alt="Logo mitra industri" />
                <LogoStrip title="Kemitraan strategis Tiara Aksara" lead="Perusahaan dan institusi yang mendukung program pendidikan Tiara Aksara." logos={STRATEGIS_LOGOS} alt="Logo mitra kemitraan strategis" soft />
                <Tentang />
                <Kehidupan />
                <Alasan />
                <Kurikulum />
                <Fasilitas />
                <JejakDigital />
                <section className="band bg-soft">
                    <div className="wrap"><Testimonials items={site.testimonials} /></div>
                </section>
                <Berita />
                <FaqUmum />
                <div className="wrap">
                    <div className="reveal rounded-3xl bg-soft p-7">
                        <div className="flex flex-col gap-5 sm:flex-row sm:items-center sm:gap-8">
                            <span className="grid h-14 w-14 flex-none place-items-center rounded-full bg-white text-gold"><Ambulance size={26} /></span>
                            <div className="flex-1">
                                <h2 className="font-display text-[24px] text-head">Ambulans gratis untuk keluarga dan warga sekitar</h2>
                                <p className="mt-1 max-w-[52ch] text-[15px] text-ink/65">Tiara Aksara selalu berkomitmen menebar kebaikan dan kepedulian. Melalui program ambulans gratis, kami siap melayani murid, wali murid, dewan guru, serta masyarakat sekitar — wujud nyata nilai Islami yang mengajarkan berbagi, tolong-menolong, dan membantu sesama.</p>
                            </div>
                            {hasMedia('ambulans') && <img src={media.ambulans} alt="Armada ambulans gratis Tiara Aksara" className="hidden h-[84px] w-auto flex-none object-contain sm:block" />}
                            <a href={waLink("Assalamu'alaikum, saya membutuhkan layanan ambulans gratis Tiara Aksara.")} target="_blank" rel="noreferrer" className="btn btn-line flex-none">Hubungi {site.contact.whatsappLabel}</a>
                        </div>
                        <Accordion type="single" collapsible className="mt-5 border-t border-ink/10 pt-1">
                            <AccordionItem value="syarat" className="border-0">
                                <AccordionTrigger className="min-h-[52px] text-left text-[15px] font-semibold text-head hover:no-underline">Syarat dan ketentuan peminjaman</AccordionTrigger>
                                <AccordionContent className="pb-4">
                                    <ul className="grid gap-2 text-[15px] text-ink/70">
                                        {AMBULANCE_TERMS.map((t) => <li key={t} className="flex gap-2"><span className="mt-[9px] h-1 w-1 flex-none rounded-full bg-gold" aria-hidden />{t}</li>)}
                                    </ul>
                                </AccordionContent>
                            </AccordionItem>
                        </Accordion>
                    </div>
                </div>
                <EnrollPanel theme={T} photo="spmb" />
            </main>
            <Footer theme={T} view="portal" />
        </ThemeScope>
    );
}

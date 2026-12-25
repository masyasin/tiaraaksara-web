import type { CSSProperties } from 'react';
import { FaqList } from '@/components/FaqList';
import { site, waLink } from '@/data/site';
import { units } from '@/data/units';
import { judul } from '@/lib/judul';
import { newsPath } from '@/lib/news';
import { domainFor, hrefFor } from '@/lib/routing';
import { GeoPattern, Star, rgb } from '@/components/ornaments';
import { NewsCardLink } from '@/components/NewsCardLink';
import { Photo } from '@/components/Photo';
import { Words, at, heroTiming, useTilt } from '@/components/motion';
import { RegisterButton } from '@/components/RegisterButton';
import { EnrollPanel, Footer, Navbar, SectionHead, Testimonials, ThemeScope } from '@/components/layout';
import type { Unit } from '@/types/page-data';

const links = [
    { id: 'profil', label: 'Profil' },
    { id: 'program', label: 'Program' },
    { id: 'keseharian', label: 'Keseharian' },
    { id: 'faq', label: 'Tanya Jawab' },
    { id: 'spmb', label: 'Pendaftaran' },
];

function Hero({ u }: { u: Unit }) {
    const t = u.theme;
    const night = !!t.night;
    const H = heroTiming(u.name.split(' ').length, 140);
    // TKIT: teks kecil (tagline) memakai accentText (bukan brand) — 07 §2.3, kontras ≥ 4,5:1.
    const taglineColor = night ? rgb(t.soft) : rgb(t.accentText ?? t.brand);
    // Ornamen: warna unit di latar terang, tint mudanya di hero malam.
    const ornament = night ? 'text-glow' : 'text-tint';
    const { model, hero2 } = u.images;
    // Tanpa foto potong (Pesantren), foto kegiatan naik ke lengkung utama; sisipannya ditiadakan agar tidak kembar.
    const promoted = !model && !!hero2;
    return (
        <section className={`relative overflow-hidden ${night ? 'on-deep -mt-20 pt-20 text-white' : ''}`} style={night ? { background: `radial-gradient(110% 90% at 80% 10%, ${rgb(t.brand)}, ${rgb(t.deep)} 65%)` } : undefined}>
            {night ? <GeoPattern color={rgb(t.soft)} opacity={0.1} size={84} /> : (
                <div aria-hidden className="pointer-events-none absolute -right-48 -top-24 h-[760px] w-[760px] rounded-full" style={{ background: `radial-gradient(closest-side, ${rgb(t.brand, 0.12)}, transparent)` }} />
            )}
            <div className="wrap relative grid items-center gap-14 pb-20 pt-8 md:pt-12 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-12 lg:pb-28">
                <div>
                    <a href={hrefFor('portal')} className={`enter inline-flex min-h-[40px] items-center text-[14px] ${night ? 'text-white/60 hover:text-white' : 'text-ink/50 hover:text-head'}`} style={at(40)}>
                        {domainFor('portal')}<span className="px-1.5 opacity-50">/</span><span style={{ color: night ? rgb(t.soft) : rgb(t.brand) }}>{u.id}</span>
                    </a>
                    <p className={`enter mt-3 font-arabic text-[clamp(26px,3vw,34px)] ${ornament}`} dir="rtl" lang="ar" style={at(90)}>{u.arabic}</p>
                    <h1 className={`h-display mt-2 text-[clamp(44px,6vw,76px)] ${night ? '' : 'text-head'}`}><Words text={u.name} start={H.title} /></h1>
                    <p className="enter mt-4 font-display text-[clamp(21px,2.2vw,28px)]" style={{ ...at(H.body), color: taglineColor }}>{u.tagline}</p>
                    <p className={`lead enter mt-6 max-w-[50ch] ${night ? 'text-white/75' : 'text-ink/65'}`} style={at(H.body + 60)}>{u.intro}</p>
                    <div className="enter mt-9 flex flex-wrap gap-3" style={at(H.actions)}>
                        <RegisterButton unit={u.id} src="hero" className={`btn ${night ? 'btn-light' : 'btn-primary'}`}>Daftar ke {u.short}</RegisterButton>
                        <a href={waLink(`Assalamu'alaikum, saya ingin informasi ${u.name}.`)} target="_blank" rel="noreferrer" className={night ? 'btn border border-white/30 text-white hover:bg-white/10' : 'btn btn-line'}>Konsultasi lewat WhatsApp</a>
                    </div>
                    <dl className="enter mt-10 flex flex-wrap gap-2.5" style={at(H.extra)}>
                        {u.facts.map((f) => (
                            <div key={f.k} className={`rounded-2xl px-4 py-2.5 ${night ? 'bg-white/10' : 'bg-soft'}`}>
                                <dt className={`text-[12px] ${night ? 'text-white/55' : 'text-ink/50'}`}>{f.k}</dt>
                                <dd className={`text-[15px] font-semibold ${night ? 'text-white' : 'text-head'}`}>{f.v}</dd>
                            </div>
                        ))}
                    </dl>
                </div>

                <div className="enter relative mx-auto h-[460px] w-full max-w-[560px] sm:h-[580px]" style={at(H.title + 100)}>
                    <Photo image={model ?? hero2} sizes={promoted ? '(min-width: 640px) 500px, 88vw' : '(min-width: 640px) 370px, 66vw'} alt={`Siswa ${u.name}`} theme={t} shape="arch" frame eager kenburns={u.id === 'pesantren'} cutout={u.id !== 'pesantren' && !!model} position="center 30%" className={`group absolute right-0 top-0 h-[94%] ${promoted ? 'w-[88%]' : 'w-[66%]'}`} />
                    {!promoted && (
                        <div data-speed="0.05" className="absolute bottom-0 left-0 h-[42%] w-[52%]">
                            <Photo image={hero2} sizes="(min-width: 640px) 290px, 52vw" alt={`Kegiatan belajar ${u.name}`} theme={t} shape="soft" eager kenburns className="h-full w-full" />
                        </div>
                    )}
                    <span className="absolute left-[14%] top-[12%] block"><Star size={28} className={`spin-slow ${ornament}`} /></span>
                    <span className="twinkle absolute left-[4%] top-[48%] block" style={{ '--t': 700 } as CSSProperties}><Star size={12} className={ornament} /></span>
                </div>
            </div>
        </section>
    );
}

function Pillars({ u }: { u: Unit }) {
    return (
        <section id="profil" className="band">
            <div className="wrap">
                <SectionHead title={`Yang Kami Jaga di ${u.short}`} lead="Nilai yang sama dengan seluruh keluarga Tiara Aksara, diterjemahkan sesuai usia jenjang ini." />
                <div className="grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                    {u.pillars.map((p, i) => (
                        <div key={p.t} className="reveal" style={at(i * 90)}>
                            <span className="grid h-14 w-14 place-items-center rounded-t-full rounded-b-2xl bg-soft"><Star size={18} className="text-tint" /></span>
                            <h3 className="mt-6 font-display text-[23px] leading-snug text-head">{judul(p.t)}</h3>
                            <p className="mt-2 text-[16px] text-ink/65">{p.d}</p>
                        </div>
                    ))}
                </div>
            </div>
        </section>
    );
}

function Programs({ u }: { u: Unit }) {
    const smk = u.id === 'smkit';
    return (
        <section id="program" className="band bg-soft">
            <div className="wrap grid gap-14 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:gap-20">
                <div className="reveal lg:sticky lg:top-28 lg:self-start">
                    <h2 className="h-section text-head">{smk ? 'Empat Kompetensi Keahlian' : `Belajar di ${u.short}`}</h2>
                    <p className="lead mt-5 max-w-[40ch] text-ink/65">{smk ? 'Didukung 15 perusahaan mitra untuk kunjungan industri dan praktik kerja.' : 'Program utama yang dijalani siswa setiap pekan.'}</p>
                    <Photo image={u.images.hero3} sizes="380px" alt={`Kegiatan ${u.name}`} theme={u.theme} shape="arch" frame className="mt-10 hidden aspect-[4/5] w-full max-w-[380px] lg:block" />
                </div>
                <div className="grid gap-5">
                    {u.programs.map((p, i) => (
                        <article key={p.t} className="reveal flex gap-6 rounded-[28px] bg-paper p-7 shadow-[0_20px_50px_-35px_rgba(9,40,52,.5)] transition-[transform,box-shadow] duration-500 hover:-translate-y-1 hover:shadow-[0_30px_60px_-30px_rgba(9,40,52,.55)] sm:p-8" style={at(i * 80)}>
                            <span className={`grid flex-none place-items-center rounded-t-full rounded-b-xl font-display text-white ${smk ? 'h-16 w-16 text-[20px]' : 'h-14 w-14'}`} style={{ background: `linear-gradient(160deg, ${rgb(u.theme.brand)}, ${rgb(u.theme.deep)})` }}>
                                {smk ? p.tags?.[0] : <Star size={18} className="text-glow" />}
                            </span>
                            <div>
                                <h3 className="font-display text-[24px] leading-snug text-head">{judul(p.t)}</h3>
                                <p className="mt-2 text-[16px] text-ink/65">{p.d}</p>
                            </div>
                        </article>
                    ))}
                    <Photo image={u.images.hero3} sizes="90vw" alt={`Kegiatan ${u.name}`} theme={u.theme} shape="soft" className="reveal aspect-[16/10] w-full lg:hidden" />
                </div>
            </div>
        </section>
    );
}

function Day({ u }: { u: Unit }) {
    return (
        <section id="keseharian" className="band">
            <div className="wrap grid gap-12 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:gap-20">
                <div className="reveal">
                    <h2 className="h-section text-head">{judul(u.dayTitle)}</h2>
                    <p className="lead mt-5 max-w-[42ch] text-ink/65">Ritme yang menyeimbangkan ibadah, belajar, dan waktu untuk tumbuh.</p>
                    <p className="mt-5 text-[13px] text-ink/45">Jadwal contoh; jadwal resmi dapat berbeda per kelas.</p>
                    <div className="mt-8 flex flex-wrap gap-2">
                        {u.facilities.map((f) => <span key={f} className="chip">{f}</span>)}
                    </div>
                </div>
                <ol className="relative">
                    <span aria-hidden className="draw-line absolute bottom-6 left-[7px] top-6 w-px" style={{ background: 'linear-gradient(rgb(var(--brand)), rgb(var(--brand) / 0.1))' }} />
                    {u.day.map((d, i) => (
                        <li key={d.time} className="reveal relative grid grid-cols-[16px_92px_minmax(0,1fr)] items-baseline gap-4 py-4 sm:grid-cols-[16px_120px_minmax(0,1fr)]" style={at(i * 60)}>
                            <span className="relative top-[2px] h-[15px] w-[15px] rounded-full border-2 bg-white" style={{ borderColor: 'rgb(var(--brand))' }} />
                            <time className="whitespace-nowrap font-display text-[clamp(26px,3vw,34px)] leading-none text-tint">{d.time}</time>
                            <span className="text-[17px] text-ink/80">{d.t}</span>
                        </li>
                    ))}
                </ol>
            </div>
        </section>
    );
}

function Faq({ u }: { u: Unit }) {
    return (
        <section id="faq" className="band">
            <div className="wrap grid gap-10 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-20">
                <div className="reveal">
                    <h2 className="h-section text-head">Yang Sering Ditanyakan</h2>
                    <p className="lead mt-5 text-ink/65">Belum menemukan jawabannya? Tim SPMB siap membantu, {site.contact.hours}.</p>
                    <a href={waLink(`Assalamu'alaikum, saya punya pertanyaan tentang ${u.name}.`)} target="_blank" rel="noreferrer" className="btn btn-line mt-7">Tanya lewat WhatsApp</a>
                </div>
                {/* Tanpa `split`: judulnya sudah mengisi kolom kiri. */}
                <FaqList faqs={u.faq} tone="deep" defaultOpen className="content-start" />
            </div>
        </section>
    );
}

function MiniCard({ x, i }: { x: Unit; i: number }) {
    const tilt = useTilt(6);
    return (
        <a href={hrefFor(x.id)} className="reveal group block" style={{ '--d': i * 60 } as CSSProperties}>
            <div className="tilt" onPointerMove={tilt.onPointerMove} onPointerLeave={tilt.onPointerLeave}>
                <Photo image={x.images.model ?? x.images.hero2} sizes="(min-width: 1024px) 220px, (min-width: 640px) 30vw, 45vw" alt={`Siswa ${x.name}`} theme={x.theme} shape="arch" cutout={x.id !== 'pesantren' && !!x.images.model} position="center 30%" className="aspect-[4/5] w-full" />
            </div>
            <span className="mt-3 block font-display text-[19px] text-head">{x.name}</span>
            <span className="block text-[13px] text-ink/55">{x.age}</span>
        </a>
    );
}

/** Tiga berita jenjang ini; server hanya mengirim berita unit pada subdomainnya. */
function Berita({ u }: { u: Unit }) {
    const news = site.news.filter((n) => n.unit === u.id);
    if (news.length === 0) return null;

    return (
        <section id="berita" className="band">
            <div className="wrap">
                <SectionHead title={`Kabar ${u.short}`} />
                <ul className="grid gap-x-6 gap-y-10 md:grid-cols-3">
                    {news.map((n, i) => (
                        <li key={n.slug} className="reveal" style={at(i * 80)}>
                            <NewsCardLink slug={n.slug} title={n.t} unit={n.unit} image={n.image} />
                        </li>
                    ))}
                </ul>
                <p className="reveal mt-10 text-center">
                    <a href={newsPath(null, 1)} className="btn btn-line">Lihat semua berita {u.short}</a>
                </p>
            </div>
        </section>
    );
}

function OtherUnits({ u }: { u: Unit }) {
    const others = units.filter((x) => x.id !== u.id);
    return (
        <section className="band pt-0">
            <div className="wrap">
                <h2 className="reveal font-display text-[28px] text-head">Jenjang Lain di Tiara Aksara</h2>
                <div className="mt-8 grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-5">
                    {others.map((x, i) => <MiniCard key={x.id} x={x} i={i} />)}
                </div>
            </div>
        </section>
    );
}

export function UnitPage({ u }: { u: Unit }) {
    const quotes = site.testimonials.filter((t) => t.units.includes(u.id));
    return (
        <ThemeScope theme={u.theme}>
            <Navbar theme={u.theme} links={links} view={u.id} title={u.name} sub={u.full} onDark={!!u.theme.night} />
            <main>
                <Hero u={u} />
                <Pillars u={u} />
                <Programs u={u} />
                <Day u={u} />
                {quotes.length > 0 && (
                    <section className="band bg-soft">
                        <div className="wrap"><Testimonials items={quotes} /></div>
                    </section>
                )}
                <Berita u={u} />
                <Faq u={u} />
                <EnrollPanel theme={u.theme} unitName={u.name} unit={u.id} image={u.images.hero3} />
                <OtherUnits u={u} />
            </main>
            <Footer theme={u.theme} view={u.id} />
        </ThemeScope>
    );
}

import type { CSSProperties } from 'react';
import { FaqList } from '@/components/FaqList';
import { site, waLink, whatsappOf } from '@/data/site';
import { ownUnits } from '@/data/units';
import { judul } from '@/lib/judul';
import { newsPath } from '@/lib/news';
import { ikonDaftar } from '@/lib/ikon';
import { unitNav } from '@/lib/pages';
import { domainFor, hrefFor } from '@/lib/routing';
import { paragraphs, sectionOf } from '@/lib/sections';
import { ownBrand } from '@/lib/brand';
import { warnaKartu, warnaKartuMerek } from '@/lib/warna';
import { GeoPattern, Star, rgb } from '@/components/ornaments';
import { NewsCarousel } from '@/components/NewsCarousel';
import { Photo } from '@/components/Photo';
import { Words, at, heroTiming, useTilt } from '@/components/motion';
import { RegisterButton } from '@/components/RegisterButton';
import { AnnouncementTicker } from '@/components/Announcements';
import { EnrollPanel, Footer, Navbar, SectionHead, Testimonials, ThemeScope, themeVars } from '@/components/layout';
import { Achievements, Gallery, GraduateProfile, Greeting, Staff, SubjectsAndActivities, VisionMission } from '@/components/UnitExtras';
import type { SectionKey, Unit, UnitExtra } from '@/types/page-data';

/** Teks seksi jenjang dari admin; `null` = disembunyikan. */
const section = (u: Unit, key: SectionKey) => sectionOf(u.sections, key);

const warnaButir = (u: Unit, i: number) => (ownBrand(u.id) ? warnaKartuMerek(u.theme, i) : warnaKartu(i));

function Hero({ u }: { u: Unit }) {
    const t = u.theme;
    const night = !!t.night;
    const H = heroTiming(u.name.split(' ').length, 140);
    // TKIT: teks kecil (tagline) memakai accentText (bukan brand) — 07 §2.3, kontras ≥ 4,5:1.
    // Warna unit untuk teks kecil: hero malam memakai `soft`; di latar terang
    // lewat kelas, bukan inline style, supaya `.dark` bisa menggantinya (07 §2.3).
    const unitText = night ? '' : 'text-[rgb(var(--cta))] dark:text-tint';
    const unitTextStyle = night ? { color: rgb(t.soft) } : undefined;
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
                    <a href={hrefFor('portal')} className={`enter inline-flex min-h-[40px] items-center text-[14px] ${night ? 'text-white/60 hover:text-white' : 'text-ink/70 hover:text-head'}`} style={at(40)}>
                        {domainFor('portal')}<span className="px-1.5 opacity-50">/</span><span className={unitText} style={unitTextStyle}>{u.path}</span>
                    </a>
                    <p className={`enter mt-3 font-arabic text-[clamp(26px,3vw,34px)] ${ornament}`} dir="rtl" lang="ar" style={at(90)}>{u.arabic}</p>
                    <h1 className={`h-display mt-2 text-[clamp(44px,6vw,76px)] ${night ? '' : 'text-head'}`}><Words text={u.name} start={H.title} /></h1>
                    <p className={`enter mt-4 font-display text-[clamp(21px,2.2vw,28px)] ${unitText}`} style={{ ...at(H.body), ...unitTextStyle }}>{u.tagline}</p>
                    <p className={`lead enter mt-6 max-w-[50ch] ${night ? 'text-white/75' : 'text-ink/70'}`} style={at(H.body + 60)}>{u.intro}</p>
                    <div className="enter mt-9 flex flex-wrap gap-3" style={at(H.actions)}>
                        <RegisterButton unit={u.id} src="hero" className={`btn ${night ? 'btn-light' : 'btn-primary'}`}>Daftar ke {u.short}</RegisterButton>
                        <a href={waLink(`Assalamu'alaikum, saya ingin informasi ${u.name}.`, whatsappOf(u).number)}target="_blank" rel="noreferrer" className={night ? 'btn border border-white/30 text-white hover:bg-white/10' : 'btn btn-line'}>Konsultasi lewat WhatsApp</a>
                    </div>
                    <dl className="enter mt-10 flex flex-wrap gap-2.5" style={at(H.extra)}>
                        {u.facts.map((f) => (
                            <div key={f.k} className={`rounded-2xl px-4 py-2.5 ${night ? 'bg-white/10' : 'bg-soft'}`}>
                                <dt className={`text-[12px] ${night ? 'text-white/55' : 'text-ink/70'}`}>{f.k}</dt>
                                <dd className={`text-[15px] font-semibold ${night ? 'text-white' : 'text-head'}`}>{f.v}</dd>
                            </div>
                        ))}
                    </dl>
                </div>

                <div className="enter relative mx-auto h-[460px] w-full max-w-[560px] sm:h-[580px]" style={at(H.title + 100)}>
                    <Photo image={model ?? hero2} sizes={promoted ? '(min-width: 640px) 500px, 88vw' : '(min-width: 640px) 370px, 66vw'} alt={`Siswa ${u.name}`} theme={t} shape="arch" frame eager kenburns={u.id === 'pesantren'} cutout={u.id !== 'pesantren' && !!model} position="center 30%" className={`group absolute top-0 h-[94%] ${promoted ? 'right-[6%] w-[88%] lg:right-0' : 'right-0 w-[66%]'}`} />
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
    const head = section(u, 'alasan');
    if (!head || u.pillars.length === 0) return null;
    const icons = ikonDaftar(u.pillars.map((p) => p.t));

    return (
        <section id="profil" className="band">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                {/* Jumlah kartu dari admin: tiga atau enam disusun tiga kolom agar tidak merapat ke kiri. */}
                <div className={`grid gap-4 sm:gap-5 ${u.pillars.length % 3 === 0 ? 'md:grid-cols-3' : 'sm:grid-cols-2 lg:grid-cols-4'}`}>
                    {u.pillars.map((p, i) => {
                        const Icon = icons[i]!;

                        return (
                            <div key={p.t} data-butir className="theme-scope reveal kartu-butir flex gap-4 p-5 sm:flex-col sm:items-center sm:gap-5 sm:py-8 sm:text-center" style={{ ...themeVars(warnaButir(u, i)), ...at(i * 90) }}>
                                <Icon size={38} strokeWidth={1.5} aria-hidden className="flex-none self-start text-tint sm:self-center" />
                                <div className="flex flex-col sm:items-center">
                                    <h3 className="text-balance font-display text-[20px] leading-snug text-head sm:text-[22px]">{judul(p.t)}</h3>
                                    <span className="garis-butir mt-3" aria-hidden />
                                    <p className="mt-3 text-pretty text-[16px] text-ink/70">{p.d}</p>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

function Programs({ u }: { u: Unit }) {
    const smk = u.id === 'smkit';
    const head = section(u, 'kurikulum');
    if (!head || u.programs.length === 0) return null;
    const icons = ikonDaftar(u.programs.map((p) => p.t));

    return (
        <section id="program" className="band bg-soft">
            <div className="wrap grid gap-14 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:gap-20">
                <div className="reveal lg:sticky lg:top-28 lg:self-start">
                    {head.title && <h2 className="h-section text-head">{judul(head.title)}</h2>}
                    {head.lead && <p className="lead mt-5 max-w-[40ch] text-ink/70">{head.lead}</p>}
                    <Photo image={u.images.hero3} sizes="380px" alt={`Kegiatan ${u.name}`} theme={u.theme} shape="arch" frame className="mt-10 hidden aspect-[4/5] w-full max-w-[380px] lg:block" />
                </div>
                <div className="grid gap-5">
                    {u.programs.map((p, i) => {
                        const Icon = icons[i]!;

                        return (
                            <article key={p.t} data-butir className="theme-scope reveal flex gap-6 rounded-[28px] bg-paper p-7 shadow-[0_20px_50px_-35px_rgba(9,40,52,.5)] transition-[transform,box-shadow] duration-500 hover:-translate-y-1 hover:shadow-[0_30px_60px_-30px_rgba(9,40,52,.55)] sm:p-8" style={{ ...themeVars(warnaButir(u, i)), ...at(i * 80) }}>
                                {smk
                                    ? <span className="w-14 flex-none font-display text-[20px] font-bold text-tint">{p.tags?.[0]}</span>
                                    : <Icon size={34} strokeWidth={1.6} aria-hidden className="flex-none self-start text-tint" />}
                                <div>
                                    <h3 className="font-display text-[24px] leading-snug text-head">{judul(p.t)}</h3>
                                    <p className="mt-2 text-[16px] text-ink/70">{p.d}</p>
                                </div>
                            </article>
                        );
                    })}
                    <Photo image={u.images.hero3} sizes="90vw" alt={`Kegiatan ${u.name}`} theme={u.theme} shape="soft" className="reveal aspect-[16/10] w-full lg:hidden" />
                </div>
            </div>
        </section>
    );
}

function Day({ u }: { u: Unit }) {
    const head = section(u, 'keseharian');
    if (!head || u.day.length === 0) return null;

    // Paragraf pertama pengantar; sisanya catatan kecil.
    const [lead, ...notes] = paragraphs(head.lead);

    return (
        <section id="keseharian" className="band">
            <div className="wrap grid gap-12 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:gap-20">
                <div className="reveal">
                    <h2 className="h-section text-head">{judul(u.dayTitle)}</h2>
                    {lead && <p className="lead mt-5 max-w-[42ch] text-ink/70">{lead}</p>}
                    {notes.map((note) => <p key={note} className="mt-5 text-[13px] text-ink/70">{note}</p>)}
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

/** Di atas jumlah ini, judul di samping daftar menyisakan kolom kosong yang panjang. */
const FAQ_SAMPING_MAKS = 6;

function Faq({ u }: { u: Unit }) {
    const head = section(u, 'faq');
    if (!head || u.faq.length === 0) return null;

    const lead = head.lead.replace('{jam}', site.contact.hours);
    const tanya = (className: string) => (
        <a href={waLink(`Assalamu'alaikum, saya punya pertanyaan tentang ${u.name}.`, whatsappOf(u).number)}target="_blank" rel="noreferrer" className={`btn btn-line ${className}`}>Tanya lewat WhatsApp</a>
    );

    if (u.faq.length > FAQ_SAMPING_MAKS) {
        return (
            <section id="faq" className="band">
                <div className="wrap">
                    <SectionHead title={head.title} lead={lead} />
                    <FaqList
                        faqs={u.faq}
                        tone="deep"
                        split
                        tail={<div className="flex min-h-[72px] items-center justify-center rounded-3xl border border-dashed border-brand/30 bg-soft px-6 py-3 lg:min-h-[96px]">{tanya('')}</div>}
                    />
                </div>
            </section>
        );
    }

    return (
        <section id="faq" className="band">
            <div className="wrap grid gap-10 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-20">
                <div className="reveal">
                    {head.title && <h2 className="h-section text-head">{judul(head.title)}</h2>}
                    {lead && <p className="lead mt-5 text-ink/70">{lead}</p>}
                    {tanya('mt-7')}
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
            <span className="block text-[13px] text-ink/70">{x.age}</span>
        </a>
    );
}

/** Berita terbaru jenjang ini; server hanya mengirim berita unit pada halamannya. */
function Berita({ u }: { u: Unit }) {
    const news = site.news.filter((n) => n.unit === u.id);
    const head = section(u, 'berita');
    if (!head || news.length === 0) return null;

    return (
        <section id="berita" className="band overflow-hidden">
            <div className="wrap">
                <SectionHead title={head.title} lead={head.lead} />
                <NewsCarousel news={news} />
                <p className="reveal mt-10 text-center">
                    <a href={newsPath(null, 1)} className="btn btn-line">Lihat semua berita {u.short}</a>
                </p>
            </div>
        </section>
    );
}

function OtherUnits({ u }: { u: Unit }) {
    const others = ownUnits.filter((x) => x.id !== u.id);
    return (
        <section className="band pt-0">
            <div className="wrap">
                <h2 className="reveal font-display text-[28px] text-head">{u.affiliated ? 'Sekolah Tiara Aksara' : 'Jenjang Lain di Tiara Aksara'}</h2>
                <div className={`mt-8 grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 ${others.length === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-5'}`}>
                    {others.map((x, i) => <MiniCard key={x.id} x={x} i={i} />)}
                </div>
            </div>
        </section>
    );
}

/** `extra` datang dari server (rancangan §5.3); tanpa itu halaman tetap utuh. */
export function UnitPage({ u, extra }: { u: Unit; extra?: UnitExtra }) {
    const quotes = site.testimonials.filter((t) => t.units.includes(u.id));
    return (
        <ThemeScope theme={u.theme} unit={u}>
            <Navbar links={unitNav(u)} view={u.id} title={u.name} sub={u.full} onDark={!!u.theme.night} />
            <main>
                <Hero u={u} />
                <AnnouncementTicker />
                {extra && <Greeting u={u} extra={extra} />}
                {extra && <VisionMission extra={extra} />}
                <Pillars u={u} />
                {extra && <GraduateProfile extra={extra} />}
                <Programs u={u} />
                {extra && <SubjectsAndActivities extra={extra} />}
                <Day u={u} />
                {extra && <Staff u={u} extra={extra} />}
                {extra && <Achievements u={u} extra={extra} />}
                {extra && <Gallery u={u} extra={extra} />}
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

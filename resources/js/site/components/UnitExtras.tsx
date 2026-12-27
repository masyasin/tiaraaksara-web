/**
 * Tambahan halaman jenjang (rancangan §5.3): sambutan kepala sekolah, visi misi,
 * profil lulusan, mata pelajaran, ekstrakurikuler, guru, prestasi, dan galeri.
 * Semua isinya dari admin; bagian yang kosong tidak dirender.
 */
import { AchievementCard, PersonCard, PhotoGrid } from '@/components/cards';
import { at } from '@/components/motion';
import { MoreLink, SectionHead } from '@/components/layout';
import { Star } from '@/components/ornaments';
import { ownBrand } from '@/lib/brand';
import { paragraphs } from '@/lib/sections';
import type { Unit, UnitExtra } from '@/types/page-data';

export function Greeting({ u, extra }: { u: Unit; extra: UnitExtra }) {
    const text = paragraphs(extra.greeting);
    if (!extra.head && text.length === 0) return null;

    // Pimpinan pesantren di profilnya berjabatan pengasuh, bukan kepala.
    const jabatan = u.id === 'pesantren' ? 'Pengasuh' : `Kepala ${u.short}`;

    return (
        <section id="sambutan" className="band bg-soft">
            <div className="wrap">
                <SectionHead title={text.length > 0 ? `Sambutan ${jabatan}` : jabatan} />
                <div className={`grid gap-8 ${extra.head && text.length > 0 ? 'md:grid-cols-[240px_minmax(0,1fr)] md:items-start md:gap-12' : ''}`}>
                    {extra.head && <div className="reveal"><PersonCard person={extra.head} /></div>}
                    {text.length > 0 && (
                        <div className="reveal mx-auto max-w-[65ch]">
                            {text.map((p, i) => <p key={p} className={`lead text-ink/75 ${i > 0 ? 'mt-4' : ''}`}>{p}</p>)}
                        </div>
                    )}
                </div>
            </div>
        </section>
    );
}

function Checklist({ items, className = '' }: { items: string[]; className?: string }) {
    return (
        <ul className={`grid gap-3 ${className}`}>
            {items.map((item) => (
                <li key={item} className="flex gap-3 text-[16px] text-ink/75">
                    <Star size={12} className="mt-1.5 flex-none text-tint" />
                    <span>{item}</span>
                </li>
            ))}
        </ul>
    );
}

export function VisionMission({ extra }: { extra: UnitExtra }) {
    if (!extra.vision && extra.missions.length === 0) return null;

    return (
        <section id="visi" className="band">
            <div className="wrap">
                <SectionHead title="Visi dan Misi" />
                <div className={`grid gap-6 ${extra.vision && extra.missions.length > 0 ? 'lg:grid-cols-2' : 'mx-auto max-w-[760px]'}`}>
                    {extra.vision && (
                        <div className="reveal rounded-[28px] bg-soft p-6 sm:p-9">
                            <h3 className="font-display text-[22px] text-head">Visi</h3>
                            <p className="mt-3 font-display text-[clamp(18px,2.2vw,24px)] leading-relaxed text-head">{extra.vision}</p>
                        </div>
                    )}
                    {extra.missions.length > 0 && (
                        <div className="reveal rounded-[28px] border border-ink/10 p-6 sm:p-9" style={at(80)}>
                            <h3 className="font-display text-[22px] text-head">Misi</h3>
                            <Checklist items={extra.missions} className="mt-4" />
                        </div>
                    )}
                </div>
            </div>
        </section>
    );
}

export function GraduateProfile({ extra }: { extra: UnitExtra }) {
    if (extra.graduateProfile.length === 0) return null;

    return (
        <section id="lulusan" className="band bg-soft">
            <div className="wrap">
                <SectionHead title="Profil Lulusan" />
                <Checklist items={extra.graduateProfile} className="mx-auto max-w-[900px] sm:grid-cols-2 sm:gap-x-10" />
            </div>
        </section>
    );
}

const EXTRACURRICULAR_GROUPS = [['wajib', 'Wajib'], ['pilihan', 'Pilihan']] as const;

export function SubjectsAndActivities({ extra }: { extra: UnitExtra }) {
    const { subjects, extracurriculars } = extra;
    if (subjects.length === 0 && extracurriculars.length === 0) return null;

    const both = subjects.length > 0 && extracurriculars.length > 0;

    return (
        <section id="pelajaran" className="band">
            <div className={`wrap grid gap-12 ${both ? 'lg:grid-cols-2 lg:gap-16' : ''}`}>
                {subjects.length > 0 && (
                    <div className="reveal">
                        <h2 className="h-section text-head">Mata Pelajaran</h2>
                        <ul className="mt-6 flex flex-wrap gap-2.5">
                            {subjects.map((subject) => <li key={subject} className="chip">{subject}</li>)}
                        </ul>
                    </div>
                )}
                {extracurriculars.length > 0 && (
                    <div className="reveal" style={at(80)}>
                        <h2 className="h-section text-head">Ekstrakurikuler</h2>
                        {EXTRACURRICULAR_GROUPS.map(([type, label]) => {
                            const rows = extracurriculars.filter((row) => row.type === type);
                            if (rows.length === 0) return null;

                            return (
                                <div key={type} className="mt-6">
                                    <h3 className="font-display text-[20px] text-head">{label}</h3>
                                    <ul className="mt-3 flex flex-wrap gap-2.5">
                                        {rows.map((row) => <li key={row.name} className="chip">{row.name}</li>)}
                                    </ul>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>
        </section>
    );
}

export function Staff({ u, extra }: { u: Unit; extra: UnitExtra }) {
    if (extra.staff.length === 0) return null;

    return (
        <section id="guru" className="band bg-soft">
            <div className="wrap">
                <SectionHead title={`Guru dan Staf ${u.short}`} />
                {/* Flex, bukan grid: baris yang tidak penuh tetap di tengah. Lebarnya 2, 3, lalu 5 kolom. */}
                <ul className="flex flex-wrap justify-center gap-x-4 gap-y-10 sm:gap-x-6">
                    {extra.staff.map((person) => (
                        <li key={person.name} className="reveal w-[calc(50%-8px)] sm:w-[calc((100%-48px)/3)] lg:w-[calc((100%-96px)/5)]"><PersonCard person={person} /></li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

export function Achievements({ u, extra }: { u: Unit; extra: UnitExtra }) {
    if (extra.achievements.length === 0) return null;

    return (
        <section id="prestasi" className="band">
            <div className="wrap">
                <SectionHead title={`Prestasi ${u.short}`} />
                <ul className="flex flex-wrap justify-center gap-5">
                    {extra.achievements.map((item, i) => (
                        <li key={i} className="reveal w-full sm:w-[calc((100%-20px)/2)] lg:w-[calc((100%-40px)/3)]" style={at((i % 3) * 80)}><AchievementCard item={item} /></li>
                    ))}
                </ul>
                {!ownBrand(u.id) && <MoreLink href="/prestasi">Lihat semua prestasi</MoreLink>}
            </div>
        </section>
    );
}

export function Gallery({ u, extra }: { u: Unit; extra: UnitExtra }) {
    if (extra.gallery.length === 0) return null;

    // `/galeri` hanya ada di situs yayasan, bermerek Tiara Aksara dan memuat album semua jenjang.
    // Jenjang dengan merek sendiri cukup membuka fotonya di halaman ini.
    const own = ownBrand(u.id);

    return (
        <section id="galeri" className="band bg-soft">
            <div className="wrap">
                <SectionHead title={`Galeri ${u.short}`} />
                <PhotoGrid photos={extra.gallery.map((g) => ({ image: g.image, href: own ? undefined : `/galeri/${g.album}`, title: g.title }))} />
                {!own && <MoreLink href="/galeri">Lihat semua foto</MoreLink>}
            </div>
        </section>
    );
}

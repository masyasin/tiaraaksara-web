import { Footer, Navbar, ThemeScope } from '@/components/layout';
import { RegisterButton } from '@/components/RegisterButton';
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@/components/ui/accordion';
import { site, waLink } from '@/data/site';
import { units } from '@/data/units';
import type { Unit } from '@/types/page-data';

const T = site.portalTheme;

const STATUS_LABEL: Record<Unit['spmb']['status'], string> = { open: 'Dibuka', soon: 'Segera dibuka', closed: 'Ditutup' };

/** Ringkasan seluruh jenjang: satu buka sudah berarti "dibuka". */
const headline = (): string => {
    const open = units.filter((u) => u.spmb.status === 'open').length;

    if (open > 0) return `Pendaftaran dibuka untuk ${open} jenjang`;

    return units.some((u) => u.spmb.status === 'soon') ? 'Pendaftaran segera dibuka' : 'Pendaftaran sedang ditutup';
};

/**
 * Halaman Informasi SPMB (`/spmb`, host apex). Hanya menampilkan status dan
 * informasi; pendaftarannya sendiri milik aplikasi SPMB (CLAUDE §7).
 */
export function SpmbPage() {
    return (
        <ThemeScope theme={T}>
            <Navbar theme={T} links={[]} view="portal" current="spmb" />
            <main>
                <section className="wrap pb-12 pt-10 md:pt-16">
                    <h1 className="h-display text-[clamp(38px,5vw,60px)] text-head">Informasi SPMB</h1>
                    <p className="chip mt-6 font-semibold">{headline()}</p>
                    <p className="lead mt-5 max-w-[58ch] text-ink/65">Penerimaan murid baru Tiara Aksara untuk TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren. Panitia siap membantu dari konsultasi sampai kunjungan sekolah.</p>
                    <div className="mt-8 flex flex-wrap gap-3">
                        <a href={waLink("Assalamu'alaikum, saya ingin informasi SPMB Tiara Aksara.")} target="_blank" rel="noreferrer" className="btn btn-primary">Tanya panitia lewat WhatsApp</a>
                        <a href={site.contact.brochure} target="_blank" rel="noreferrer" className="btn btn-line">Brosur dan biaya</a>
                    </div>
                </section>

                <section className="wrap pb-16" aria-labelledby="status-jenjang">
                    <h2 id="status-jenjang" className="font-display text-[28px] text-head">Status per jenjang</h2>
                    <ul aria-labelledby="status-jenjang" className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {units.map((u) => (
                            <li key={u.id} className="flex flex-col items-start rounded-3xl border border-ink/10 p-6">
                                <h3 className="font-display text-[21px] text-head">{u.name}</h3>
                                <p className="mt-1 text-[14px] text-ink/60">{u.age}</p>
                                <p className="chip mt-4">
                                    {STATUS_LABEL[u.spmb.status]}
                                    {u.spmb.periodLabel && ` · ${u.spmb.periodLabel}`}
                                </p>
                                {u.spmb.status === 'open' && (
                                    <div className="mt-5">
                                        <RegisterButton unit={u.id} src="panel" />
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                </section>

                {site.spmbSteps.length > 0 && (
                    <section className="wrap pb-16" aria-labelledby="alur">
                        <h2 id="alur" className="font-display text-[28px] text-head">Alur pendaftaran</h2>
                        <ol aria-labelledby="alur" className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {site.spmbSteps.map((step, k) => (
                                <li key={k} className="flex items-center gap-3 rounded-3xl bg-soft p-5 text-[15px] text-ink">
                                    <span className="grid h-9 w-9 flex-none place-items-center rounded-full bg-paper font-display text-head">{k + 1}</span>
                                    {step}
                                </li>
                            ))}
                        </ol>
                    </section>
                )}

                <section className="wrap pb-24" aria-labelledby="tanya-jawab">
                    <h2 id="tanya-jawab" className="font-display text-[28px] text-head">Pertanyaan yang sering diajukan</h2>
                    <Accordion type="single" collapsible className="mt-6 grid max-w-[820px] gap-3">
                        {site.faqs.map((f, i) => (
                            <AccordionItem key={f.q} value={`q${i}`} className="rounded-3xl border-0 bg-soft px-6">
                                <AccordionTrigger className="min-h-[68px] text-left font-display text-[18px] font-normal text-head hover:no-underline">{f.q}</AccordionTrigger>
                                <AccordionContent className="max-w-[62ch] pb-6 text-[15px] text-ink/70">{f.a}</AccordionContent>
                            </AccordionItem>
                        ))}
                    </Accordion>
                </section>
            </main>
            <Footer theme={T} view="portal" />
        </ThemeScope>
    );
}

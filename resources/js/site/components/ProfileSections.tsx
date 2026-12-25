/** Isi profil berbagian: daftar isi menempel di samping, tiap bagian tampil sesuai bentuknya. */
import { SafeHtml } from './SafeHtml';
import { at } from './motion';
import type { Bagian } from '@/lib/profil';
import { PROSE } from '@/lib/prose';

export function TableOfContents({ items }: { items: { id: string; judul: string }[] }) {
    return (
        <nav aria-label="Di halaman ini" className="mb-10 min-w-0 lg:sticky lg:top-[96px] lg:mb-0 lg:self-start">
            <ul className="snap-x-row !gap-2 lg:!mx-0 lg:!flex-col lg:!gap-0 lg:!overflow-visible lg:!border-l lg:!border-line lg:!p-0">
                {items.map((item) => (
                    <li key={item.id} className="flex-none">
                        <a
                            href={`#${item.id}`}
                            className="flex min-h-[44px] items-center whitespace-nowrap rounded-full bg-soft px-4 text-[14px] font-medium text-head transition-colors hover:text-tint lg:whitespace-normal lg:rounded-none lg:border-l-2 lg:border-transparent lg:bg-transparent lg:py-1.5 lg:leading-snug lg:text-ink/70 lg:hover:border-brand"
                        >
                            {item.judul}
                        </a>
                    </li>
                ))}
            </ul>
        </nav>
    );
}

function Isi({ bagian }: { bagian: Bagian }) {
    switch (bagian.jenis) {
        case 'pernyataan':
            return (
                <div className="panel-profil reveal mt-5 px-6 py-7 sm:px-10 sm:py-9">
                    <SafeHtml html={bagian.isi} className="max-w-[40ch] break-words font-display text-[clamp(19px,2.2vw,25px)] leading-[1.6] text-head" />
                </div>
            );
        case 'daftar':
            return (
                <div className="panel-profil reveal mt-5 px-6 py-7 sm:px-10">
                    {/* Tanpa `PROSE`: `list-disc`-nya akan menumpuk bulatan di atas bintang. */}
                    <SafeHtml html={bagian.isi} className="daftar-bintang break-words text-[17px] leading-[1.7] text-ink/85" />
                </div>
            );
        case 'kartu':
            return (
                <>
                    {bagian.pengantar && <SafeHtml html={bagian.pengantar} className={`mt-5 ${PROSE}`} />}
                    <ul className="mt-6 grid gap-4 sm:grid-cols-2">
                        {bagian.kartu.map((kartu, i) => (
                            <li key={kartu.judul} className="kartu-butir reveal p-6" style={at((i % 2) * 80)}>
                                <span aria-hidden className="garis-butir" />
                                <h3 className="mt-4 font-display text-[18px] leading-snug text-head">{kartu.judul}</h3>
                                <SafeHtml html={kartu.isi} className="mt-2 break-words text-[15px] leading-relaxed text-ink/75 [&>*+*]:mt-3" />
                            </li>
                        ))}
                    </ul>
                </>
            );
        case 'teks':
            return <SafeHtml html={bagian.isi} className={`mt-5 ${PROSE}`} />;
    }
}

export function ProfileSections({ bagian }: { bagian: Bagian[] }) {
    return bagian.map((b) => (
        <section key={b.id} id={b.id} aria-labelledby={`judul-${b.id}`} className="mt-14 first:mt-0">
            <h2 id={`judul-${b.id}`} className="font-display text-[clamp(23px,3vw,30px)] leading-snug text-head">{b.judul}</h2>
            <Isi bagian={b} />
        </section>
    ));
}

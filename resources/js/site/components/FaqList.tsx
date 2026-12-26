import type { ReactNode } from 'react';
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@/components/ui/accordion';
import type { UnitFaq } from '@/types/page-data';

/** Sama dengan warna footer halamannya: `night` di portal dan SPMB, `deep` di situs jenjang. */
const TONE = { night: 'bg-night', deep: 'bg-deep' } as const;

type Props = {
    faqs: UnitFaq[];
    tone: keyof typeof TONE;
    /** Dua kolom di layar lebar; dipakai bila daftarnya panjang. */
    split?: boolean;
    defaultOpen?: boolean;
    className?: string;
    /** Penutup daftar, mis. ajakan bertanya: mengisi sela kolom kedua bila jumlahnya ganjil. */
    tail?: ReactNode;
};

export function FaqList({ faqs, tone, split = false, defaultOpen = false, className = '', tail }: Props) {
    const half = split ? Math.ceil(faqs.length / 2) : faqs.length;
    // Kolom berdiri sendiri (bukan satu grid) agar membuka jawaban tidak meregangkan kartu tetangganya.
    const columns = [faqs.slice(0, half), faqs.slice(half)].filter((column) => column.length > 0);
    const isiSela = columns.length > 1 && faqs.length % 2 === 1;

    return (
        <Accordion
            type="single"
            collapsible
            defaultValue={defaultOpen ? 'q0' : undefined}
            className={`reveal grid items-start gap-3 ${columns.length > 1 ? 'lg:grid-cols-2' : ''} ${className}`}
        >
            {columns.map((column, c) => (
                <div key={c} data-faq-column className="grid gap-3">
                    {column.map((f, i) => (
                        <AccordionItem key={f.q} value={`q${c * half + i}`} className={`on-deep rounded-3xl px-6 text-white ${TONE[tone]}`}>
                            {/* `min-h` memuat pertanyaan dua baris, jadi kartu kedua kolom sama tinggi. */}
                            <AccordionTrigger className={`min-h-[72px] gap-4 font-display text-[18px] font-medium hover:no-underline sm:text-[20px] [&>svg]:h-5 [&>svg]:w-5 [&>svg]:text-glow ${split ? 'lg:min-h-[96px]' : ''}`}>
                                {f.q}
                            </AccordionTrigger>
                            <AccordionContent className="max-w-[62ch] pb-6 text-[17px] leading-relaxed text-white/85">{f.a}</AccordionContent>
                        </AccordionItem>
                    ))}
                    {isiSela && c === 1 && tail}
                </div>
            ))}
            {!isiSela && tail && <div className={columns.length > 1 ? 'lg:col-span-2' : ''}>{tail}</div>}
        </Accordion>
    );
}

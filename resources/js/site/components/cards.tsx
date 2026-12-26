/**
 * Kartu yang dipakai beranda, halaman konten, dan halaman jenjang: orang,
 * prestasi, agenda, dan petak foto.
 */
import { useState, type MouseEvent } from 'react';
import { Lightbox, type GridPhoto } from './Lightbox';
import { Star } from './ornaments';
import { judul } from '@/lib/judul';
import { unitById } from '@/data/units';
import type { Achievement, EventItem, Person, ResponsiveImage, UnitId } from '@/types/page-data';

/**
 * `img` dari media library: `srcset`, ukuran asli, dan LQIP sebagai latar.
 * `flat` untuk gambar tembus pandang (logo): LQIP akan tampak di baliknya.
 */
export function MediaImage({ image, sizes, className = '', alt, flat = false }: { image: ResponsiveImage; sizes: string; className?: string; alt?: string; flat?: boolean }) {
    return (
        <img
            src={image.src} srcSet={image.srcset || undefined} sizes={sizes} width={image.width} height={image.height}
            alt={alt ?? image.alt} loading="lazy" decoding="async" className={className}
            style={image.lqip && !flat ? { backgroundImage: `url("${image.lqip}")`, backgroundSize: 'cover' } : undefined}
        />
    );
}

/* Gradasi warna unit: bentuk lengkungnya tetap terbaca di belakang foto potongan, juga di seksi `bg-soft`. */
const PORTRAIT = 'mx-auto aspect-[3/4] w-full max-w-[220px] rounded-t-[999px] rounded-b-[22px] bg-paper bg-gradient-to-b from-brand/25 to-brand/5';

/** Orang dalam bingkai lengkung; tanpa foto, bintang khatam. `flat`: banyak foto guru tembus pandang. */
export function PersonCard({ person }: { person: Person }) {
    return (
        <figure className="text-center">
            {person.image
                ? <MediaImage image={person.image} alt={person.name} sizes="220px" flat className={`${PORTRAIT} object-cover object-top`} />
                : <span aria-hidden className={`${PORTRAIT} grid place-items-center text-tint`}><Star size={30} /></span>}
            <figcaption className="mt-4">
                <span className="block font-display text-[17px] leading-snug text-head">{person.name}</span>
                <span className="mt-1 block text-[13px] text-ink/70">{person.position}</span>
            </figcaption>
        </figure>
    );
}

export const unitLabel = (unit: UnitId | null): string => (unit ? unitById[unit]?.short ?? unit : 'Yayasan');

export function AchievementCard({ item, level: Heading = 'h3' }: { item: Achievement; level?: 'h2' | 'h3' }) {
    return (
        <article className="flex h-full flex-col overflow-hidden rounded-[28px] border border-ink/10 bg-paper">
            {item.image && <MediaImage image={item.image} sizes="(min-width: 1024px) 400px, (min-width: 640px) 45vw, 90vw" className="aspect-[4/3] w-full object-cover" />}
            <div className="flex-1 p-6">
                <p className="text-[13px] font-semibold text-tint">{[unitLabel(item.unit), item.level, item.year].filter(Boolean).join(' · ')}</p>
                <Heading className="mt-2 font-display text-[20px] font-bold leading-snug text-head">{judul(item.title)}</Heading>
                {item.description && <p className="mt-2 text-[15px] text-ink/70">{item.description}</p>}
            </div>
        </article>
    );
}

export function EventRow({ item, level: Heading = 'h3' }: { item: EventItem; level?: 'h3' | 'h4' }) {
    return (
        <article className="flex h-full flex-col rounded-3xl bg-soft p-6">
            <p className="font-display text-[15px] font-semibold text-tint">{item.dateLabel}</p>
            <Heading className="mt-2 font-display text-[20px] font-bold leading-snug text-head">{judul(item.title)}</Heading>
            <p className="mt-1 text-[14px] text-ink/70">{[unitLabel(item.unit), item.location].filter(Boolean).join(' · ')}</p>
            {item.description && <p className="mt-2 text-[15px] text-ink/70">{item.description}</p>}
        </article>
    );
}

/**
 * Petak foto persegi. Klik membuka penampil di atas halaman; tautannya tetap
 * menuju album (`href`) atau berkas foto, untuk Ctrl+klik dan mesin pencari.
 */
export function PhotoGrid({ photos, sizes = '(min-width: 1024px) 300px, (min-width: 640px) 30vw, 45vw' }: {
    photos: GridPhoto[];
    sizes?: string;
}) {
    const [terbuka, setTerbuka] = useState<number | null>(null);
    const buka = (e: MouseEvent<HTMLAnchorElement>, i: number) => {
        if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        // Safari tidak memfokuskan tautan yang diklik; tanpa ini `<dialog>` tak tahu harus kembali ke mana.
        e.currentTarget.focus({ preventScroll: true });
        setTerbuka(i);
    };

    // Lima foto di kisi empat kolom menyisakan satu sendirian; susunan ini memenuhi setiap baris:
    // dua foto lebar lalu tiga (ponsel: satu lebar lalu 2 × 2).
    const lima = photos.length === 5;
    const petak = (i: number) => {
        if (!lima) return { li: '', img: 'aspect-square', sizes };
        if (i > 1) return { li: 'sm:col-span-2', img: 'aspect-square sm:aspect-[4/3]', sizes };

        return {
            li: i === 0 ? 'col-span-2 sm:col-span-3' : 'sm:col-span-3',
            img: i === 0 ? 'aspect-video' : 'aspect-square sm:aspect-video',
            sizes: '(min-width: 640px) 600px, 90vw',
        };
    };

    return (
        <>
            <ul className={`grid grid-cols-2 gap-3 sm:gap-4 ${lima ? 'sm:grid-cols-6' : 'sm:grid-cols-3 lg:grid-cols-4'}`}>
                {photos.map((photo, i) => (
                    <li key={`${photo.image.src}-${i}`} className={`reveal overflow-hidden rounded-[22px] bg-soft ${petak(i).li}`}>
                        <a href={photo.href ?? photo.image.src} title={photo.title} aria-haspopup="dialog" onClick={(e) => buka(e, i)} className="group block overflow-hidden rounded-[22px]">
                            <MediaImage image={photo.image} sizes={petak(i).sizes} className={`${petak(i).img} w-full object-cover motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-105`} />
                        </a>
                    </li>
                ))}
            </ul>
            {terbuka !== null && <Lightbox photos={photos} index={terbuka} onIndex={setTerbuka} onClose={() => setTerbuka(null)} />}
        </>
    );
}

/**
 * Aksi melayang di pojok kanan bawah: kembali ke atas dan chat WhatsApp.
 * Ditumpuk dalam satu kolom agar keduanya tidak pernah saling menindih, dan di
 * z-30 agar tertutup header/menu ponsel (z-40) serta popup pencarian.
 */
import { ArrowUp, MessageCircleHeart } from 'lucide-react';
import { useEffect, useState } from 'react';
import { site, waLink } from '@/data/site';

/** Sesudah ini tombol chat di ponsel menyusut jadi bulatan, supaya tidak menutupi isi. */
const RINGKAS = 80;
/** Sesudah ini tombol "kembali ke atas" berguna. */
const JAUH = 500;

function useScrollY(): number {
    const [y, setY] = useState(0);

    useEffect(() => {
        const baca = () => setY(window.scrollY);
        baca();
        window.addEventListener('scroll', baca, { passive: true });

        return () => window.removeEventListener('scroll', baca);
    }, []);

    return y;
}

function keAtas() {
    const kurangiGerak = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, behavior: kurangiGerak ? 'auto' : 'smooth' });
    // Tombolnya hilang di puncak; fokus keyboard dipindah agar tidak jatuh ke <body>.
    document.querySelector<HTMLElement>('header a')?.focus({ preventScroll: true });
}

export function FloatingActions({ about = 'Tiara Aksara' }: { about?: string }) {
    const y = useScrollY();
    const { whatsapp, hours } = site.contact;
    const ringkas = y > RINGKAS;

    return (
        <div
            data-testid="aksi-melayang"
            className="pointer-events-none fixed right-4 z-30 flex flex-col items-end gap-3 print:hidden"
            style={{ bottom: 'calc(16px + env(safe-area-inset-bottom))' }}
        >
            {y > JAUH && (
                <button
                    type="button"
                    onClick={keAtas}
                    aria-label="Kembali ke atas"
                    className="pointer-events-auto mr-1 grid h-12 w-12 place-items-center rounded-full border border-line bg-paper text-head shadow-lg motion-safe:animate-[enter_.3s_ease-out]"
                >
                    <ArrowUp size={20} aria-hidden />
                </button>
            )}
            {whatsapp && (
                <a
                    href={waLink(`Assalamu'alaikum, saya ingin bertanya tentang ${about}.`)}
                    target="_blank"
                    rel="noopener noreferrer"
                    className={`btn-primary pointer-events-auto flex min-h-[56px] max-w-[calc(100vw-2rem)] items-center rounded-full p-2 motion-safe:animate-[enter_.4s_ease-out] sm:gap-3 sm:pr-6 ${ringkas ? '' : 'gap-3 pr-6'}`}
                >
                    <span className="grid h-10 w-10 flex-none place-items-center rounded-full bg-white/20">
                        <MessageCircleHeart size={24} strokeWidth={1.8} aria-hidden />
                    </span>
                    <span className={ringkas ? 'max-sm:sr-only' : ''}>
                        <span className="block text-[15px] font-semibold leading-tight">Yuk, mulai percakapan</span>
                        {hours && <span className="mt-0.5 block text-[12px] leading-tight">Aktif {hours}</span>}
                    </span>
                    <span className="sr-only"> lewat WhatsApp (membuka tab baru)</span>
                </a>
            )}
        </div>
    );
}

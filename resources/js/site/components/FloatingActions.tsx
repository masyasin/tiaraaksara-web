/**
 * Aksi melayang di pojok kanan bawah: kembali ke atas dan chat WhatsApp.
 * Ditumpuk dalam satu kolom agar keduanya tidak pernah saling menindih, dan di
 * z-30 agar tertutup header/menu ponsel (z-40) serta popup pencarian.
 */
import { ArrowUp, MessageCircleHeart, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { site, waLink } from '@/data/site';

/** Sesudah ini tombol "kembali ke atas" berguna. */
const JAUH = 500;
/** Tanda "sudah disapa". `localStorage`, bukan cookie (SEC-021). */
const SAPA_KEY = 'tiara_sapa';
const SAPA_TUNDA = 2500;
const SAPA_LAMA = 8000;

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

function sudahDisapa(): boolean {
    try {
        return localStorage.getItem(SAPA_KEY) === '1';
    } catch {
        return false;
    }
}

function tandaiDisapa(): void {
    try {
        localStorage.setItem(SAPA_KEY, '1');
    } catch {
        // Storage diblokir: sapaannya muncul lagi di halaman berikutnya.
    }
}

/**
 * Sapaan sekali: muncul sesaat setelah pengunjung melewati layar pertama, lalu
 * hilang sendiri. Di layar pertama ia menutupi tombol slide.
 */
function useSapaan(aktif: boolean) {
    const [tampil, setTampil] = useState(false);
    const [tahan, setTahan] = useState(false);

    useEffect(() => {
        if (!aktif || sudahDisapa()) return;

        let id = 0;
        const coba = () => {
            // Popup pengumuman (dialog modal) menutupi halaman; tunggu sampai ditutup.
            if (document.querySelector('dialog[open]')) {
                id = window.setTimeout(coba, SAPA_TUNDA);
                return;
            }
            tandaiDisapa();
            setTampil(true);
        };
        id = window.setTimeout(coba, SAPA_TUNDA);

        return () => window.clearTimeout(id);
    }, [aktif]);

    useEffect(() => {
        if (!tampil || tahan) return;
        const id = window.setTimeout(() => setTampil(false), SAPA_LAMA);

        return () => window.clearTimeout(id);
    }, [tampil, tahan]);

    return { tampil, setTahan, tutup: () => setTampil(false) };
}

function keAtas() {
    const kurangiGerak = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, behavior: kurangiGerak ? 'auto' : 'smooth' });
    // Tombolnya hilang di puncak; fokus keyboard dipindah agar tidak jatuh ke <body>.
    document.querySelector<HTMLElement>('header a')?.focus({ preventScroll: true });
}

export function FloatingActions({ about = 'Tiara Aksara', whatsapp = site.contact.whatsapp }: { about?: string; whatsapp?: string }) {
    const y = useScrollY();
    const lewatLayarPertama = y > JAUH;
    const sapaan = useSapaan(!!whatsapp && lewatLayarPertama);
    const href = waLink(`Assalamu'alaikum, saya ingin bertanya tentang ${about}.`, whatsapp);

    return (
        <div
            data-testid="aksi-melayang"
            className="pointer-events-none fixed right-4 z-30 flex flex-col items-end gap-3 print:hidden"
            style={{ bottom: 'calc(16px + env(safe-area-inset-bottom))' }}
        >
            {lewatLayarPertama && (
                <button
                    type="button"
                    onClick={keAtas}
                    aria-label="Kembali ke atas"
                    className="pointer-events-auto mr-1 grid h-12 w-12 place-items-center rounded-full border border-line bg-paper text-head shadow-lg motion-safe:animate-[enter_.3s_ease-out]"
                >
                    <ArrowUp size={20} aria-hidden />
                </button>
            )}
            {whatsapp && sapaan.tampil && lewatLayarPertama && (
                <div
                    className="chat-sapa pointer-events-auto motion-safe:animate-[enter_.4s_ease-out]"
                    onPointerEnter={() => sapaan.setTahan(true)}
                    onPointerLeave={() => sapaan.setTahan(false)}
                    onFocus={() => sapaan.setTahan(true)}
                    onBlur={() => sapaan.setTahan(false)}
                >
                    <a href={href} target="_blank" rel="noopener noreferrer" className="block py-3 pl-4 pr-11">
                        <span className="block text-[14px] font-bold leading-tight text-head">Assalamu&apos;alaikum</span>
                        <span className="mt-1 block text-[13px] leading-snug text-ink/75">Ada yang bisa kami bantu?</span>
                        <span className="sr-only"> (membuka WhatsApp di tab baru)</span>
                    </a>
                    <button type="button" aria-label="Tutup sapaan" onClick={sapaan.tutup} className="absolute right-0 top-0 grid h-11 w-11 place-items-center rounded-full text-muted hover:text-head">
                        <X size={15} aria-hidden />
                    </button>
                </div>
            )}
            {whatsapp && (
                <a href={href} target="_blank" rel="noopener noreferrer" className="chat-fab pointer-events-auto motion-safe:animate-[enter_.4s_ease-out]">
                    <span aria-hidden className="chat-halo absolute inset-0 rounded-full" />
                    <span className="chat-badge absolute inset-0 grid place-items-center rounded-full text-white">
                        <MessageCircleHeart size={28} strokeWidth={1.8} aria-hidden />
                    </span>
                    <span className="sr-only">Chat kami lewat WhatsApp (membuka tab baru)</span>
                </a>
            )}
        </div>
    );
}

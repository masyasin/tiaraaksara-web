/**
 * Pengumuman dari menu admin "Pengumuman": popup (sekali sehari) dan teks
 * berjalan di bawah slider.
 */
import { Megaphone, Pause, Play, X } from 'lucide-react';
import { useEffect, useRef, useState, type CSSProperties } from 'react';
import { site } from '@/data/site';
import { rootDomain } from '@/lib/routing';
import { isRunning, todayWib } from '@/lib/schedule';
import type { Popup, TickerItem } from '@/types/page-data';

const SEEN_KEY = 'tiara_popup';

/** localStorage terpisah per subdomain; cookie `Domain` membagi tanda ke semua situs unit. */
function alreadySeen(mark: string): boolean {
    try {
        if (localStorage.getItem(SEEN_KEY) === mark) return true;
    } catch {
        // Storage diblokir — cukup cookie.
    }

    return document.cookie.split('; ').includes(`${SEEN_KEY}=${mark}`);
}

function markSeen(mark: string): void {
    try {
        localStorage.setItem(SEEN_KEY, mark);
    } catch {
        // Storage diblokir — cukup cookie.
    }
    const duaHari = 60 * 60 * 24 * 2;
    document.cookie = `${SEEN_KEY}=${mark}; Max-Age=${duaHari}; Path=/; Domain=.${rootDomain()}; SameSite=Lax`;
}

/** Sekali sehari; isi yang diubah punya tanda baru. */
const seenMark = (popup: Popup): string => `${popup.version}.${todayWib()}`;

export function AnnouncementPopup() {
    // Diputuskan sekali saat halaman dibuka (tanpa SSR: storage sudah bisa dibaca).
    // Daftar dari server sudah terurut: yang pertama berlaku hari ini yang dipakai.
    const [shown, setShown] = useState<Popup | null>(() => {
        const popup = site.popups.find((p) => isRunning(p));

        return popup && !alreadySeen(seenMark(popup)) ? popup : null;
    });

    useEffect(() => {
        if (shown) markSeen(seenMark(shown));
    }, [shown]);

    return shown && <PopupDialog popup={shown} onClose={() => setShown(null)} />;
}

function PopupDialog({ popup, onClose }: { popup: Popup; onClose: () => void }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const tutup = () => dialog.current?.close();

    useEffect(() => {
        if (!dialog.current?.open) dialog.current?.showModal();
    }, []);

    return (
        // Klik pada `<dialog>` sendiri berarti klik di latar; isinya menutupi seluruh kotak.
        <dialog ref={dialog} aria-labelledby="popup-judul" className="popup" onClose={onClose} onClick={(e) => e.target === e.currentTarget && tutup()}>
            <div className="popup-isi">
                <button type="button" onClick={tutup} aria-label="Tutup" className="popup-tutup">
                    <X size={20} aria-hidden />
                </button>
                {popup.image && (
                    <img
                        src={popup.image.src}
                        srcSet={popup.image.srcset || undefined}
                        sizes="(min-width: 560px) 512px, 92vw"
                        width={popup.image.width}
                        height={popup.image.height}
                        alt={popup.image.alt}
                        className="popup-gambar"
                    />
                )}
                {/* Tanpa gambar, judul diberi ruang di bawah tombol tutup. */}
                <div className={`px-6 pb-6 text-center ${popup.image ? 'pt-5' : 'pt-16'}`}>
                    <h2 id="popup-judul" className="font-display text-[22px] font-bold leading-tight text-head md:text-[26px]">{popup.title}</h2>
                    {popup.text && <p className="mt-2 whitespace-pre-line text-ink/75">{popup.text}</p>}
                    {popup.link && (
                        <a href={popup.link.href} className="btn btn-primary mt-5">{popup.link.label}</a>
                    )}
                </div>
            </div>
        </dialog>
    );
}

export function AnnouncementTicker() {
    const [paused, setPaused] = useState(false);
    const items = site.ticker.filter((item) => isRunning(item));

    if (items.length === 0) return null;

    // Lama satu putaran mengikuti panjang teks agar kecepatan bacanya tetap.
    const durasi = Math.max(18, items.reduce((total, item) => total + item.text.length, 0) * 0.22);

    return (
        <section aria-label="Pengumuman" className="ticker">
            <div className="wrap flex items-center gap-3">
                <p className="ticker-label">
                    <Megaphone size={16} aria-hidden />
                    <span className="max-sm:sr-only">Pengumuman</span>
                </p>
                {/* Gulir sisa fokus keyboard dikembalikan agar putaran mulai dari awal. */}
                <div className="ticker-clip" onBlur={(e) => { if (!e.currentTarget.contains(e.relatedTarget)) e.currentTarget.scrollLeft = 0; }}>
                    <div className="ticker-track" data-paused={paused} style={{ '--dur': `${durasi}s` } as CSSProperties}>
                        <TickerRow items={items} />
                        {/* Salinan penyambung putaran: tidak dibaca dan tidak bisa difokus. */}
                        <TickerRow items={items} copy />
                    </div>
                </div>
                <button type="button" onClick={() => setPaused(!paused)} aria-label={paused ? 'Jalankan teks berjalan' : 'Jeda teks berjalan'} className="ticker-jeda">
                    {paused ? <Play size={16} aria-hidden /> : <Pause size={16} aria-hidden />}
                </button>
            </div>
        </section>
    );
}

function TickerRow({ items, copy = false }: { items: TickerItem[]; copy?: boolean }) {
    return (
        <ul className="ticker-row" aria-hidden={copy || undefined} inert={copy}>
            {items.map((item, i) => (
                <li key={i}>
                    {item.href ? <a href={item.href} className="underline-offset-4 hover:underline focus-visible:underline">{item.text}</a> : item.text}
                </li>
            ))}
        </ul>
    );
}

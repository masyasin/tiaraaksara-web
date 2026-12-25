/**
 * Penampil foto di atas halaman. Memakai `<dialog>` bawaan (seperti popup
 * pencarian): fokus terkurung, Esc menutup, dan selalu di lapisan teratas.
 */
import { ChevronLeft, ChevronRight, X } from 'lucide-react';
import { useEffect, useRef, type KeyboardEvent, type TouchEvent } from 'react';
import type { ResponsiveImage } from '@/types/page-data';

/** `href` menuju album asal foto, bila ada. */
export type GridPhoto = { image: ResponsiveImage; href?: string; title?: string };

/** Geseran jari lebih pendek dari ini dianggap ketukan. */
const AMBANG_GESER = 48;

const TOMBOL = 'grid h-12 w-12 flex-none place-items-center rounded-full bg-white/15 text-white';

export function Lightbox({ photos, index, onIndex, onClose }: {
    photos: GridPhoto[];
    index: number;
    onIndex: (index: number) => void;
    onClose: () => void;
}) {
    const dialog = useRef<HTMLDialogElement>(null);
    const awalSentuh = useRef<number | null>(null);
    const photo = photos[index]!;
    const banyak = photos.length > 1;
    // Penutupan selalu lewat `close()` agar fokus kembali ke foto pemicunya.
    const tutup = () => dialog.current?.close();
    const geser = (langkah: number) => onIndex((index + langkah + photos.length) % photos.length);

    useEffect(() => {
        if (!dialog.current?.open) dialog.current?.showModal();
    }, []);

    const onKeyDown = (e: KeyboardEvent) => {
        if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
        e.preventDefault();
        geser(e.key === 'ArrowRight' ? 1 : -1);
    };

    const onTouchEnd = (e: TouchEvent) => {
        const jarak = (e.changedTouches[0]?.clientX ?? 0) - (awalSentuh.current ?? 0);
        if (banyak && awalSentuh.current !== null && Math.abs(jarak) >= AMBANG_GESER) geser(jarak < 0 ? 1 : -1);
        awalSentuh.current = null;
    };

    return (
        <dialog
            ref={dialog}
            aria-label="Penampil foto"
            className="lightbox"
            onClose={onClose}
            onKeyDown={onKeyDown}
            onTouchStart={(e) => { awalSentuh.current = e.touches[0]?.clientX ?? null; }}
            onTouchEnd={onTouchEnd}
        >
            <div className="flex items-center justify-between gap-3 px-4 py-3">
                <p aria-live="polite" className="text-[14px] text-white/80">{index + 1} / {photos.length}</p>
                <button type="button" onClick={tutup} aria-label="Tutup" className={TOMBOL}>
                    <X size={20} aria-hidden />
                </button>
            </div>

            {/* Ruang kosong di sekitar foto menutup penampil. */}
            <div className="flex min-h-0 items-center justify-center px-3" onClick={(e) => e.target === e.currentTarget && tutup()}>
                <img
                    key={photo.image.src}
                    src={photo.image.src}
                    srcSet={photo.image.srcset || undefined}
                    sizes="100vw"
                    alt={photo.image.alt}
                    decoding="async"
                    className="max-h-full max-w-full rounded-2xl object-contain"
                />
            </div>

            <div className="flex items-center gap-3 px-4 py-3">
                {banyak && (
                    <button type="button" onClick={() => geser(-1)} aria-label="Foto sebelumnya" className={TOMBOL}>
                        <ChevronLeft size={22} aria-hidden />
                    </button>
                )}
                <div className="min-w-0 flex-1 text-center">
                    <p className="line-clamp-2 text-[14px] text-white/90">{photo.image.alt}</p>
                    {photo.href && (
                        <a href={photo.href} className="mt-1 inline-block min-h-[32px] text-[14px] font-semibold text-white underline underline-offset-4">
                            Lihat album {photo.title}
                        </a>
                    )}
                </div>
                {banyak && (
                    <button type="button" onClick={() => geser(1)} aria-label="Foto berikutnya" className={TOMBOL}>
                        <ChevronRight size={22} aria-hidden />
                    </button>
                )}
            </div>
        </dialog>
    );
}

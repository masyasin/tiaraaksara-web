import { ArrowRight, Search, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState, type KeyboardEvent } from 'react';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { SEARCH_GROUPS, buildIndex, search } from '@/lib/search';

/** Popup pencarian di atas `<dialog>` bawaan: fokus terkurung dan latar tak bisa diklik tanpa pustaka tambahan. */
function SearchPanel({ onClose }: { onClose: () => void }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const input = useRef<HTMLInputElement>(null);
    const results = useRef<HTMLDivElement>(null);
    const [query, setQuery] = useState('');
    const index = useMemo(() => buildIndex({ site, units }), []);
    const found = search(index, query);
    // Penutupan selalu lewat `close()` agar fokus kembali ke pemicunya.
    const close = () => dialog.current?.close();

    useEffect(() => {
        if (!dialog.current?.open) dialog.current?.showModal();
        input.current?.focus();
    }, []);

    const onKeyDown = (e: KeyboardEvent) => {
        // Kotak `type="search"` memakai Esc untuk mengosongkan diri; di sini Esc berarti tutup.
        if (e.key === 'Escape') {
            e.preventDefault();
            close();
            return;
        }
        const links = [...(results.current?.querySelectorAll('a') ?? [])];
        if (e.key === 'Enter' && e.target === input.current) {
            e.preventDefault();
            links[0]?.click();
        }
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
        e.preventDefault();
        const at = links.indexOf(document.activeElement as HTMLAnchorElement);
        if (e.key === 'ArrowDown') links[Math.min(at + 1, links.length - 1)]?.focus();
        else if (at > 0) links[at - 1]?.focus();
        else input.current?.focus();
    };

    return (
        <dialog ref={dialog} aria-label="Cari di situs" className="cari" onClose={onClose} onKeyDown={onKeyDown} onClick={(e) => e.target === e.currentTarget && close()}>
            <div className="flex items-center gap-3 border-b border-line px-5 py-3">
                <Search size={20} className="flex-none text-tint" aria-hidden />
                <input
                    ref={input}
                    type="search"
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    aria-label="Cari di situs"
                    placeholder="Cari jenjang, program, fasilitas…"
                    autoComplete="off"
                    className="min-h-[48px] w-full bg-transparent text-[17px] text-ink outline-none placeholder:text-ink/45 [&::-webkit-search-cancel-button]:hidden"
                />
                <button type="button" onClick={close} aria-label="Tutup pencarian" className="grid h-11 w-11 flex-none place-items-center rounded-full bg-soft text-head">
                    <X size={18} aria-hidden />
                </button>
            </div>

            <div ref={results} className="cari-hasil px-3 pb-3">
                <p role="status" className={found.length === 0 ? 'px-2 py-8 text-center text-ink/60' : 'sr-only'}>
                    {found.length === 0 ? `Tidak ada hasil untuk "${query.trim()}"` : `${found.length} hasil`}
                </p>
                {SEARCH_GROUPS.map((group) => {
                    const items = found.filter((item) => item.group === group);
                    if (items.length === 0) return null;

                    return (
                        <div key={group} className="pt-3">
                            <p className="px-3 pb-1 text-[13px] font-semibold text-tint">{group}</p>
                            <ul>
                                {items.map((item) => (
                                    <li key={item.id}>
                                        <a href={item.href} onClick={close} className="group flex min-h-[48px] items-center gap-3 rounded-2xl px-3 py-2 hover:bg-soft focus-visible:bg-soft">
                                            <span className="flex-1 text-[15px] font-medium text-head">{item.title}</span>
                                            {item.hint && <span className="flex-none text-[13px] text-ink/55">{item.hint}</span>}
                                            <ArrowRight size={16} className="flex-none text-tint opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100" aria-hidden />
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    );
                })}
            </div>
        </dialog>
    );
}

/** Ikon cari di header; juga dibuka dengan Ctrl+K atau ⌘K. */
export function SiteSearch({ light = false, className = '', onOpen }: { light?: boolean; className?: string; onOpen?: () => void }) {
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const onKey = (e: globalThis.KeyboardEvent) => {
            if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 'k') return;
            e.preventDefault();
            onOpen?.();
            setOpen(true);
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [onOpen]);

    return (
        <>
            <button
                type="button"
                onClick={() => {
                    onOpen?.();
                    setOpen(true);
                }}
                aria-label="Cari"
                aria-keyshortcuts="Control+K Meta+K"
                title="Cari (Ctrl+K)"
                className={`h-11 w-11 flex-none place-items-center rounded-full transition-colors ${light ? 'bg-white/10 text-white' : 'bg-soft text-head'} ${className || 'grid'}`}
            >
                <Search size={18} aria-hidden />
            </button>
            {open && <SearchPanel onClose={() => setOpen(false)} />}
        </>
    );
}

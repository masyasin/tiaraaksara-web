/**
 * Tombol unduh aplikasi Tiara Aksara Mobile di footer. Alamatnya diisi admin di
 * Pengaturan Situs; yang kosong tidak tampil. Ikon digambar sendiri (tanpa
 * paket ikon merek, 03 §4) dengan warna asli layanannya.
 */

import type { ReactNode } from 'react';
import { site } from '@/data/site';

const android = (
    <svg width={24} height={24} viewBox="0 0 24 24" aria-hidden>
        <path fill="#3DDC84" d="M2.5 18a9.5 9.5 0 0 1 19 0z" />
        <path stroke="#3DDC84" strokeWidth={1.4} strokeLinecap="round" d="m7.6 9.9-2-3.2M16.4 9.9l2-3.2" />
        <g style={{ fill: 'rgb(var(--night))' }}>
            <circle cx={8.1} cy={14.2} r={1.05} />
            <circle cx={15.9} cy={14.2} r={1.05} />
        </g>
    </svg>
);

const apple = (
    <svg width={22} height={22} viewBox="0 0 24 24" fill="#fff" aria-hidden>
        <path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701" />
    </svg>
);

function StoreLink({ href, icon, store }: { href: string; icon: ReactNode; store: string }) {
    return (
        <a
            href={href}
            target="_blank"
            rel="noopener noreferrer"
            className="flex min-h-[52px] items-center gap-3 rounded-2xl border border-white/15 py-2 pl-4 pr-5 transition-[border-color,translate] duration-300 hover:-translate-y-0.5 hover:border-glow/70"
        >
            {icon}
            <span className="leading-tight">
                <span className="block text-[11px] text-white/65">Unduh di</span>
                <span className="block text-[15px] font-semibold text-white">{store}</span>
            </span>
            <span className="sr-only"> (membuka tab baru)</span>
        </a>
    );
}

export function AppLinks() {
    const { appUrl, appIosUrl } = site.contact;

    if (!appUrl && !appIosUrl) return null;

    return (
        <div className="mt-4 flex flex-wrap gap-2.5">
            {appUrl && <StoreLink href={appUrl} icon={android} store="Google Play" />}
            {appIosUrl && <StoreLink href={appIosUrl} icon={apple} store="App Store" />}
        </div>
    );
}

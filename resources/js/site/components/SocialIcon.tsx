/**
 * Glyph media sosial digambar manual (bentuk geometris sederhana, bukan
 * trace logo resmi) — lucide-react tidak menyediakan ikon merek (diverifikasi
 * via daftar ekspornya), dan menambah paket ikon baru (mis. simple-icons)
 * di luar 03 §4 perlu persetujuan engineer (CLAUDE §7). `currentColor`
 * supaya ikut warna teks tautan (termasuk warna sorot saat hover).
 */

import type { ReactNode } from 'react';

type Social = 'Instagram' | 'YouTube' | 'TikTok' | 'Facebook';

const paths: Record<Social, (size: number) => ReactNode> = {
    Instagram: (size) => (
        <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.7} aria-hidden>
            <rect x={3} y={3} width={18} height={18} rx={5.5} />
            <circle cx={12} cy={12} r={4.3} />
            <circle cx={17.2} cy={6.8} r={0.9} fill="currentColor" stroke="none" />
        </svg>
    ),
    Facebook: (size) => (
        <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.7} strokeLinecap="round" aria-hidden>
            <circle cx={12} cy={12} r={9} strokeLinecap="butt" />
            <path d="M14.3 8.3c-1-.2-2.3.4-2.3 1.9v7" />
            <path d="M10.1 13h3.4" />
        </svg>
    ),
    YouTube: (size) => (
        <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.7} aria-hidden>
            <rect x={2.5} y={6} width={19} height={12} rx={4} />
            <path d="M10.4 9.7v4.6l4-2.3z" fill="currentColor" stroke="none" />
        </svg>
    ),
    TikTok: (size) => (
        <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.7} aria-hidden>
            <path d="M13.5 3.2v10.9a2.9 2.9 0 1 1-2.1-2.78" />
            <path d="M13.5 3.2c.2 2.2 1.9 3.9 4.1 4.1" />
        </svg>
    ),
};

export function SocialIcon({ label, size = 18 }: { label: string; size?: number }) {
    const render = paths[label as Social];
    return render ? render(size) : null;
}

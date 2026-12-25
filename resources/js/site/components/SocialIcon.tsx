/**
 * Ikon media sosial berwarna asli tiap layanan (permintaan engineer, 26 Des
 * 2026). Digambar sendiri sebagai SVG: lucide-react tidak menyediakan ikon
 * merek, dan menambah paket ikon di luar 03 §4 perlu persetujuan (CLAUDE §7).
 * Warnanya milik merek, jadi sengaja hex tetap dan bukan token tema.
 */

import { useId, type ReactNode } from 'react';

type Social = 'Instagram' | 'YouTube' | 'TikTok' | 'Facebook';

function Instagram({ size }: { size: number }) {
    const gradasi = `ig${useId().replace(/:/g, '')}`;

    return (
        <svg width={size} height={size} viewBox="0 0 24 24" aria-hidden>
            <defs>
                <radialGradient id={gradasi} cx="0.3" cy="1.05" r="1.3">
                    <stop offset="0" stopColor="#FEDA75" />
                    <stop offset="0.25" stopColor="#FA7E1E" />
                    <stop offset="0.5" stopColor="#D62976" />
                    <stop offset="0.75" stopColor="#962FBF" />
                    <stop offset="1" stopColor="#4F5BD5" />
                </radialGradient>
            </defs>
            <rect x={1.5} y={1.5} width={21} height={21} rx={6} fill={`url(#${gradasi})`} />
            <g fill="none" stroke="#fff" strokeWidth={1.7}>
                <rect x={5.5} y={5.5} width={13} height={13} rx={4} />
                <circle cx={12} cy={12} r={3.2} />
            </g>
            <circle cx={16} cy={8} r={1.05} fill="#fff" />
        </svg>
    );
}

const icons: Record<Social, (size: number) => ReactNode> = {
    Instagram: (size) => <Instagram size={size} />,
    Facebook: (size) => (
        <svg width={size} height={size} viewBox="0 0 24 24" aria-hidden>
            <circle cx={12} cy={12} r={11} fill="#1877F2" />
            <path fill="#fff" d="M13.2 22.95V15.3h2.5l.45-3.1h-2.95v-2c0-.9.35-1.6 1.7-1.6h1.35V5.95c-.45-.07-1.3-.17-2.2-.17-2.35 0-3.8 1.4-3.8 3.95v2.47H7.8v3.1h2.45v7.65z" />
        </svg>
    ),
    YouTube: (size) => (
        <svg width={size} height={size} viewBox="0 0 24 24" aria-hidden>
            <rect x={1} y={4.5} width={22} height={15} rx={4.5} fill="#FF0000" />
            <path d="M10 8.8v6.4l5.6-3.2z" fill="#fff" />
        </svg>
    ),
    // Not balok khas TikTok: bayangan sian dan merah di bawah goresan putih, di atas bidang hitam.
    TikTok: (size) => (
        <svg width={size} height={size} viewBox="0 0 24 24" aria-hidden>
            <rect x={1.5} y={1.5} width={21} height={21} rx={6} fill="#000" />
            <g fill="none" strokeWidth={2} strokeLinecap="round">
                {([['#25F4EE', -0.6], ['#FE2C55', 0.6], ['#fff', 0]] as const).map(([warna, geser]) => (
                    <path key={warna} stroke={warna} transform={`translate(${geser} ${geser * 0.7})`} d="M12.9 5.8v8.7a2.8 2.8 0 1 1-2.8-2.8M12.9 5.8c.35 1.9 1.8 3.4 3.8 3.6" />
                ))}
            </g>
        </svg>
    ),
};

/** Pin Google Maps: lima bidang warna merek pada satu bentuk tetes. */
export function GoogleMapsIcon({ size = 20 }: { size?: number }) {
    return (
        <svg width={(size * 92.3) / 132.3} height={size} viewBox="0 0 92.3 132.3" className="flex-none" aria-hidden>
            <path fill="#1A73E8" d="M60.2 2.2C55.8.8 51 0 46.1 0 32 0 19.3 6.4 10.8 16.5l21.8 18.3z" />
            <path fill="#EA4335" d="M10.8 16.5C4.1 24.5 0 34.9 0 46.1c0 8.7 1.7 15.7 4.6 22l28-33.3z" />
            <path fill="#4285F4" d="M46.2 28.5c9.8 0 17.7 7.9 17.7 17.7 0 4.3-1.6 8.3-4.2 11.4 0 0 13.9-16.6 27.5-32.7-5.6-10.8-15.3-19-27-22.7L32.6 34.8c3.3-3.8 8.1-6.3 13.6-6.3" />
            <path fill="#FBBC04" d="M46.2 63.8c-9.8 0-17.7-7.9-17.7-17.7 0-4.3 1.5-8.3 4.1-11.3l-28 33.3c4.8 10.6 12.8 19.2 21 29.9l34.1-40.5c-3.3 3.9-8.1 6.3-13.5 6.3" />
            <path fill="#34A853" d="M59.1 109.2c15.4-24.1 33.3-35 33.3-63 0-7.7-1.9-14.9-5.2-21.3L25.6 98c2.6 3.4 5.3 7.3 7.9 11.3 9.4 14.5 6.8 23.1 12.8 23.1s3.4-8.7 12.8-23.2" />
        </svg>
    );
}

export function SocialIcon({ label, size = 24 }: { label: string; size?: number }) {
    const render = icons[label as Social];

    return render ? render(size) : null;
}

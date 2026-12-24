import { useId } from 'react';

export const rgb = (t: string, a = 1) => (a === 1 ? `rgb(${t})` : `rgb(${t} / ${a})`);

/** Eight-pointed khatam star as polygon points. */
export const starPoints = (cx: number, cy: number, R: number, r = R * 0.765, n = 8) =>
    Array.from({ length: n * 2 }, (_, i) => {
        const a = (Math.PI * i) / n - Math.PI / 2;
        const rad = i % 2 ? r : R;
        return `${(cx + rad * Math.cos(a)).toFixed(2)},${(cy + rad * Math.sin(a)).toFixed(2)}`;
    }).join(' ');

export function Star({ size = 14, className = '', fill = 'currentColor' }: { size?: number; className?: string; fill?: string }) {
    return (
        <svg width={size} height={size} viewBox="0 0 20 20" className={className} aria-hidden>
            <polygon points={starPoints(10, 10, 9.5)} fill={fill} />
        </svg>
    );
}

export function CrownMark({ size = 40, crown, deep }: { size?: number; crown: string; deep: string }) {
    return (
        <svg width={size} height={size} viewBox="0 0 48 48" aria-hidden>
            <polygon points={starPoints(24, 24, 23)} fill={deep} />
            <path d="M11 32 13.5 17 19.5 24.5 24 12 28.5 24.5 34.5 17 37 32Z" fill={crown} />
            <rect x="11" y="32.5" width="26" height="4" rx="1" fill={crown} />
            <circle cx="13.5" cy="16" r="1.8" fill={crown} />
            <circle cx="24" cy="11" r="2" fill={crown} />
            <circle cx="34.5" cy="16" r="1.8" fill={crown} />
            <polygon points={starPoints(24, 26, 3.2)} fill={deep} />
        </svg>
    );
}

/** Repeating Islamic geometric field. */
export function GeoPattern({ color, opacity = 0.14, size = 72, className = '' }: { color: string; opacity?: number; size?: number; className?: string }) {
    const id = useId().replace(/:/g, '');
    const h = size / 2;
    return (
        <svg className={`pointer-events-none absolute inset-0 h-full w-full ${className}`} aria-hidden>
            <defs>
                <pattern id={`p${id}`} width={size} height={size} patternUnits="userSpaceOnUse">
                    <g fill="none" stroke={color} strokeWidth="1" opacity={opacity}>
                        <polygon points={starPoints(h, h, size * 0.36)} />
                        <rect x={h - size * 0.17} y={h - size * 0.17} width={size * 0.34} height={size * 0.34} transform={`rotate(45 ${h} ${h})`} />
                        <polygon points={starPoints(0, 0, size * 0.14)} />
                        <polygon points={starPoints(size, 0, size * 0.14)} />
                        <polygon points={starPoints(0, size, size * 0.14)} />
                        <polygon points={starPoints(size, size, size * 0.14)} />
                        <path d={`M0 ${h}H${h - size * 0.36}M${h + size * 0.36} ${h}H${size}M${h} 0V${h - size * 0.36}M${h} ${h + size * 0.36}V${size}`} />
                    </g>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill={`url(#p${id})`} />
        </svg>
    );
}

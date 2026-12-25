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

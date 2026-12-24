import type { CSSProperties } from 'react';
import { media } from '@/data/media';
import type { Theme } from '@/types/page-data';
import { CrownMark, GeoPattern, rgb } from './ornaments';

type Shape = 'arch' | 'soft' | 'round';
const shapes: Record<Shape, string> = {
    arch: 'rounded-t-[999px] rounded-b-[28px]',
    soft: 'rounded-[28px]',
    round: 'rounded-full',
};

/**
 * A framed photograph. Uses `assets/photos/<k>.*` when present, otherwise a
 * tinted placeholder that names the photo still needed.
 */
export function Photo({
    k,
    alt,
    theme,
    shape = 'soft',
    className = '',
    frame = false,
    style,
    position = 'center',
    cutout = false,
    eager = false,
    kenburns = false,
}: {
    k: string;
    alt: string;
    theme: Theme;
    shape?: Shape;
    className?: string;
    frame?: boolean;
    style?: CSSProperties;
    position?: string;
    /** Transparent PNG subject standing on a tinted arch. */
    cutout?: boolean;
    eager?: boolean;
    kenburns?: boolean;
}) {
    const src = media[k];
    return (
        <div className={`${/\babsolute\b/.test(className) ? '' : 'relative'} ${className}`} style={style}>
            {frame && (
                <div aria-hidden className={`pointer-events-none absolute -inset-3 border ${shapes[shape]}`} style={{ borderColor: rgb(theme.brand, 0.35) }} />
            )}
            <div className={`photo relative h-full w-full overflow-hidden ${shapes[shape]} shadow-[0_30px_60px_-30px_rgba(9,40,52,.45)] ${eager ? '' : 'reveal-img'} ${kenburns ? 'kenburns' : ''}`}>
                {src && cutout ? (
                    <div className="relative h-full w-full" style={{ background: `radial-gradient(90% 70% at 50% 30%, ${rgb(theme.soft)}, ${rgb(theme.brand, 0.35)} 70%, ${rgb(theme.brand, 0.6)})` }}>
                        <GeoPattern color={rgb(theme.brand)} opacity={0.3} size={56} />
                        <img src={src} alt={alt} loading="eager" decoding="async" className="cutout-img absolute inset-x-0 bottom-0 mx-auto h-[92%] w-auto max-w-[94%] object-contain object-bottom drop-shadow-[0_18px_24px_rgba(0,0,0,.25)]" />
                    </div>
                ) : src ? (
                    <img src={src} alt={alt} loading="eager" decoding="async" className="h-full w-full object-cover" style={{ objectPosition: position }} />
                ) : (
                    <div role="img" aria-label={`${alt} (foto menyusul)`} className="relative h-full w-full" style={{ background: `linear-gradient(160deg, ${rgb(theme.brand)}, ${rgb(theme.deep)})` }}>
                        <GeoPattern color={rgb(theme.soft)} opacity={0.22} size={64} />
                        <span className="absolute inset-x-0 bottom-0 p-5 text-[13px] text-white/80">Foto: {alt}</span>
                    </div>
                )}
            </div>
        </div>
    );
}

export function Logo({ size = 44, theme }: { size?: number; theme: Theme }) {
    const src = media['logo'];
    if (src) return <img src={src} alt="Logo Tiara Aksara" width={size} height={size} className="flex-none object-contain" style={{ width: size, height: size }} />;
    return <PlaceholderCrown size={size} theme={theme} />;
}

function PlaceholderCrown({ size, theme }: { size: number; theme: Theme }) {
    return <CrownMark size={size} crown={rgb(theme.soft)} deep={rgb(theme.brand)} />;
}

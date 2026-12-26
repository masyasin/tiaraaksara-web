import type { CSSProperties } from 'react';
import { site } from '@/data/site';
import type { ResponsiveImage, Theme } from '@/types/page-data';
import { GeoPattern, rgb } from './ornaments';

type Shape = 'arch' | 'soft' | 'round' | 'door' | 'leaf' | 'leaf-alt';
const shapes: Record<Shape, string> = {
    arch: 'rounded-t-[999px] rounded-b-[28px]',
    /* Sudut "daun" seperti kartu butir; `leaf-alt` cerminannya. */
    leaf: 'rounded-[56px_18px]',
    'leaf-alt': 'rounded-[18px_44px]',
    /* Gerbang: lengkung di atas, rata di bawah karena menempel ke tepi hero. */
    door: 'rounded-t-[999px]',
    soft: 'rounded-[28px]',
    round: 'rounded-full',
};

/**
 * A framed photograph from the media library. Without one (`null` = not
 * uploaded yet), a tinted placeholder names the photo still needed.
 */
export function Photo({
    image,
    sizes = '100vw',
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
    image?: ResponsiveImage | null;
    /** Lebar tampil foto, agar peramban memilih berkas `srcset` yang pas. */
    sizes?: string;
    /** Nama placeholder; foto dari `image` memakai alt-nya sendiri. */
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
    const src = image?.src;
    const attrs = image ? { srcSet: image.srcset || undefined, sizes, width: image.width, height: image.height, alt: image.alt } : { alt };
    // LQIP mengisi latar selama berkas dimuat; foto potong tembus pandang, jadi tanpa latar.
    const lqip = image?.lqip ? { backgroundImage: `url("${image.lqip}")`, backgroundSize: 'cover', backgroundPosition: position } : undefined;
    return (
        <div className={`${/\babsolute\b/.test(className) ? '' : 'relative'} ${className}`} style={style}>
            {frame && (
                <div aria-hidden className={`pointer-events-none absolute -inset-3 border ${shapes[shape]}`} style={{ borderColor: rgb(theme.brand, 0.35) }} />
            )}
            <div className={`photo relative h-full w-full overflow-hidden ${shapes[shape]} shadow-[0_30px_60px_-30px_rgba(9,40,52,.45)] ${eager ? '' : 'reveal-img'} ${kenburns ? 'kenburns' : ''}`}>
                {src && cutout ? (
                    <div className="relative h-full w-full" style={{ background: `radial-gradient(90% 70% at 50% 30%, ${rgb(theme.soft)}, ${rgb(theme.brand, 0.35)} 70%, ${rgb(theme.brand, 0.6)})` }}>
                        <GeoPattern color={rgb(theme.brand)} opacity={0.3} size={56} />
                        <img src={src} {...attrs} loading="eager" decoding="async" className="cutout-img absolute inset-x-0 bottom-0 mx-auto h-[92%] w-auto max-w-[94%] object-contain object-bottom drop-shadow-[0_18px_24px_rgba(0,0,0,.25)]" />
                    </div>
                ) : src ? (
                    <img src={src} {...attrs} loading="eager" decoding="async" className="h-full w-full object-cover" style={{ objectPosition: position, ...lqip }} />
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

/**
 * Logo yayasan (foto pada seksi `identitas`); tanpa itu berkas merek di
 * `public/`. `src` dipakai jenjang yang berlogo sendiri.
 */
export function Logo({ size = 44, alt = 'Logo Tiara Aksara', src }: { size?: number; alt?: string; src?: string }) {
    src ??= site.sections.identitas?.image?.src ?? '/images/brand/logo.webp';

    return <img src={src} alt={alt} width={size} height={size} className="flex-none object-contain" style={{ width: size, height: size }} />;
}

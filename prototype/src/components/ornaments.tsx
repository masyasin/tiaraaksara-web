import { useId } from "react";
import type { SceneVariant, Theme } from "@/data/units";

export const rgb = (t: string, a = 1) => (a === 1 ? `rgb(${t})` : `rgb(${t} / ${a})`);

const IVORY = "#f4ecd9";
const IVORY_SHADE = "#d9cba8";

/** Eight-pointed khatam star as polygon points. */
export const starPoints = (cx: number, cy: number, R: number, r = R * 0.765, n = 8) =>
  Array.from({ length: n * 2 }, (_, i) => {
    const a = (Math.PI * i) / n - Math.PI / 2;
    const rad = i % 2 ? r : R;
    return `${(cx + rad * Math.cos(a)).toFixed(2)},${(cy + rad * Math.sin(a)).toFixed(2)}`;
  }).join(" ");

const arch = (x: number, y: number, w: number, h: number) =>
  `M${x} ${y + h}V${y + h * 0.38}C${x} ${y + h * 0.15} ${x + w * 0.3} ${y + h * 0.05} ${x + w / 2} ${y}` +
  `C${x + w * 0.7} ${y + h * 0.05} ${x + w} ${y + h * 0.15} ${x + w} ${y + h * 0.38}V${y + h}Z`;

export function Star({ size = 14, className = "", fill = "currentColor" }: { size?: number; className?: string; fill?: string }) {
  return (
    <svg width={size} height={size} viewBox="0 0 20 20" className={className} aria-hidden>
      <polygon points={starPoints(10, 10, 9.5)} fill={fill} />
    </svg>
  );
}

export function CrownMark({ size = 40, gold, deep }: { size?: number; gold: string; deep: string }) {
  return (
    <svg width={size} height={size} viewBox="0 0 48 48" aria-hidden>
      <polygon points={starPoints(24, 24, 23)} fill={deep} />
      <path d="M11 32 13.5 17 19.5 24.5 24 12 28.5 24.5 34.5 17 37 32Z" fill={gold} />
      <rect x="11" y="32.5" width="26" height="4" rx="1" fill={gold} />
      <circle cx="13.5" cy="16" r="1.8" fill={gold} />
      <circle cx="24" cy="11" r="2" fill={gold} />
      <circle cx="34.5" cy="16" r="1.8" fill={gold} />
      <polygon points={starPoints(24, 26, 3.2)} fill={deep} />
    </svg>
  );
}

/** Repeating Islamic geometric field. */
export function GeoPattern({ color, opacity = 0.14, size = 72, className = "" }: { color: string; opacity?: number; size?: number; className?: string }) {
  const id = useId().replace(/:/g, "");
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

function Sparkle({ x, y, s = 6, fill }: { x: number; y: number; s?: number; fill: string }) {
  return <path d={`M${x} ${y - s}Q${x} ${y} ${x + s} ${y}Q${x} ${y} ${x} ${y + s}Q${x} ${y} ${x - s} ${y}Q${x} ${y} ${x} ${y - s}Z`} fill={fill} />;
}

function Subject({ v, t, uid }: { v: SceneVariant; t: Theme; uid: string }) {
  const gold = rgb(t.gold);
  const accent = rgb(t.accent);
  const brand = rgb(t.brand);
  const deep = rgb(t.deep);
  switch (v) {
    case "portal":
      return (
        <g>
          <g transform="translate(210 150)">
            <path d="M-46 22-38-22-18 2 0-34 18 2 38-22 46 22Z" fill={gold} />
            <path d="M0-34 18 2 38-22 46 22H0Z" fill="#000" opacity=".12" />
            <rect x="-48" y="22" width="96" height="12" rx="2" fill={gold} />
            <circle cx="-38" cy="-26" r="5" fill={gold} /><circle cx="0" cy="-39" r="6" fill={gold} /><circle cx="38" cy="-26" r="5" fill={gold} />
            <polygon points={starPoints(0, 6, 8)} fill={deep} />
          </g>
          {[96, 324].map((x) => (
            <g key={x}>
              <rect x={x - 9} y="252" width="18" height="218" fill={IVORY} />
              <rect x={x} y="252" width="9" height="218" fill={IVORY_SHADE} />
              <path d={`M${x - 12} 254 ${x} 222 ${x + 12} 254Z`} fill={gold} />
              <rect x={x - 12} y="300" width="24" height="5" fill={gold} />
            </g>
          ))}
          <rect x="168" y="296" width="84" height="40" fill={IVORY} />
          <rect x="210" y="296" width="42" height="40" fill={IVORY_SHADE} />
          <path d="M160 300C160 236 260 236 260 300Z" fill={gold} />
          <path d="M210 252C240 254 260 270 260 300H210Z" fill="#000" opacity=".12" />
          <line x1="210" y1="252" x2="210" y2="232" stroke={gold} strokeWidth="3" />
          <rect x="112" y="334" width="196" height="136" fill={IVORY} />
          <rect x="210" y="334" width="98" height="136" fill={IVORY_SHADE} />
          <rect x="108" y="330" width="204" height="8" fill={gold} />
          {[134, 172, 248, 286].map((x) => (
            <path key={x} d={arch(x - 10, 360, 20, 40)} fill={deep} />
          ))}
          <path d={arch(192, 392, 36, 78)} fill={deep} />
          <path d={arch(198, 400, 24, 70)} fill={gold} opacity=".35" />
        </g>
      );
    case "tkq":
      return (
        <g>
          {[-50, -25, 0, 25, 50].map((a) => (
            <path key={a} d="M210 330 196 120H224Z" fill={gold} opacity=".16" transform={`rotate(${a} 210 330)`} />
          ))}
          <g stroke="#8a5a34" strokeWidth="14" strokeLinecap="round">
            <line x1="150" y1="470" x2="262" y2="372" />
            <line x1="270" y1="470" x2="158" y2="372" />
          </g>
          <path d="M210 396C182 380 146 378 112 388L122 318C156 306 190 310 210 330Z" fill={gold} transform="translate(0 7)" />
          <path d="M210 396C238 380 274 378 308 388L298 318C264 306 230 310 210 330Z" fill={gold} transform="translate(0 7)" />
          <path d="M210 396C182 380 146 378 112 388L122 318C156 306 190 310 210 330Z" fill={IVORY} />
          <path d="M210 396C238 380 274 378 308 388L298 318C264 306 230 310 210 330Z" fill={IVORY_SHADE} />
          <g stroke={brand} strokeWidth="2.4" strokeLinecap="round" opacity=".7">
            {[0, 1, 2, 3].map((i) => <path key={"l" + i} d={`M${136 + i * 2} ${334 + i * 13}C${160} ${328 + i * 13} ${185} ${330 + i * 13} ${200} ${342 + i * 13}`} fill="none" />)}
            {[0, 1, 2, 3].map((i) => <path key={"r" + i} d={`M${220} ${342 + i * 13}C${235} ${330 + i * 13} ${260} ${328 + i * 13} ${284 - i * 2} ${334 + i * 13}`} fill="none" />)}
          </g>
          <Sparkle x={150} y={190} s={9} fill={accent} />
          <Sparkle x={282} y={226} s={6} fill={accent} />
          <Sparkle x={250} y={150} s={4} fill={IVORY} />
        </g>
      );
    case "tkit":
      return (
        <g>
          <g transform="translate(296 172)">
            {Array.from({ length: 12 }, (_, i) => (
              <rect key={i} x="-3" y="-64" width="6" height="16" rx="3" fill={accent} transform={`rotate(${i * 30})`} />
            ))}
            <circle r="38" fill={accent} />
            <circle r="38" fill="#fff" opacity=".18" transform="translate(-8 -8) scale(.7)" />
          </g>
          <ellipse cx="120" cy="500" rx="190" ry="90" fill={brand} opacity=".55" />
          <ellipse cx="330" cy="510" rx="170" ry="80" fill={brand} opacity=".8" />
          <g transform="translate(132 200) rotate(-12)">
            <path d="M0-44 32 0 0 52-32 0Z" fill={IVORY} />
            <path d="M0-44 32 0 0 52Z" fill={accent} />
            <path d="M0 52C10 80-14 96 4 120S-6 150 8 170" stroke={IVORY} strokeWidth="2.5" fill="none" />
          </g>
          {[
            { x: 150, y: 398, c: brand, g: "ا" },
            { x: 222, y: 398, c: accent, g: "ب" },
            { x: 186, y: 330, c: IVORY, g: "A" },
          ].map((b) => (
            <g key={b.g} transform={`translate(${b.x} ${b.y})`}>
              <path d="M0 0 12-12H76L64 0Z" fill="#fff" opacity=".35" />
              <rect width="64" height="64" fill={b.c} />
              <path d="M64 0 76-12V52L64 64Z" fill="#000" opacity=".18" />
              <text x="32" y="44" textAnchor="middle" fontSize="34" fontFamily="Amiri, Fraunces, serif" fill={b.c === IVORY ? brand : IVORY}>{b.g}</text>
            </g>
          ))}
        </g>
      );
    case "sdit":
      return (
        <g>
          <g transform="translate(290 300)">
            <path d="M-58 4A58 58 0 0 0 58 4" stroke={gold} strokeWidth="5" fill="none" />
            <circle r="50" fill={brand} />
            <circle r="50" fill={`url(#gl${uid})`} />
            <g stroke={IVORY} strokeWidth="1.4" fill="none" opacity=".5">
              <ellipse rx="50" ry="18" /><ellipse rx="22" ry="50" /><line x1="-50" x2="50" />
            </g>
            <path d="M-20-30C-6-36 8-24 2-12S-18-4-26-14Z M10 8C24 4 34 14 26 26S6 30 8 18Z" fill={accent} opacity=".9" />
            <rect x="-4" y="58" width="8" height="34" fill={gold} />
            <ellipse cy="98" rx="34" ry="8" fill={gold} />
          </g>
          {[
            { y: 438, w: 150, c: accent },
            { y: 418, w: 136, c: IVORY },
            { y: 398, w: 120, c: gold },
          ].map((b, i) => (
            <g key={i}>
              <rect x={150 - b.w / 2 + i * 6} y={b.y} width={b.w} height="20" rx="2" fill={b.c} />
              <rect x={150 - b.w / 2 + i * 6} y={b.y + 14} width={b.w} height="6" fill="#000" opacity=".15" />
            </g>
          ))}
          <g transform="translate(110 380) rotate(-58)">
            <rect x="0" y="-9" width="190" height="18" fill={accent} />
            <rect x="0" y="0" width="190" height="9" fill="#000" opacity=".12" />
            <rect x="-22" y="-9" width="22" height="18" fill="#e9a3a3" />
            <path d="M190-9 222 0 190 9Z" fill={IVORY_SHADE} />
            <path d="M212-3 222 0 212 3Z" fill="#333" />
          </g>
          <Sparkle x={170} y={170} s={8} fill={IVORY} />
          <Sparkle x={330} y={190} s={5} fill={accent} />
        </g>
      );
    case "smpit":
      return (
        <g>
          <g stroke={IVORY_SHADE} strokeWidth="6" strokeLinecap="round">
            <line x1="196" y1="350" x2="150" y2="470" />
            <line x1="196" y1="350" x2="244" y2="470" />
            <line x1="196" y1="350" x2="200" y2="474" />
          </g>
          <g transform="translate(196 346) rotate(-34)">
            <rect x="-70" y="-17" width="190" height="34" rx="4" fill={IVORY} />
            <rect x="-70" y="0" width="190" height="17" fill={IVORY_SHADE} />
            <rect x="120" y="-23" width="26" height="46" rx="4" fill={gold} />
            <rect x="-90" y="-11" width="22" height="22" fill={gold} />
            <rect x="10" y="-19" width="10" height="38" fill={gold} />
          </g>
          <g transform="translate(322 160)">
            <circle r="44" fill={gold} opacity=".18" />
            <Sparkle x={0} y={0} s={22} fill={IVORY} />
          </g>
          <g stroke={IVORY} strokeWidth="1" opacity=".5">
            <polyline points="96,180 140,150 176,190 230,120 262,170" fill="none" />
          </g>
          {[[96, 180], [140, 150], [176, 190], [230, 120], [262, 170]].map(([x, y]) => (
            <circle key={x} cx={x} cy={y} r="3.4" fill={IVORY} />
          ))}
          {[
            { y: 446, w: 92, c: accent },
            { y: 426, w: 80, c: IVORY },
          ].map((b, i) => (
            <g key={i}>
              <rect x={300 - b.w / 2} y={b.y} width={b.w} height="20" rx="2" fill={b.c} />
              <rect x={300 - b.w / 2} y={b.y + 14} width={b.w} height="6" fill="#000" opacity=".15" />
            </g>
          ))}
        </g>
      );
    case "smkit":
      return (
        <g>
          <g stroke={accent} strokeWidth="1.6" opacity=".7">
            <line x1="110" y1="170" x2="176" y2="132" /><line x1="176" y1="132" x2="240" y2="182" />
            <line x1="240" y1="182" x2="110" y2="170" /><line x1="240" y1="182" x2="200" y2="250" />
            <line x1="110" y1="170" x2="200" y2="250" />
          </g>
          {[[110, 170, 9], [176, 132, 7], [240, 182, 11], [200, 250, 8]].map(([x, y, r]) => (
            <g key={x}><circle cx={x} cy={y} r={r + 6} fill={accent} opacity=".2" /><circle cx={x} cy={y} r={r} fill={accent} /></g>
          ))}
          <g transform="translate(318 236)">
            <circle r="30" fill="none" stroke={gold} strokeWidth="14" strokeDasharray="9 6.7" />
            <circle r="24" fill={gold} />
            <circle r="9" fill={deep} />
          </g>
          <path d="M122 296H298V412H122Z" fill={IVORY_SHADE} />
          <path d="M130 304H290V404H130Z" fill={deep} />
          {[0, 1, 2, 3, 4, 5].map((i) => (
            <rect key={i} x={142 + (i % 2) * 14} y={316 + i * 14} width={40 + ((i * 37) % 70)} height="6" rx="3" fill={i % 3 === 0 ? accent : i % 3 === 1 ? gold : IVORY} opacity=".85" />
          ))}
          <path d="M100 412H320L340 438H80Z" fill={IVORY} />
          <path d="M210 412H320L340 438H210Z" fill={IVORY_SHADE} />
          <rect x="180" y="420" width="60" height="6" rx="3" fill={IVORY_SHADE} />
        </g>
      );
    case "pesantren":
      return (
        <g>
          <g transform="translate(300 152)">
            <circle r="60" fill={gold} opacity=".12" />
            <circle r="40" fill={gold} />
            <circle cx="16" cy="-10" r="34" fill={`url(#sk${uid})`} />
          </g>
          <Sparkle x={248} y={196} s={6} fill={IVORY} />
          {[{ x: 110, l: 120 }, { x: 160, l: 168 }].map((L) => (
            <g key={L.x}>
              <line x1={L.x} y1="40" x2={L.x} y2={L.l} stroke={gold} strokeWidth="1.5" />
              <circle cx={L.x} cy={L.l + 16} r="20" fill={gold} opacity=".22" />
              <path d={`M${L.x - 8} ${L.l}H${L.x + 8}L${L.x + 12} ${L.l + 12}L${L.x + 8} ${L.l + 30}H${L.x - 8}L${L.x - 12} ${L.l + 12}Z`} fill={gold} />
              <path d={`M${L.x - 5} ${L.l + 6}H${L.x + 5}L${L.x + 6} ${L.l + 24}H${L.x - 6}Z`} fill={IVORY} opacity=".85" />
            </g>
          ))}
          <rect x="331" y="228" width="20" height="242" fill={IVORY} />
          <rect x="341" y="228" width="10" height="242" fill={IVORY_SHADE} />
          <path d="M327 230 341 196 355 230Z" fill={gold} />
          <rect x="327" y="282" width="28" height="5" fill={gold} />
          <rect x="110" y="356" width="200" height="114" fill={IVORY} />
          <rect x="210" y="356" width="100" height="114" fill={IVORY_SHADE} />
          <path d="M138 358C138 262 282 262 282 358Z" fill={gold} />
          <path d="M210 286C252 290 282 318 282 358H210Z" fill="#000" opacity=".13" />
          <line x1="210" y1="286" x2="210" y2="262" stroke={gold} strokeWidth="3" />
          <path d="M204 258A8 8 0 1 0 216 250A6 6 0 1 1 204 258Z" fill={gold} />
          <path d="M104 360C104 330 136 330 136 360Z M284 360C284 330 316 330 316 360Z" fill={gold} />
          <rect x="104" y="354" width="212" height="8" fill={gold} />
          {[140, 280].map((x) => <path key={x} d={arch(x - 11, 382, 22, 44)} fill={deep} />)}
          <path d={arch(190, 386, 40, 84)} fill={deep} />
          <path d={arch(197, 394, 26, 76)} fill={gold} opacity=".4" />
        </g>
      );
  }
}

/** Gilded arch window framing an illustrated scene for each unit. */
export function ArchScene({ variant, theme, className = "" }: { variant: SceneVariant; theme: Theme; className?: string }) {
  const uid = useId().replace(/:/g, "");
  const gold = rgb(theme.gold);
  return (
    <svg viewBox="0 0 420 560" className={className} role="img" aria-label="Ilustrasi gerbang Tiara Aksara">
      <defs>
        <linearGradient id={`g${uid}`} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#f3dfa6" />
          <stop offset=".45" stopColor={gold} />
          <stop offset="1" stopColor="#8a6a2c" />
        </linearGradient>
        <linearGradient id={`sk${uid}`} x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stopColor={rgb(theme.deep)} />
          <stop offset="1" stopColor={rgb(theme.brand)} />
        </linearGradient>
        <radialGradient id={`gl${uid}`} cx=".35" cy=".3" r=".8">
          <stop offset="0" stopColor="#fff" stopOpacity=".35" />
          <stop offset="1" stopColor="#000" stopOpacity=".25" />
        </radialGradient>
        <radialGradient id={`gw${uid}`} cx=".5" cy=".55" r=".5">
          <stop offset="0" stopColor={gold} stopOpacity=".45" />
          <stop offset="1" stopColor={gold} stopOpacity="0" />
        </radialGradient>
        <clipPath id={`c${uid}`}><path d={arch(46, 50, 328, 470)} /></clipPath>
        <pattern id={`pt${uid}`} width="48" height="48" patternUnits="userSpaceOnUse">
          <polygon points={starPoints(24, 24, 17)} fill="none" stroke={gold} strokeWidth=".8" opacity=".22" />
        </pattern>
      </defs>
      <ellipse cx="210" cy="548" rx="200" ry="10" fill="#000" opacity=".18" />
      <path d={arch(20, 22, 380, 506)} fill={`url(#g${uid})`} />
      <path d={arch(36, 40, 348, 488)} fill="none" stroke="#fff" strokeOpacity=".35" strokeWidth="1.2" />
      <g clipPath={`url(#c${uid})`}>
        <rect x="40" y="40" width="340" height="490" fill={`url(#sk${uid})`} />
        <rect x="40" y="40" width="340" height="490" fill={`url(#pt${uid})`} />
        <circle cx="210" cy="330" r="220" fill={`url(#gw${uid})`} />
        <Sparkle x={92} y={120} s={4} fill="#fff" />
        <Sparkle x={340} y={300} s={3} fill="#fff" />
        <Subject v={variant} t={theme} uid={uid} />
        <rect x="40" y="470" width="340" height="60" fill={rgb(theme.deep)} opacity=".55" />
      </g>
      <rect x="8" y="526" width="404" height="16" rx="2" fill={`url(#g${uid})`} />
      <g transform="translate(210 24)">
        <polygon points={starPoints(0, 0, 20)} fill={`url(#g${uid})`} />
        <polygon points={starPoints(0, 0, 9)} fill={rgb(theme.deep)} />
      </g>
    </svg>
  );
}

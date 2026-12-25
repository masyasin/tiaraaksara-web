/** Gaya isi HTML: preflight Tailwind menghapus gaya bawaan judul, daftar, dan kutipan. */
export const PROSE = [
    'break-words text-[17px] leading-[1.8] text-ink/85 [&>*+*]:mt-5',
    '[&_h2]:mt-10 [&_h2]:text-[clamp(22px,3vw,26px)] [&_h2]:font-bold [&_h2]:leading-snug [&_h2]:text-head',
    '[&_h3]:mt-8 [&_h3]:text-[clamp(19px,2.4vw,21px)] [&_h3]:font-bold [&_h3]:leading-snug [&_h3]:text-head [&_h4]:font-semibold [&_h4]:text-head',
    '[&_ul]:list-disc [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:pl-6 [&_li]:mt-1.5',
    '[&_a]:text-head [&_a]:underline [&_a]:decoration-brand [&_a]:underline-offset-4',
    '[&_blockquote]:border-l-4 [&_blockquote]:border-brand/40 [&_blockquote]:pl-5 [&_blockquote]:text-ink/70',
    '[&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-2xl [&_hr]:border-line',
].join(' ');

// Kata depan dan kata hubung yang tetap kecil di tengah judul (kaidah EYD).
const KECIL = new Set(['di', 'ke', 'dari', 'dan', 'atau', 'yang', 'untuk', 'pada', 'dengan', 'dalam', 'serta', 'hingga', 'sampai', 'bagi', 'oleh', 'per', 'tanpa', 'kepada', 'sebagai', 'tentang']);

const kapital = (kata: string): string => kata.replace(/\p{L}/u, (huruf) => huruf.toUpperCase());

/**
 * Huruf besar di awal tiap kata untuk judul (07 §7). Dipakai pada judul yang
 * datang dari CMS, supaya tampilannya seragam apa pun cara admin mengetik.
 */
export function judul(teks: string): string {
    const kata = teks.split(' ');

    return kata
        .map((k, i) => {
            // Bentuk ulang sempurna (Guru-Guru): kedua unsurnya berhuruf besar.
            const [a, b, ...sisa] = k.split('-');
            if (a && b && sisa.length === 0 && a.toLowerCase() === b.replace(/[^\p{L}]+$/u, '').toLowerCase()) return `${kapital(a)}-${kapital(b)}`;

            // Sudah punya huruf besar (SPMB, YouTube, iPhone): biarkan.
            if (/\p{Lu}/u.test(k)) return k;

            const awal = i === 0 || /[:.?!]$/.test(kata[i - 1] ?? '');
            if (!awal && (KECIL.has(k.replace(/[^\p{L}]/gu, '')) || /^ke-\d/.test(k))) return k;

            return kapital(k);
        })
        .join(' ');
}

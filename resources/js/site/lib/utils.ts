/**
 * Gabungan kelas Tailwind sederhana — pengganti `clsx`/`tailwind-merge` (tidak
 * ada di stack terkunci, 03 §4). Dipakai `components/ui/accordion.tsx` yang
 * hanya menambah `className` konsumen ke kelas dasar, tanpa perlu resolusi
 * konflik utilitas (`tailwind-merge`).
 */
export function cn(...inputs: Array<string | false | null | undefined>): string {
    return inputs.filter(Boolean).join(' ');
}

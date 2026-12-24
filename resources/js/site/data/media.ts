// Foto fixture T-024 di assets/photos/<key>.(webp|jpg|png) — sumber sama dengan
// yang sudah di-seed ke media library (T-014).
//
// Catatan scoping T-025 (lihat Implementasi_Plan.md §6): berkas ini TETAP
// memakai bundel statis untuk pass ini. TASKS.md tidak mencantumkan berkas
// ini maupun migrasi aset di daftar file T-025, dan kriteria terima T-025
// tidak menguji foto — hanya visibilitas konten & cache. Memindahkan puluhan
// kunci foto ke rekaman media library sungguhan (upload + asosiasi model+
// collection per foto) adalah pekerjaan terpisah yang cukup besar untuk
// task tersendiri, bukan bagian T-025. Komentar sebelumnya ("T-025 mengganti
// sumber foto...") keliru menjanjikan ini di T-025; dikoreksi di sini.
// Komponen (`Photo.tsx`) tidak berubah bila nanti migrasi ini dikerjakan,
// karena kunci yang dipakai tetap sama.
const files = import.meta.glob('../assets/photos/*.{webp,jpg,jpeg,png,svg}', {
    eager: true,
    query: '?url',
    import: 'default',
}) as Record<string, string>;

export const media: Record<string, string> = Object.fromEntries(
    Object.entries(files).map(([path, url]) => [path.split('/').pop()!.replace(/\.\w+$/, ''), url]),
);

export const hasMedia = (key: string) => key in media;

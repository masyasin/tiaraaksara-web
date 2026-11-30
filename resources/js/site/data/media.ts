// Foto fixture T-024 di assets/photos/<key>.(webp|jpg|png) — sumber sama dengan
// yang sudah di-seed ke media library (T-014). T-025 mengganti sumber foto
// dengan URL media library asli; kunci yang sama tetap dipakai komponen.
const files = import.meta.glob('../assets/photos/*.{webp,jpg,jpeg,png,svg}', {
    eager: true,
    query: '?url',
    import: 'default',
}) as Record<string, string>;

export const media: Record<string, string> = Object.fromEntries(
    Object.entries(files).map(([path, url]) => [path.split('/').pop()!.replace(/\.\w+$/, ''), url]),
);

export const hasMedia = (key: string) => key in media;

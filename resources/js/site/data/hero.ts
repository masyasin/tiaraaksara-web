/**
 * Slide hero portal. Bentuknya mengikuti blok konten `hero` (04 §5.2: judul,
 * kalimat, foto) yang sudah bisa diedit di admin; T-025 tinggal mengisinya dari
 * database. Teks slide 2 dan 3 sama dengan isi `PrototypeData::portalBlocks()`;
 * slide 1 mempertahankan judul utama portal.
 */
export type HeroSlideData = {
    title: string;
    body: string;
    photo: string;
    alt: string;
    position?: string;
    /** Tombol kedua: menggulir ke seksi yang berkaitan dengan slide. */
    cta: { label: string; target: string };
};

export const heroSlides: readonly HeroSlideData[] = [
    {
        title: 'Mahkota ilmu untuk generasi berakhlak mulia.',
        body: 'Sekolah Islam ramah anak di Kota Tangerang. Dari TKQ hingga pesantren, dalam satu yayasan sejak 1997.',
        photo: 'hero-1',
        alt: 'Siswi Tiara Aksara dalam upacara bendera',
        position: '50% 30%',
        cta: { label: 'Lihat enam jenjang', target: 'jenjang' },
    },
    {
        title: 'Belajar dengan adab dan prestasi',
        body: 'Kurikulum nasional terbaru yang terpadu dengan nilai Islam dan tahfidz.',
        photo: 'hero-2',
        alt: 'Siswa TKIT bermain bersama guru',
        cta: { label: 'Lihat kegiatan siswa', target: 'kehidupan' },
    },
    {
        title: 'Satu keluarga, enam jenjang',
        body: 'TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren Tiara Aksara.',
        photo: 'hero-3',
        alt: 'Siswa SDIT membaca bersama',
        cta: { label: 'Tentang yayasan', target: 'tentang' },
    },
];

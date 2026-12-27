/**
 * Bentuk data halaman situs publik (CLAUDE §5). T-024 mengisinya dari
 * fixture statis (`resources/js/site/data/`) — sumber yang sama dengan
 * `data/prototype.json` yang sudah di-seed ke DB (T-014). T-025 mengganti
 * sumbernya dengan `window.__PAGE_DATA__` dari `PageDataService` tanpa
 * mengubah komponen, karena bentuk tipe ini tetap sama.
 */

/** Status SPMB unit (07 §4) — menentukan label & tujuan tombol Daftar. */
export type SpmbStatus = 'open' | 'soon' | 'closed';

export type SpmbInfo = {
    status: SpmbStatus;
    /** Label periode, mis. "SPMB 2027/2028". */
    periodLabel: string;
    /** Tanggal dibuka, dipakai saat status "soon". */
    opensOn?: string;
};

export type Theme = {
    paper: string;
    ink: string;
    brand: string;
    deep: string;
    accent: string;
    soft: string;
    /** Varian tema gelap (07 §2.3) — dibaca lewat `.dark { --brand: var(--brand-dark) }` di site.css. */
    brandDark: string;
    softDark: string;
    /** Teks kecil/tombol TKIT memakai ini, bukan `brand`, agar kontras ≥ 4,5:1 (07 §2.3). */
    accentText?: string;
    /** Pesantren: hero malam. */
    night?: boolean;
};

export type UnitId = 'tkq' | 'tkit' | 'sdit' | 'smpit' | 'smkit' | 'pesantren';
export type SceneVariant = UnitId | 'portal';

export type UnitFact = { k: string; v: string };
export type UnitPillar = { t: string; d: string };
export type UnitProgram = { t: string; d: string; tags?: string[] };
export type UnitDayItem = { time: string; t: string };
export type UnitFaq = { q: string; a: string };

export type Unit = {
    id: UnitId;
    /** Segmen alamatnya di domain utama, mis. `sd` (03 ADR-009). */
    path: string;
    /** Bernaung di yayasan lain: halamannya ada di sini, tetapi tidak dihitung sebagai jenjang. */
    affiliated?: boolean;
    short: string;
    name: string;
    full: string;
    arabic: string;
    age: string;
    tagline: string;
    intro: string;
    facts: UnitFact[];
    pillars: UnitPillar[];
    programTitle: string;
    programs: UnitProgram[];
    dayTitle: string;
    day: UnitDayItem[];
    facilities: string[];
    faq: UnitFaq[];
    theme: Theme;
    spmb: SpmbInfo;
    /** Nomor panitia jenjang (`62…`); kosong = nomor yayasan (04 `units.whatsapp_e164`). */
    whatsapp?: string;
    whatsappLabel?: string;
    images: UnitImages;
    sections: Sections;
};

export type Testimonial = { name: string; role: string; units: UnitId[]; summary: string };

/** Foto dari media library (05 §2.1); `src` relatif akar, `srcset` semua lebar konversi. */
export type ResponsiveImage = { src: string; srcset: string; width: number; height: number; alt: string; lqip: string | null };

/** `imageMobile` = versi tegak untuk ponsel (05 §2.1); dipakai hanya bila semua slide memilikinya. */
export type HeroSlide = { title: string; body: string; image: ResponsiveImage | null; imageMobile: ResponsiveImage | null; link: { url: string; label: string } | null };

/** Kunci blok `section` (`SectionKey` di PHP). */
export type SectionKey =
    | 'identitas' | 'angka' | 'jenjang' | 'lembaga-terkait' | 'kepala-sekolah' | 'sambutan' | 'sambutan-ketua' | 'alasan' | 'kurikulum' | 'fasilitas' | 'prestasi'
    | 'galeri' | 'video' | 'testimoni' | 'berita' | 'agenda' | 'alumni-ptn' | 'mitra-industri' | 'mitra-strategis' | 'faq'
    | 'ambulans' | 'spmb' | 'footer' | 'keseharian';

/** `hidden` = blok masih draf: seksinya disembunyikan. */
export type Section = { title: string; lead: string; image: ResponsiveImage | null; hidden: boolean; link?: string; linkLabel?: string };
export type Sections = Partial<Record<SectionKey, Section>>;

/** `units` kosong = staf yayasan. */
export type Person = { name: string; position: string; units: UnitId[]; image: ResponsiveImage | null };

export type Achievement = { title: string; description: string; level: string; year: number | null; unit: UnitId | null; image: ResponsiveImage | null };
export type EventItem = { title: string; description: string; dateLabel: string; location: string; unit: UnitId | null; image: ResponsiveImage | null };
export type GalleryPhoto = { image: ResponsiveImage; album: string; title: string };
export type DownloadItem = { title: string; period: string; url: string; unit: UnitId | null };
export type Partner = { name: string; image: ResponsiveImage | null; url: string };
export type PartnerGroup = 'ptn' | 'industri' | 'strategis';
export type Video = { id: string; title: string; image: ResponsiveImage | null };

export type FacilityCard = { slug: string; name: string; description: string; units: UnitId[]; image: ResponsiveImage | null };
export type AlbumCard = { slug: string; title: string; category: string; dateLabel: string; unit: UnitId | null };
export type TextPage = { slug: string; title: string; lead: string; html: string; image: ResponsiveImage | null };

/** Data khusus halaman selain beranda dan berita (`SubPageDataService`). */
export type SubPage =
    | ({ view: 'text' } & TextPage)
    | ({ view: 'profile'; staff: Person[] } & TextPage)
    | { view: 'facilities'; items: FacilityCard[] }
    | ({ view: 'facility'; gallery: ResponsiveImage[] } & FacilityCard)
    | { view: 'achievements'; items: Achievement[] }
    | { view: 'albums'; items: (AlbumCard & { cover: ResponsiveImage; count: number })[] }
    | ({ view: 'album'; description: string; photos: ResponsiveImage[] } & AlbumCard)
    | { view: 'events'; upcoming: EventItem[]; past: EventItem[] }
    | { view: 'downloads'; items: DownloadItem[] }
    | UnitExtra;

/** Tambahan halaman jenjang (rancangan §5.3). */
export type UnitExtra = {
    view: 'unit';
    unit: UnitId;
    greeting: string;
    vision: string;
    missions: string[];
    graduateProfile: string[];
    subjects: string[];
    extracurriculars: { name: string; type: string }[];
    head: Person | null;
    staff: Person[];
    achievements: Achievement[];
    gallery: GalleryPhoto[];
};

export type PortalProgram = { t: string; items: string[]; image: ResponsiveImage | null };

export type PortalFacility = { name: string; image: ResponsiveImage | null };

/** `unit: null` = berita yayasan. */
export type NewsTeaser = { slug: string; unit: UnitId | null; t: string; d: string; image: ResponsiveImage | null };

/** Kartu berita pada daftar & berita terkait (05 §2); `publishedAt` ISO 8601 WIB. */
export type NewsCard = {
    slug: string;
    title: string;
    excerpt: string;
    unit: UnitId | null;
    publishedAt: string;
    dateLabel: string;
    image: ResponsiveImage | null;
};

/** `html` sudah disanitasi server (SEC-009); hanya dirender lewat `SafeHtml`. */
export type NewsArticle = NewsCard & { units: UnitId[]; html: string };

/** Data khusus `/berita` dan `/berita/{slug}` (FR-004). */
export type NewsPage =
    | { view: 'index'; posts: NewsCard[]; meta: { page: number; lastPage: number; total: number }; filter: { unit: UnitId | null } }
    | { view: 'show'; post: NewsArticle; related: NewsCard[]; latest: NewsCard[] };

export type Ambulance = { enabled: boolean; phone: string; phoneLabel: string; text: string };

export type UnitImages = { model: ResponsiveImage | null; hero2: ResponsiveImage | null; hero3: ResponsiveImage | null };

export type Contact = {
    yayasan: string;
    address: string;
    phone: string;
    whatsapp: string;
    whatsappLabel: string;
    email: string;
    hours: string;
    brochure: string;
    maps: string;
    socials: { label: string; href: string }[];
    /** Alamat aplikasi Tiara Aksara Mobile: Google Play dan App Store. Kosong = tidak ditampilkan. */
    appUrl: string;
    appIosUrl: string;
};

/** Jendela tampil, tanggal WIB `YYYY-MM-DD`; kosong = tanpa batas. */
export type Schedule = { startsOn: string; endsOn: string };

/** Popup pengumuman; `version` berubah bila isinya berubah. */
export type Popup = Schedule & {
    title: string;
    text: string;
    link: { label: string; href: string } | null;
    image: ResponsiveImage | null;
    version: string;
};

export type TickerItem = Schedule & { text: string; href: string };

export type SiteData = {
    /** Terurut dari tanggal mulai terbaru; situs menampilkan yang pertama berlaku. */
    popups: Popup[];
    ticker: TickerItem[];
    rootDomain: string;
    contact: Contact;
    portalTheme: Theme;
    stats: { value: number; suffix: string; label: string }[];
    reasons: { t: string; d: string }[];
    programs: PortalProgram[];
    heroSlides: HeroSlide[];
    /** Fasilitas terbit yang diunggulkan. */
    facilities: PortalFacility[];
    spmbSteps: string[];
    ambulance: Ambulance;
    testimonials: Testimonial[];
    news: NewsTeaser[];
    /** FAQ umum portal (unit_id NULL pada tabel `faqs`, 04 §5.4) — 05 §2.1. */
    faqs: UnitFaq[];
    /** Teks seksi beranda dan halaman bersama; kosong = tampilkan isinya tanpa judul. */
    sections: Sections;
    ribbon: string[];
    curriculum: { t: string; d: string }[];
    videos: Video[];
    partners: Record<PartnerGroup, Partner[]>;
    leaders: Person[];
    chairman: Person | null;
    /** Foto tambahan di seksi "Tentang", di bawah foto utamanya (paling banyak dua). */
    sambutanPhotos: ResponsiveImage[];
    achievements: Achievement[];
    gallery: GalleryPhoto[];
    events: EventItem[];
    downloads: DownloadItem[];
    /** Halaman teks terbit. */
    pages: { slug: string; title: string }[];
    /** Menu yang tujuannya punya isi. */
    nav: { profil: boolean; fasilitas: boolean; galeri: boolean };
};

/** Payload lengkap satu kunjungan halaman — apa yang disuntik lewat `window.__PAGE_DATA__` di T-025. */
export type PageData = {
    site: SiteData;
    units: Unit[];
    /** Hanya ada di halaman berita. */
    newsPage?: NewsPage;
    /** Ada di halaman konten dan halaman jenjang. */
    page?: SubPage;
    /** Pratinjau revisi yang belum terbit (FR-023). */
    preview?: boolean;
};

declare global {
    interface Window {
        /** Disuntik `resources/views/site.blade.php` di T-025; T-024 jatuh ke fixture bila kosong. */
        __PAGE_DATA__?: PageData;
    }
}

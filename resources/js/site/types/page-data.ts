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
    gold: string;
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
};

export type Testimonial = { name: string; role: string; units: UnitId[]; summary: string };

export type NewsTeaser = { unit: UnitId; t: string; d: string };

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
};

export type SiteData = {
    rootDomain: string;
    contact: Contact;
    portalTheme: Theme;
    stats: { value: number; suffix: string; label: string }[];
    reasons: { t: string; d: string }[];
    programs: { t: string; items: string[] }[];
    testimonials: Testimonial[];
    news: NewsTeaser[];
    /** FAQ umum portal (unit_id NULL pada tabel `faqs`, 04 §5.4) — 05 §2.1. */
    faqs: UnitFaq[];
};

/** Payload lengkap satu kunjungan halaman — apa yang disuntik lewat `window.__PAGE_DATA__` di T-025. */
export type PageData = {
    site: SiteData;
    units: Unit[];
};

declare global {
    interface Window {
        /** Disuntik `resources/views/site.blade.php` di T-025; T-024 jatuh ke fixture bila kosong. */
        __PAGE_DATA__?: PageData;
    }
}

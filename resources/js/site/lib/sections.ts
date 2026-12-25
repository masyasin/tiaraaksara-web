import type { Section, SectionKey, Sections } from '@/types/page-data';

const EMPTY: Section = { title: '', lead: '', image: null, hidden: false };

/**
 * Teks satu seksi. `null` = seksinya disembunyikan dari admin (blok draf).
 * Blok yang belum ada: isi seksi tetap tampil, tanpa judul.
 */
export const sectionOf = (sections: Sections, key: SectionKey): Section | null => {
    const section = sections[key];
    if (!section) return EMPTY;

    return section.hidden ? null : section;
};

/** Paragraf dipisah baris kosong. */
export const paragraphs = (text: string): string[] => text.split(/\n\s*\n/).map((p) => p.trim()).filter(Boolean);

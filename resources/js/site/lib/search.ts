/**
 * Pencarian situs di sisi peramban: indeks disusun dari data halaman yang
 * sudah termuat (`window.__PAGE_DATA__`), jadi tanpa rute server dan tanpa
 * menambah beban shared hosting. Yang bisa ditemukan hanya yang ada di data
 * itu — berita, misalnya, baru tiga yang terbaru (sisanya lewat "Kabar Sekolah"
 * yang membuka daftar berita).
 */
import { SPMB_PATH } from '@/data/spmb';
import { judul } from '@/lib/judul';
import { sitePages } from '@/lib/pages';
import { hrefFor } from '@/lib/routing';
import type { PageData } from '@/types/page-data';

/** Urutan di sini = urutan kelompok pada hasil. */
export const SEARCH_GROUPS = ['Jenjang', 'Lembaga Terkait', 'Halaman','Program', 'Fasilitas', 'Berita', 'Tanya Jawab'] as const;

export type SearchGroup = (typeof SEARCH_GROUPS)[number];

export type SearchItem = { id: string; group: SearchGroup; title: string; hint: string; href: string; text: string };

const LIMIT = 20;

/** Huruf kecil tanpa aksen, petik, dan tanda baca: "Al-Qur'an" menjadi "al quran". */
const rapikan = (s: string): string =>
    s.normalize('NFD').replace(/[\p{M}'’`]/gu, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();

export function buildIndex({ site, units }: PageData): SearchItem[] {
    const portal = hrefFor('portal');
    const items: SearchItem[] = [];
    const add = (group: SearchGroup, title: string, href: string, hint = '', text = '') => {
        items.push({ id: `${group}-${items.length}`, group, title, hint, href, text });
    };

    for (const u of units) {
        add(u.affiliated ? 'Lembaga Terkait' : 'Jenjang', u.name, hrefFor(u.id), u.age,[u.full, u.tagline, u.intro, ...u.facilities].join(' '));
    }

    add('Halaman', 'Profil Yayasan', site.nav.profil ? `${portal}profil` : `${portal}#tentang`, '', `tentang sejarah ${site.reasons.map((r) => r.t).join(' ')}`);
    add('Halaman', 'Informasi SPMB', `${portal}${SPMB_PATH.slice(1)}`, '', `pendaftaran daftar ppdb murid siswa baru alur biaya brosur ${site.spmbSteps.join(' ')}`);
    // Halaman domain utama yang punya isi; "Profil" dan "Berita" sudah punya butir sendiri.
    for (const page of sitePages(site).filter((p) => p.id !== 'profil' && p.id !== 'berita')) {
        add('Halaman', page.id === 'fasilitas' ? 'Semua Fasilitas' : page.label, `${portal}${page.path.slice(1)}`);
    }
    if (site.programs.length > 0) add('Halaman', 'Kegiatan Siswa', `${portal}#kehidupan`, '', 'ekstrakurikuler kehidupan sekolah');
    if (site.facilities.length > 0) add('Halaman', 'Fasilitas', `${portal}#fasilitas`, '', 'sarana gedung ruang');
    if (site.news.length > 0) add('Halaman', 'Kabar Sekolah', `${portal}berita`, '', 'berita pengumuman');
    if (site.faqs.length > 0) add('Halaman', 'Tanya Jawab', `${portal}#faq`, '', 'faq pertanyaan');
    const { address, phone, whatsappLabel, email, hours } = site.contact;
    add('Halaman', 'Kontak dan Alamat', `${portal}#kontak`, '', ['hubungi telepon whatsapp surel peta', address, phone, whatsappLabel, email, hours].join(' '));

    for (const u of units) {
        for (const p of u.programs) add('Program', judul(p.t), `${hrefFor(u.id)}#program`, u.short, [p.d, ...(p.tags ?? [])].join(' '));
        for (const p of u.pillars) add('Program', judul(p.t), `${hrefFor(u.id)}#profil`, u.short, p.d);
    }
    for (const p of site.programs) add('Program', judul(p.t), `${portal}#kehidupan`, 'Semua jenjang', p.items.join(' '));

    for (const f of site.facilities) add('Fasilitas', judul(f.name), `${portal}#fasilitas`);

    for (const n of site.news) {
        add('Berita', judul(n.t), `${portal}berita/${n.slug}`, units.find((u) => u.id === n.unit)?.short ?? 'Yayasan', n.d);
    }

    for (const f of site.faqs) add('Tanya Jawab', f.q, `${portal}#faq`, 'Umum', f.a);
    for (const u of units) {
        for (const f of u.faq) add('Tanya Jawab', f.q, `${hrefFor(u.id)}#faq`, u.short, f.a);
    }

    return items;
}

/** Semua kata harus ada; yang cocok di judul didahulukan. Kueri kosong: pintu-pintu utama. */
export function search(index: SearchItem[], query: string): SearchItem[] {
    const words = rapikan(query).split(' ').filter(Boolean);
    if (words.length === 0) return index.filter((item) => item.group === 'Jenjang' || item.group === 'Lembaga Terkait' || item.group === 'Halaman');

    const has = (text: string) => {
        const plain = rapikan(text);
        const joined = plain.replaceAll(' ', '');

        return words.every((w) => plain.includes(w) || joined.includes(w));
    };
    const rank = (item: SearchItem) => (has(item.title) ? 0 : SEARCH_GROUPS.length) + SEARCH_GROUPS.indexOf(item.group);

    return index
        .filter((item) => has(`${item.title} ${item.hint} ${item.text}`))
        .sort((a, b) => rank(a) - rank(b))
        .slice(0, LIMIT);
}

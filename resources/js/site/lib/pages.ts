/**
 * Halaman domain utama yang punya isi (rancangan §5.2). Satu sumber untuk menu,
 * footer, pencarian, dan tombol brosur: halaman kosong tidak pernah ditawarkan.
 */
import { site } from '@/data/site';
import { unitById } from '@/data/units';
import { hrefFor, type View } from '@/lib/routing';
import { sectionOf } from '@/lib/sections';
import type { SectionKey, SiteData, Unit, UnitId } from '@/types/page-data';

export type NavItem = { id: string; label: string; href?: string };

export type SitePage = { id: string; label: string; path: string };

/** Halaman bawaan beralamat pendek (`SubPageDataService::SYSTEM_PAGES`). */
const SYSTEM = new Set(['profil', 'kurikulum', 'ambulans']);

export const hasPage = (slug: string, data: SiteData = site): boolean => data.pages.some((p) => p.slug === slug);

/** Alamat halaman domain utama dari host mana pun. */
export const portalPath = (view: View, path: string): string => (view === 'portal' ? path : `${hrefFor('portal')}${path.replace(/^\//, '')}`);

export const sitePages = (data: SiteData = site): SitePage[] => {
    const page = (id: string, label: string, path: string, show: boolean): SitePage[] => (show ? [{ id, label, path }] : []);

    return [
        ...page('profil', 'Profil', '/profil', data.nav.profil),
        ...page('kurikulum', 'Kurikulum', '/kurikulum', hasPage('kurikulum', data)),
        ...page('fasilitas', 'Fasilitas', '/fasilitas', data.nav.fasilitas),
        ...page('prestasi', 'Prestasi', '/prestasi', data.achievements.length > 0),
        ...page('galeri', 'Galeri', '/galeri', data.nav.galeri),
        ...page('berita', 'Berita', '/berita', data.news.length > 0),
        ...page('agenda', 'Agenda', '/agenda', data.events.length > 0),
        ...page('unduhan', 'Unduhan', '/unduhan', data.downloads.length > 0),
        ...page('ambulans', 'Ambulans Gratis', '/ambulans', hasPage('ambulans', data)),
        ...data.pages.filter((p) => !SYSTEM.has(p.slug)).map((p) => ({ id: `halaman-${p.slug}`, label: p.title, path: `/halaman/${p.slug}` })),
    ];
};

/** Menu header pada halaman konten portal: semuanya tautan (rancangan §5.1). */
export const contentNav = (): NavItem[] => {
    const items: (NavItem | null)[] = [
        { id: 'tentang', label: 'Profil', href: site.nav.profil ? '/profil' : '/#tentang' },
        { id: 'jenjang', label: 'Jenjang', href: '/#jenjang' },
        site.nav.fasilitas ? { id: 'fasilitas', label: 'Fasilitas', href: '/fasilitas' } : null,
        site.nav.galeri ? { id: 'kehidupan', label: 'Kegiatan', href: '/galeri' }
            : site.programs.length > 0 ? { id: 'kehidupan', label: 'Kegiatan', href: '/#kehidupan' } : null,
        site.news.length > 0 ? { id: 'berita', label: 'Berita', href: '/berita' } : null,
    ];

    return items.filter((item): item is NavItem => item !== null);
};

/** Menu beranda jenjang: hanya ke seksi yang tampil. */
export const unitNav = (u: Unit): NavItem[] => {
    const shown = (key: SectionKey) => sectionOf(u.sections, key) !== null;
    const items: (NavItem | null)[] = [
        shown('alasan') && u.pillars.length > 0 ? { id: 'profil', label: 'Profil' } : null,
        shown('kurikulum') && u.programs.length > 0 ? { id: 'program', label: 'Program' } : null,
        shown('keseharian') && u.day.length > 0 ? { id: 'keseharian', label: 'Keseharian' } : null,
        shown('faq') && u.faq.length > 0 ? { id: 'faq', label: 'Tanya Jawab' } : null,
        shown('spmb') ? { id: 'spmb', label: 'Pendaftaran' } : null,
    ];

    return items.filter((item): item is NavItem => item !== null);
};

/** Menu header halaman berita: menu portal, atau menu jenjang yang menuju bagian berandanya. */
export const newsNav = (view: View): NavItem[] => {
    const u = view === 'portal' ? undefined : unitById[view];
    if (!u) return contentNav();

    // "Pendaftaran" sudah punya tombol sendiri di header.
    const sections = unitNav(u).filter((item) => item.id !== 'spmb').map((item) => ({ ...item, href: `/#${item.id}` }));

    return [{ id: 'beranda', label: 'Beranda', href: hrefFor(view) }, ...sections, { id: 'berita', label: 'Berita', href: '/berita' }];
};

/**
 * Brosur untuk satu jenjang, atau untuk seluruh yayasan (`unit` null: semua
 * unduhan). Lebih dari satu menuju daftarnya; tanpa satu pun, tombolnya tidak
 * ditampilkan.
 */
export const brochure = (unit: UnitId | null, view: View): { href: string; external: boolean } | null => {
    const own = unit ? site.downloads.filter((d) => d.unit === unit) : site.downloads;
    const found = own.length > 0 ? own : site.downloads.filter((d) => d.unit === null);
    const [only, ...rest] = found.length > 0 ? found : site.downloads;

    if (!only) return null;

    return rest.length === 0 ? { href: only.url, external: true } : { href: portalPath(view, '/unduhan'), external: false };
};

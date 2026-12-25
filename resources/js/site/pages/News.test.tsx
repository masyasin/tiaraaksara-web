import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import App from '@/App';
import { SafeHtml } from '@/components/SafeHtml';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { judul } from '@/lib/judul';
import { newsPath } from '@/lib/news';
import { responsiveImage, restoreData } from '@/test/data';
import type { NewsArticle, NewsCard, NewsPage, PageData } from '@/types/page-data';
import { NewsIndex } from './NewsIndex';
import { NewsShow } from './NewsShow';
import { UnitPage } from './UnitPage';

afterEach(() => {
    restoreData();
    delete window.__PAGE_DATA__;
});

const card = (slug: string, patch: Partial<NewsCard> = {}): NewsCard => ({
    slug,
    title: `kabar ${slug.replace(/-/g, ' ')}`,
    excerpt: `Ringkasan ${slug}.`,
    unit: null,
    publishedAt: '2026-12-25T08:00:00+07:00',
    dateLabel: '25 Desember 2026',
    image: null,
    ...patch,
});

const index = (patch: Partial<Extract<NewsPage, { view: 'index' }>> = {}): Extract<NewsPage, { view: 'index' }> => ({
    view: 'index',
    posts: [card('satu', { unit: 'sdit', image: responsiveImage('sampul') }), card('dua')],
    meta: { page: 1, lastPage: 1, total: 2 },
    filter: { unit: null },
    ...patch,
});

const article: NewsArticle = { ...card('lomba-sains', { unit: 'sdit' }), units: ['sdit', 'tkit'], html: '<p>Isi <strong>lomba</strong>.</p><ul><li>Satu</li></ul>' };

const hrefs = (root: HTMLElement) => within(root).queryAllByRole('link').map((a) => a.getAttribute('href'));
const main = () => screen.getByRole('main');

/** Judul yang belum huruf besar-kecil (07 §7). */
const belumSesuai = () =>
    Array.from(main().querySelectorAll('h1, h2, h3'), (h) => h.querySelector('.sr-only')?.textContent ?? h.textContent ?? '').filter((teks) => teks !== judul(teks));

describe('alamat berita', () => {
    it('berupa segmen, halaman pertama tanpa nomor', () => {
        expect(newsPath(null, 1)).toBe('/berita');
        expect(newsPath(null, 3)).toBe('/berita/halaman/3');
        expect(newsPath('sdit', 1)).toBe('/berita/unit/sdit');
        expect(newsPath('sdit', 2)).toBe('/berita/unit/sdit/halaman/2');
    });
});

describe('SafeHtml', () => {
    it('merender HTML yang sudah disanitasi server', () => {
        render(<SafeHtml html="<h2>Judul</h2><p>Isi <em>miring</em></p>" />);

        expect(screen.getByRole('heading', { level: 2 })).toHaveTextContent('Judul');
        expect(screen.getByText('miring').tagName).toBe('EM');
    });
});

describe('Daftar berita', () => {
    it('kartu menuju halaman detail, dengan tanggal, label jenjang, dan judul besar-kecil', () => {
        render(<NewsIndex view="portal" data={index()} />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Berita');
        const satu = screen.getByRole('link', { name: /Kabar Satu/ });
        expect(satu).toHaveAttribute('href', '/berita/satu');
        expect(satu).toHaveTextContent('SDIT Tiara Aksara');
        expect(satu).toHaveTextContent('25 Desember 2026');
        expect(within(satu).getByRole('img', { name: 'Alt sampul' })).toHaveAttribute('srcset', responsiveImage('sampul').srcset);
        expect(screen.getByRole('link', { name: /Kabar Dua/ })).toHaveTextContent('Yayasan');
        expect(belumSesuai()).toEqual([]);
    });

    it('portal: chip saringan per jenjang, yang aktif ditandai', () => {
        render(<NewsIndex view="portal" data={index({ filter: { unit: 'sdit' } })} />);

        const chips = screen.getByRole('navigation', { name: 'Saring berita per jenjang' });
        expect(hrefs(chips)).toEqual(['/berita', ...units.map((u) => `/berita/unit/${u.id}`)]);
        expect(within(chips).getByRole('link', { name: 'SDIT' })).toHaveAttribute('aria-current', 'page');
        expect(within(chips).getByRole('link', { name: 'Semua' })).not.toHaveAttribute('aria-current');
    });

    it('subdomain jenjang: tanpa chip, ada jalan ke berita semua jenjang', () => {
        render(<NewsIndex view="sdit" data={index({ filter: { unit: 'sdit' } })} />);

        expect(screen.queryByRole('navigation', { name: 'Saring berita per jenjang' })).not.toBeInTheDocument();
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Berita SDIT');
        expect(screen.getByRole('link', { name: 'Lihat berita semua jenjang' }).getAttribute('href')).toMatch(/\/berita$/);
        // "Beranda" ada di menu atas dan di menu ponsel; keduanya ke beranda jenjang ini.
        for (const home of screen.getAllByRole('link', { name: 'Beranda' })) {
            expect(home.getAttribute('href')).toMatch(/\/\/sdit\./);
        }
    });

    it('paginasi mempertahankan saringan', () => {
        render(<NewsIndex view="portal" data={index({ filter: { unit: 'sdit' }, meta: { page: 2, lastPage: 3, total: 30 } })} />);

        const pages = screen.getByRole('navigation', { name: 'Halaman berita' });
        expect(within(pages).getByRole('link', { name: /Lebih baru/ })).toHaveAttribute('href', '/berita/unit/sdit');
        expect(within(pages).getByRole('link', { name: /Lebih lama/ })).toHaveAttribute('href', '/berita/unit/sdit/halaman/3');
        expect(pages).toHaveTextContent('Halaman 2 dari 3');
    });

    it('satu halaman saja: tanpa paginasi', () => {
        render(<NewsIndex view="portal" data={index()} />);

        expect(screen.queryByRole('navigation', { name: 'Halaman berita' })).not.toBeInTheDocument();
    });

    it('kosong: pesan 07 §8.3 dengan jalan ke semua unit', () => {
        render(<NewsIndex view="portal" data={index({ posts: [], filter: { unit: 'tkq' }, meta: { page: 1, lastPage: 1, total: 0 } })} />);

        expect(main()).toHaveTextContent('Belum ada berita untuk unit ini.');
        expect(screen.getByRole('link', { name: 'Lihat berita semua unit' })).toHaveAttribute('href', '/berita');
    });

    it('kosong tanpa saringan', () => {
        render(<NewsIndex view="portal" data={index({ posts: [], meta: { page: 1, lastPage: 1, total: 0 } })} />);

        expect(main()).toHaveTextContent('Belum ada berita.');
    });
});

describe('Detail berita', () => {
    it('judul, tanggal, jenjang, isi, dan berita terkait', () => {
        render(<NewsShow view="portal" post={article} related={[card('lain')]} latest={[]} />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Kabar Lomba Sains');
        expect(screen.getByText('25 Desember 2026', { selector: 'article time' })).toHaveAttribute('datetime', article.publishedAt);
        const tags = within(screen.getByRole('list', { name: 'Jenjang terkait' })).getAllByRole('link');
        expect(tags.map((a) => a.textContent)).toEqual(['SDIT', 'TKIT']);
        expect(tags[0]).toHaveAttribute('href', '/berita/unit/sdit');
        expect(screen.getByText('lomba').tagName).toBe('STRONG');
        expect(screen.getByRole('link', { name: /Kabar Lain/ })).toHaveAttribute('href', '/berita/lain');
        expect(screen.getByRole('link', { name: 'Semua berita' })).toHaveAttribute('href', '/berita');
    });

    it('tanpa berita terkait: seksinya hilang', () => {
        render(<NewsShow view="portal" post={article} related={[]} latest={[]} />);

        expect(screen.queryByRole('heading', { name: 'Berita Lainnya' })).not.toBeInTheDocument();
    });

    it('berita terbaru ada di samping, berita lainnya di bawah', () => {
        render(<NewsShow view="portal" post={article} latest={[card('baru-a'), card('baru-b')]} related={[card('lain')]} />);

        const aside = screen.getByRole('complementary', { name: 'Berita Terbaru' });
        expect(hrefs(aside)).toEqual(['/berita/baru-a', '/berita/baru-b']);
        expect(within(aside).getByRole('link', { name: /Kabar Baru A/ })).toHaveTextContent('25 Desember 2026');
        expect(screen.getByRole('heading', { name: 'Berita Lainnya' })).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Kabar Lain/ })).toHaveAttribute('href', '/berita/lain');
    });

    it('tanpa berita terbaru: kolom sampingnya hilang', () => {
        render(<NewsShow view="portal" post={article} related={[]} latest={[]} />);

        expect(screen.queryByRole('complementary')).not.toBeInTheDocument();
    });
});

describe('Menu atas di halaman berita', () => {
    const nav = () => document.querySelector<HTMLElement>('header nav')!;

    it('portal: menu situs tampil, "Berita" ditandai, dan ada tombol menu untuk ponsel', () => {
        render(<NewsShow view="portal" post={article} related={[]} latest={[]} />);

        expect(hrefs(nav())).toEqual(expect.arrayContaining(['/#jenjang', '/berita']));
        expect(within(nav()).getByRole('link', { name: 'Berita' })).toHaveAttribute('aria-current', 'page');
        expect(screen.getByRole('button', { name: 'Buka menu' })).toBeInTheDocument();
    });

    it('subdomain jenjang: menunya menuju bagian halaman jenjang itu', () => {
        render(<NewsIndex view="sdit" data={index({ filter: { unit: 'sdit' } })} />);

        expect(hrefs(nav())).toEqual(expect.arrayContaining(['/#profil', '/#program', '/berita']));
    });
});

describe('App — halaman berita dipilih dari data halaman', () => {
    it('daftar', () => {
        window.__PAGE_DATA__ = { site, units, newsPage: index() } satisfies PageData;
        render(<App />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Berita');
    });

    it('detail', () => {
        window.__PAGE_DATA__ = { site, units, newsPage: { view: 'show', post: article, related: [], latest: [] } } satisfies PageData;
        render(<App />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Kabar Lomba Sains');
    });
});

describe('Halaman jenjang — berita', () => {
    const sdit = () => units.find((u) => u.id === 'sdit')!;
    const teaser = (slug: string, unit: 'sdit' | 'tkit') => ({ slug, unit, t: `kabar ${slug}`, d: 'Ringkasan', image: null });

    it('menampilkan berita jenjang itu saja, menuju detail di host yang sama', () => {
        site.news = [teaser('milik-sdit', 'sdit'), teaser('milik-tkit', 'tkit')];
        render(<UnitPage u={sdit()} />);

        const section = document.getElementById('berita')!;
        expect(within(section).getByRole('heading', { level: 2 })).toHaveTextContent('Kabar SDIT');
        expect(hrefs(section)).toEqual(['/berita/milik-sdit', '/berita']);
    });

    it('tanpa berita: seksinya hilang', () => {
        site.news = [];
        render(<UnitPage u={sdit()} />);

        expect(document.getElementById('berita')).toBeNull();
    });
});

import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import App from '@/App';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { hrefFor } from '@/lib/routing';
import { SpmbPage } from './SpmbPage';

const original = units.map((u) => u.spmb.status);
const setStatus = (status: 'open' | 'soon' | 'closed') => units.forEach((u) => { u.spmb.status = status; });

afterEach(() => {
    units.forEach((u, i) => { u.spmb.status = original[i]!; });
    window.history.pushState({}, '', '/');
});

const main = () => screen.getByRole('main');
const linksTo = (container: HTMLElement, part: string) => Array.from(container.querySelectorAll(`main a[href*="${part}"]`));

describe('Halaman Informasi SPMB', () => {
    it('alamat /spmb menampilkan halaman SPMB, bukan beranda', () => {
        window.history.pushState({}, '', '/spmb');
        render(<App />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Informasi SPMB');
        expect(screen.queryByRole('region', { name: 'Sorotan Tiara Aksara' })).toBeNull();
    });

    it('semua ditutup: status "ditutup", enam jenjang, dan hanya satu tombol WhatsApp', () => {
        setStatus('closed');
        const { container } = render(<SpmbPage />);

        expect(within(main()).getByText('Pendaftaran sedang ditutup')).toBeInTheDocument();
        const list = within(main()).getByRole('list', { name: 'Status per Jenjang' });
        const items = within(list).getAllByRole('listitem');
        expect(items).toHaveLength(6);
        units.forEach((u, i) => {
            expect(items[i]).toHaveTextContent(u.name);
            expect(items[i]).toHaveTextContent('Ditutup');
        });
        expect(within(list).queryByRole('link', { name: /panitia|daftar/i })).toBeNull();
        expect(linksTo(container, 'wa.me')).toHaveLength(1);
        expect(linksTo(container, '/daftar')).toHaveLength(0);
        // Pendaftaran milik aplikasi SPMB; situs ini tidak punya formulir.
        expect(container.querySelector('form, input, textarea, select')).toBeNull();
    });

    it('sebagian dibuka: hanya jenjang yang buka punya tombol daftar', () => {
        setStatus('closed');
        // Data cadangan berbagi satu objek `spmb`; ganti objeknya agar hanya jenjang ini yang buka.
        const shared = units[2]!.spmb;
        units[2]!.spmb = { ...shared, status: 'open' };
        const { container } = render(<SpmbPage />);
        units[2]!.spmb = shared;

        expect(within(main()).getByText('Pendaftaran dibuka untuk 1 jenjang')).toBeInTheDocument();
        const daftar = linksTo(container, '/daftar');
        expect(daftar).toHaveLength(1);
        expect(daftar[0]).toHaveAttribute('href', `/daftar?unit=${units[2]!.id}&src=panel`);
    });

    it('segera: status "segera dibuka"', () => {
        setStatus('soon');
        render(<SpmbPage />);

        expect(within(main()).getByText('Pendaftaran segera dibuka')).toBeInTheDocument();
    });

    it('memuat alur, pertanyaan umum, brosur, dan jalan kembali ke beranda', () => {
        const { container } = render(<SpmbPage />);

        expect(within(main()).getByRole('list', { name: 'Alur Pendaftaran' }).children).toHaveLength(4);
        expect(within(main()).getByText(site.faqs[0]!.q)).toBeInTheDocument();
        expect(linksTo(container, site.contact.brochure)).toHaveLength(1);
        expect(screen.getByRole('link', { name: 'Beranda' })).toHaveAttribute('href', hrefFor('portal'));
        // Menu jangkar beranda tidak ada di halaman ini.
        expect(screen.queryByRole('button', { name: 'Buka menu' })).toBeNull();
    });

    it('dengan brosur tiap jenjang, tombol brosur membuka daftar unduhan', () => {
        const { downloads } = site;
        site.downloads = [
            { title: 'Brosur dan biaya', period: '', url: 'https://tiaraaksara.sch.id/ppdb/', unit: null },
            { title: 'Brosur SDIT', period: '2027/2028', url: 'https://drive.google.com/sdit', unit: 'sdit' },
        ];
        render(<SpmbPage />);

        expect(within(main()).getByRole('link', { name: 'Brosur dan biaya' })).toHaveAttribute('href', '/unduhan');
        site.downloads = downloads;
    });

    it('menawarkan aplikasi pendaftaran dan panduannya bila terisi', () => {
        const { appUrl } = site.contact;
        const pages = site.pages;
        site.contact.appUrl = 'https://play.google.com/store/apps/details?id=com.ziad.tiaraaksara';
        site.pages = [{ slug: 'panduan-pendaftaran', title: 'Panduan Pendaftaran Siswa Baru' }];
        render(<SpmbPage />);

        const app = within(main()).getByRole('link', { name: /Unduh aplikasi Tiara Aksara Mobile/ });
        expect(app).toHaveAttribute('href', site.contact.appUrl);
        expect(app).toHaveAttribute('target', '_blank');
        expect(app.getAttribute('rel')).toContain('noopener');
        expect(within(main()).getByRole('link', { name: 'Panduan pendaftaran' })).toHaveAttribute('href', '/halaman/panduan-pendaftaran');

        site.contact.appUrl = appUrl;
        site.pages = pages;
    });

    it('tanpa alamat aplikasi dan panduan, tautannya tidak ada', () => {
        const pages = site.pages;
        site.pages = [];
        render(<SpmbPage />);

        expect(within(main()).queryByRole('link', { name: /Unduh aplikasi|Panduan pendaftaran/ })).toBeNull();
        site.pages = pages;
    });

    it('alur dari data; tanpa langkah, seksinya hilang', () => {
        const steps = site.spmbSteps;
        site.spmbSteps = ['Langkah satu', 'Langkah dua'];
        const { unmount } = render(<SpmbPage />);

        expect(within(main()).getByRole('list', { name: 'Alur Pendaftaran' }).children).toHaveLength(2);
        unmount();

        site.spmbSteps = [];
        render(<SpmbPage />);
        expect(within(main()).queryByRole('heading', { name: 'Alur Pendaftaran' })).toBeNull();
        site.spmbSteps = steps;
    });
});

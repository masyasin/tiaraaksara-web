import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { responsiveImage, restoreData } from '@/test/data';
import ContentPage from './ContentPage';

afterEach(restoreData);

const text = { slug: 'kurikulum', title: 'kurikulum sekolah', lead: 'Pengantar', html: '<h2>Isi</h2><p>Paragraf.</p>', image: responsiveImage('sampul') };
const person = { name: 'Bu Guru', position: 'Staf', units: [], image: null };

describe('ContentPage — halaman teks', () => {
    it('menampilkan judul huruf besar-kecil, pengantar, sampul, dan isi HTML', () => {
        render(<ContentPage page={{ view: 'text', ...text }} />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Kurikulum Sekolah');
        expect(screen.getByText('Pengantar')).toBeInTheDocument();
        expect(screen.getByRole('img', { name: 'Alt sampul' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { level: 2, name: 'Isi' })).toBeInTheDocument();
    });

    it('profil memuat guru dan staf yayasan; halaman teks lain tidak', () => {
        const { rerender } = render(<ContentPage page={{ view: 'profile', ...text, staff: [person] }} />);
        expect(screen.getByRole('heading', { name: 'Guru dan Staf Yayasan' })).toBeInTheDocument();
        expect(screen.getByText('Bu Guru')).toBeInTheDocument();

        rerender(<ContentPage page={{ view: 'text', ...text }} />);
        expect(screen.queryByRole('heading', { name: 'Guru dan Staf Yayasan' })).toBeNull();
    });

    it('profil berbagian punya daftar isi yang menuju tiap bagian, termasuk guru', () => {
        const html = '<h2>Visi</h2><p>Unggul.</p><h2>Nilai Kami</h2><h3>Mandiri</h3><p>a</p><h3>Santun</h3><p>b</p>';
        render(<ContentPage page={{ view: 'profile', ...text, html, staff: [person] }} />);

        const toc = within(screen.getByRole('navigation', { name: 'Di halaman ini' }));
        expect(toc.getAllByRole('link').map((a) => [a.textContent, a.getAttribute('href')])).toEqual([
            ['Visi', '#visi'],
            ['Nilai Kami', '#nilai-kami'],
            ['Guru dan Staf Yayasan', '#guru'],
        ]);

        const values = within(screen.getByRole('region', { name: 'Nilai Kami' }));
        expect(values.getAllByRole('listitem')).toHaveLength(2);
        expect(values.getByRole('heading', { level: 3, name: 'Mandiri' })).toBeInTheDocument();
    });

    it('profil tanpa bagian tampil apa adanya, tanpa daftar isi', () => {
        render(<ContentPage page={{ view: 'profile', ...text, html: '<p>Cerita singkat.</p>', staff: [] }} />);

        expect(screen.queryByRole('navigation', { name: 'Di halaman ini' })).toBeNull();
        expect(screen.getByText('Cerita singkat.')).toBeInTheDocument();
    });

    it('potret orang tanpa latar buram: potongan tembus pandang jadi berbayang', () => {
        const image = { ...responsiveImage('guru'), lqip: 'data:image/webp;base64,AAAA' };
        render(<ContentPage page={{ view: 'profile', ...text, staff: [{ ...person, image }] }} />);

        expect(screen.getByRole('img', { name: 'Bu Guru' }).style.backgroundImage).toBe('');
    });

    it('menu headernya berupa tautan, bukan tombol gulir', () => {
        render(<ContentPage page={{ view: 'text', ...text }} />);

        const nav = within(document.querySelector('header nav')!);
        expect(nav.getByRole('link', { name: 'Jenjang' })).toHaveAttribute('href', '/#jenjang');
        expect(nav.queryByRole('button')).toBeNull();
    });
});

describe('ContentPage — daftar', () => {
    it('fasilitas menuju halaman tiap fasilitas', () => {
        render(<ContentPage page={{ view: 'facilities', items: [{ slug: 'kolam', name: 'kolam renang', description: 'Air jernih', units: ['sdit'], image: null }] }} />);

        expect(screen.getByRole('link', { name: 'Kolam Renang' })).toHaveAttribute('href', '/fasilitas/kolam');
        expect(within(document.querySelector('main')!).getByText('SDIT')).toBeInTheDocument();
    });

    it('album menuju halamannya, dengan jumlah foto', () => {
        render(<ContentPage page={{ view: 'albums', items: [{ slug: 'wisuda', title: 'wisuda 2026', category: 'Upacara', dateLabel: '1 Juni 2026', unit: null, cover: responsiveImage('cover'), count: 12 }] }} />);

        expect(screen.getByRole('link', { name: /Wisuda 2026/ })).toHaveAttribute('href', '/galeri/wisuda');
        expect(screen.getByText('Yayasan · Upacara · 1 Juni 2026 · 12 foto')).toBeInTheDocument();
    });

    it('foto album membuka penampil, bukan tab baru', () => {
        render(<ContentPage page={{ view: 'album', slug: 'wisuda', title: 'Wisuda', category: 'Upacara', dateLabel: '', unit: null, description: '', photos: [responsiveImage('a'), responsiveImage('b')] }} />);

        const photo = screen.getByRole('img', { name: 'Alt a' }).closest('a');
        expect(photo).toHaveAttribute('aria-haspopup', 'dialog');
        expect(photo).not.toHaveAttribute('target');
        expect(screen.getByRole('link', { name: 'Semua album' })).toHaveAttribute('href', '/galeri');
    });

    it('agenda memisahkan yang mendatang dan yang lewat', () => {
        const item = { title: 'rapat wali', description: '', dateLabel: '2 Januari 2027', location: 'Aula', unit: null, image: null };
        const { rerender } = render(<ContentPage page={{ view: 'events', upcoming: [], past: [item] }} />);

        expect(screen.getByText('Belum ada agenda mendatang.')).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Sudah Lewat' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Rapat Wali' })).toBeInTheDocument();

        rerender(<ContentPage page={{ view: 'events', upcoming: [item], past: [] }} />);
        expect(screen.queryByRole('heading', { name: 'Sudah Lewat' })).toBeNull();
        expect(screen.queryByText('Belum ada agenda mendatang.')).toBeNull();
    });

    it('unduhan membuka berkas di tab baru', () => {
        render(<ContentPage page={{ view: 'downloads', items: [{ title: 'Brosur SDIT', period: '2027/2028', url: 'https://drive.google.com/x', unit: 'sdit' }] }} />);

        // Nama aksesibel memuat teks yang terlihat (WCAG 2.5.3).
        const link = screen.getByRole('link', { name: 'Buka berkas Brosur SDIT' });
        expect(link).toHaveAttribute('href', 'https://drive.google.com/x');
        expect(link).toHaveAttribute('target', '_blank');
        expect(screen.getByText('SDIT · 2027/2028')).toBeInTheDocument();
    });

    it('daftar kosong berkata apa adanya', () => {
        render(<ContentPage page={{ view: 'achievements', items: [] }} />);

        expect(screen.getByText('Belum ada prestasi yang ditampilkan.')).toBeInTheDocument();
    });

    it('footer hanya menautkan halaman yang punya isi', () => {
        site.pages = [{ slug: 'beasiswa', title: 'Beasiswa' }];
        site.achievements = [];
        site.events = [];
        render(<ContentPage page={{ view: 'events', upcoming: [], past: [] }} />);

        const footer = within(screen.getByRole('navigation', { name: 'Halaman' }));
        expect(footer.getByRole('link', { name: 'Beasiswa' })).toHaveAttribute('href', '/halaman/beasiswa');
        expect(footer.queryByRole('link', { name: 'Prestasi' })).toBeNull();
        expect(footer.queryByRole('link', { name: 'Ambulans Gratis' })).toBeNull();
    });
});

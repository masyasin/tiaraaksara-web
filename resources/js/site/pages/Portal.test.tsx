import { fireEvent, render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { responsiveImage, restoreData, setSpmb } from '@/test/data';
import { Portal } from './Portal';

afterEach(restoreData);

const section = (id: string) => document.getElementById(id);
const navButton = (name: string) => screen.queryAllByRole('button', { name });

describe('Portal — seksi testimoni', () => {
    it('tampil bila ada testimoni terbit', () => {
        render(<Portal />);

        expect(screen.getByRole('button', { name: 'Testimoni berikutnya' })).toBeInTheDocument();
    });

    // BR-004: testimoni tanpa izin tertulis tetap draft, jadi daftar terbit bisa kosong.
    it('disembunyikan seluruhnya bila belum ada yang terbit', () => {
        site.testimonials = [];

        render(<Portal />);

        expect(screen.queryByRole('button', { name: 'Testimoni berikutnya' })).not.toBeInTheDocument();
        expect(screen.queryByText('1 / 0')).not.toBeInTheDocument();
    });
});

describe('Portal — fasilitas dari data', () => {
    it('merender nama dan foto fasilitas dari data', () => {
        site.facilities = [
            { name: 'Aula serbaguna', image: responsiveImage('aula') },
            { name: 'Kebun sekolah', image: null },
        ];
        render(<Portal />);

        const gallery = within(section('fasilitas')!);
        expect(gallery.getAllByRole('figure')).toHaveLength(2);
        const img = gallery.getByRole('img', { name: 'Alt aula' });
        expect(img).toHaveAttribute('src', '/storage/1/conversions/aula-1600.webp');
        expect(img).toHaveAttribute('srcset', site.facilities[0]!.image!.srcset);
        expect(img.getAttribute('sizes')).toBeTruthy();
        expect(img).toHaveAttribute('width', '1600');
        expect(img).toHaveAttribute('height', '1200');
        expect(gallery.getByRole('img', { name: 'Kebun sekolah (foto menyusul)' })).toBeInTheDocument();
    });

    it('tanpa fasilitas unggulan: seksi dan menunya hilang', () => {
        site.facilities = [];
        render(<Portal />);

        expect(section('fasilitas')).toBeNull();
        expect(navButton('Fasilitas')).toHaveLength(0);
    });
});

describe('Portal — kegiatan dari data', () => {
    it('merender semua program beserta fotonya', () => {
        site.programs = Array.from({ length: 5 }, (_, i) => ({ t: `Kegiatan ${i + 1}`, items: ['a', 'b'], image: responsiveImage(`act-${i + 1}`) }));
        render(<Portal />);

        const activities = within(section('kehidupan')!);
        expect(activities.getAllByRole('figure')).toHaveLength(5);
        expect(activities.getByText('Kegiatan 5')).toBeInTheDocument();
        expect(activities.getByRole('img', { name: 'Alt act-5' })).toBeInTheDocument();
    });

    it('tanpa program: seksi dan menunya hilang', () => {
        site.programs = [];
        render(<Portal />);

        expect(section('kehidupan')).toBeNull();
        expect(navButton('Kegiatan')).toHaveLength(0);
    });
});

describe('Portal — berita dari data', () => {
    it('berita yayasan berlabel "Yayasan", berita jenjang memakai nama jenjangnya', () => {
        site.news = [
            { unit: null, t: 'Kabar yayasan', d: 'Ringkasan', image: responsiveImage('berita') },
            { unit: 'sdit', t: 'Kabar SDIT', d: 'Ringkasan', image: null },
        ];
        render(<Portal />);

        const news = within(section('berita')!);
        expect(news.getByRole('link', { name: /Kabar yayasan/ })).toHaveTextContent('Yayasan');
        expect(news.getByRole('link', { name: /Kabar SDIT/ })).toHaveTextContent('SDIT Tiara Aksara');
        expect(news.getByRole('img', { name: 'Alt berita' })).toHaveAttribute('srcset', site.news[0]!.image!.srcset);
        expect(news.getByRole('img', { name: 'Kabar SDIT (foto menyusul)' })).toBeInTheDocument();
    });

    it('tanpa berita: seksi dan menunya hilang', () => {
        site.news = [];
        render(<Portal />);

        expect(section('berita')).toBeNull();
        expect(navButton('Berita')).toHaveLength(0);
    });
});

describe('Portal — ambulans dari data', () => {
    const heading = () => screen.queryByRole('heading', { name: /Ambulans gratis/ });

    it('telepon dan teks tombol dari data', () => {
        site.ambulance = { enabled: true, phone: '6281111222333', phoneLabel: '0811 1122 2333', text: 'Panggil ambulans' };
        render(<Portal />);

        const link = screen.getByRole('link', { name: 'Panggil ambulans' });
        expect(link.getAttribute('href')).toMatch(/^https:\/\/wa\.me\/6281111222333\?text=/);
        expect(screen.getByText('0811 1122 2333')).toBeInTheDocument();
    });

    it('nomor lokal dari admin dibentuk ke format WhatsApp', () => {
        site.ambulance = { enabled: true, phone: '0811-1122 2333', phoneLabel: '0811-1122 2333', text: '' };
        render(<Portal />);

        const link = screen.getByRole('link', { name: 'Hubungi 0811-1122 2333' });
        expect(link.getAttribute('href')).toMatch(/^https:\/\/wa\.me\/6281111222333\?text=/);
    });

    it('dimatikan: kartu hilang', () => {
        site.ambulance = { ...site.ambulance, enabled: false };
        render(<Portal />);

        expect(heading()).toBeNull();
    });

    it('tanpa nomor: kartu hilang, bukan tautan rusak', () => {
        site.ambulance = { enabled: true, phone: '', phoneLabel: '', text: 'Panggil ambulans' };
        render(<Portal />);

        expect(heading()).toBeNull();
    });
});

describe('Portal — susunan beranda (rancangan §5.1)', () => {
    it('urutan seksi tetap', () => {
        render(<Portal />);

        const ids = ['angka', 'jenjang', 'pimpinan', 'tentang', 'alasan', 'kurikulum', 'fasilitas', 'kehidupan', 'video', 'testimoni', 'berita', 'logo', 'faq', 'spmb'];
        const found = Array.from(document.querySelectorAll('main section[id]'), (s) => s.id).filter((id) => ids.includes(id));
        expect(found).toEqual(ids);
    });

    it('menu: Profil, Jenjang, Fasilitas, Kegiatan, Berita', () => {
        render(<Portal />);

        const items = Array.from(document.querySelectorAll('header nav button'), (b) => b.textContent);
        expect(items).toEqual(['Profil', 'Jenjang', 'Fasilitas', 'Kegiatan', 'Berita']);
    });

    it('angka dari data; tanpa angka, seksinya hilang', () => {
        site.stats = [{ value: 12, suffix: '+', label: 'Angka uji' }];
        const { unmount } = render(<Portal />);
        expect(within(section('angka')!).getByText('Angka uji')).toBeInTheDocument();
        unmount();

        site.stats = [];
        render(<Portal />);
        expect(section('angka')).toBeNull();
    });

    it('enam pintu: satu tautan per jenjang ke situsnya sendiri', () => {
        render(<Portal />);

        const links = within(section('jenjang')!).getAllByRole('link');
        expect(links).toHaveLength(units.length);
        units.forEach((u, i) => expect(links[i]).toHaveTextContent(u.name));
    });

    // Sebagian nama muat satu baris dan sebagian tidak; dipatahkan sama agar sejajar.
    it('nama jenjang selalu dua baris: singkatan lalu nama yayasan', () => {
        render(<Portal />);

        const headings = within(section('jenjang')!).getAllByRole('heading', { level: 3 });
        headings.forEach((h, i) => {
            expect(Array.from(h.querySelectorAll('span'), (s) => s.textContent)).toEqual([units[i]!.short, 'Tiara Aksara']);
            expect(h).toHaveTextContent(units[i]!.name);
        });
    });

    it('jenjang tanpa foto potong memakai foto kegiatannya, bukan pintu kosong', () => {
        const last = units.length - 1;
        units[last]!.images = { model: null, hero2: responsiveImage('kegiatan'), hero3: null };
        render(<Portal />);

        const door = within(section('jenjang')!).getAllByRole('link')[last]!;
        expect(within(door).getByRole('img', { name: 'Alt kegiatan' })).toHaveClass('object-cover');
    });

    it('lencana "SPMB dibuka" hanya pada jenjang yang open (07 §4)', () => {
        setSpmb('closed');
        units[2]!.spmb = { status: 'open', periodLabel: 'SPMB 2030/2031' };
        render(<Portal />);

        const links = within(section('jenjang')!).getAllByRole('link');
        expect(links.filter((a) => a.textContent?.includes('SPMB dibuka'))).toEqual([links[2]]);
    });
});

describe('Portal — tanya jawab', () => {
    const column = (element: Element) => Array.from(element.querySelectorAll('button'), (b) => b.textContent);
    const columns = () => Array.from(section('faq')!.querySelectorAll('[data-faq-column]'), column);
    const faqs = Array.from({ length: 5 }, (_, i) => ({ q: `Pertanyaan ${i + 1}?`, a: `Jawaban ${i + 1}.` }));

    it('dibagi dua kolom dengan urutan baca tetap', () => {
        site.faqs = faqs;
        render(<Portal />);

        expect(columns()).toEqual([
            ['Pertanyaan 1?', 'Pertanyaan 2?', 'Pertanyaan 3?'],
            ['Pertanyaan 4?', 'Pertanyaan 5?'],
        ]);
    });

    it('satu pertanyaan saja: tidak menyisakan kolom kosong', () => {
        site.faqs = faqs.slice(0, 1);
        render(<Portal />);

        expect(columns()).toEqual([['Pertanyaan 1?']]);
    });

    it('membuka jawaban di satu kolom menutup yang di kolom lain', () => {
        site.faqs = faqs;
        render(<Portal />);
        const faq = within(section('faq')!);

        fireEvent.click(faq.getByRole('button', { name: 'Pertanyaan 1?' }));
        fireEvent.click(faq.getByRole('button', { name: 'Pertanyaan 4?' }));

        expect(faq.getByRole('button', { name: 'Pertanyaan 4?' })).toHaveAttribute('aria-expanded', 'true');
        expect(faq.getByRole('button', { name: 'Pertanyaan 1?' })).toHaveAttribute('aria-expanded', 'false');
    });
});

describe('Portal — panel SPMB', () => {
    const panel = () => within(section('spmb')!);

    it('pintu pendaftaran: halaman Informasi SPMB di tab baru', () => {
        render(<Portal />);

        expect(panel().getByRole('link', { name: /Informasi SPMB/ })).toHaveAttribute('href', '/spmb');
        expect(panel().queryByRole('link', { name: /aplikasi pendaftaran/i })).toBeNull();
    });

    it('alur pendaftaran dari data', () => {
        site.spmbSteps = ['Langkah satu', 'Langkah dua'];
        render(<Portal />);

        expect(panel().getAllByRole('listitem').map((li) => li.textContent)).toEqual(['1Langkah satu', '2Langkah dua']);
    });

    it('tanpa langkah: daftar alur tidak dirender', () => {
        site.spmbSteps = [];
        render(<Portal />);

        expect(panel().queryByRole('list')).toBeNull();
    });

    it('ada jenjang buka: judul "sudah dibuka", tahun dari label periode', () => {
        setSpmb('open');
        render(<Portal />);

        expect(panel().getByRole('heading', { level: 2 })).toHaveTextContent('Pendaftaran 2030/2031 sudah dibuka');
        const wa = panel().getByRole('link', { name: 'Tanya lewat WhatsApp' });
        expect(decodeURIComponent(wa.getAttribute('href')!)).toContain('SPMB 2030 Tiara Aksara');
    });

    it('segera: judul "segera dibuka"', () => {
        setSpmb('soon');
        render(<Portal />);

        expect(panel().getByRole('heading', { level: 2 })).toHaveTextContent('Pendaftaran 2030/2031 segera dibuka');
        expect(screen.queryByText(/sudah dibuka/)).toBeNull();
    });

    it('semua ditutup: "Pendaftaran sedang ditutup", tanpa "sudah dibuka" di mana pun', () => {
        setSpmb('closed');
        render(<Portal />);

        expect(panel().getByRole('heading', { level: 2 })).toHaveTextContent('Pendaftaran sedang ditutup');
        expect(screen.queryByText(/sudah dibuka/)).toBeNull();
        expect(screen.queryByText(/Kursi setiap jenjang terbatas/)).toBeNull();
    });
});

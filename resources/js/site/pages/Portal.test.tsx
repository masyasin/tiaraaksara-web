import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { site } from '@/data/site';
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

describe('Portal — panel SPMB', () => {
    const panel = () => within(section('spmb')!);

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

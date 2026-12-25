import { fireEvent, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { responsiveImage, restoreData, setSpmb } from '@/test/data';
import { HeroSlider } from './HeroSlider';

/** Slide tersembunyi memakai `aria-hidden`, jadi hanya slide aktif yang terbaca. */
const activeSlide = () => screen.getByRole('group', { name: /dari 3$/ });
const press = (name: string) => fireEvent.click(screen.getByRole('button', { name }));
// jsdom tak punya `AnimationEvent`, sehingga React mendengarkan nama berawalan `webkit`.
const finishProgress = () => fireEvent(screen.getByTestId('hero-progress'), new Event('webkitAnimationEnd', { bubbles: true }));

const originalMatchMedia = window.matchMedia;
const preferReducedMotion = () => {
    window.matchMedia = vi.fn().mockImplementation((query: string) => ({
        matches: query.includes('prefers-reduced-motion'),
        media: query,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    }));
};

afterEach(() => {
    window.matchMedia = originalMatchMedia;
});

describe('HeroSlider', () => {
    it('awalnya hanya slide pertama yang terbaca, dengan judul utama sebagai h1', () => {
        render(<HeroSlider />);

        expect(activeSlide()).toHaveAccessibleName('1 dari 3');
        expect(screen.getByRole('heading', { level: 1 })).toHaveAccessibleName('Mahkota Ilmu untuk Generasi Berakhlak Mulia.');
        expect(screen.getByRole('button', { name: 'Lihat enam jenjang' })).toBeInTheDocument();
    });

    it('panah mengganti judul dan tombol kedua, lalu berputar di ujung', () => {
        render(<HeroSlider />);

        press('Slide berikutnya');
        expect(activeSlide()).toHaveAccessibleName('2 dari 3');
        expect(screen.getByRole('heading', { name: 'Belajar dengan Adab dan Prestasi' })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Lihat kegiatan siswa' })).toBeInTheDocument();

        press('Slide sebelumnya');
        press('Slide sebelumnya');
        expect(activeSlide()).toHaveAccessibleName('3 dari 3');
    });

    it('penanda slide melompat langsung dan menandai posisi aktif', () => {
        render(<HeroSlider />);

        press('Tampilkan slide 3');

        expect(activeSlide()).toHaveAccessibleName('3 dari 3');
        expect(screen.getByRole('button', { name: 'Tampilkan slide 3' })).toHaveAttribute('aria-current', 'true');
    });

    it('maju sendiri saat bilah progres penuh', () => {
        render(<HeroSlider />);

        finishProgress();

        expect(activeSlide()).toHaveAccessibleName('2 dari 3');
    });

    // Tanpa kelas ini CSS tidak menganimasikan bilah, `animationend` tidak pernah terjadi, dan slider diam.
    it('bilah progres memakai kelas animasi selama berputar, dan tidak saat dijeda', () => {
        render(<HeroSlider />);
        expect(screen.getByTestId('hero-progress')).toHaveClass('autoplay-bar');

        press('Jeda slide');
        expect(screen.getByTestId('hero-progress')).not.toHaveClass('autoplay-bar');
    });

    it('tombol jeda menghentikan pergantian', () => {
        render(<HeroSlider />);

        press('Jeda slide');
        finishProgress();

        expect(activeSlide()).toHaveAccessibleName('1 dari 3');
        expect(screen.getByRole('button', { name: 'Putar slide otomatis' })).toBeInTheDocument();
    });

    it('gerak dikurangi: tidak berputar sendiri sampai diminta', () => {
        preferReducedMotion();
        render(<HeroSlider />);

        finishProgress();
        expect(activeSlide()).toHaveAccessibleName('1 dari 3');

        press('Putar slide otomatis');
        finishProgress();
        expect(activeSlide()).toHaveAccessibleName('2 dari 3');
    });

    it('geser jari ke kiri menampilkan slide berikutnya, geser kecil diabaikan', () => {
        render(<HeroSlider />);
        const carousel = screen.getByRole('region', { name: 'Sorotan Tiara Aksara' });
        const swipe = (from: number, to: number) => {
            fireEvent.pointerDown(carousel, { pointerType: 'touch', clientX: from });
            fireEvent.pointerUp(carousel, { pointerType: 'touch', clientX: to });
        };

        swipe(200, 180);
        expect(activeSlide()).toHaveAccessibleName('1 dari 3');

        swipe(300, 180);
        expect(activeSlide()).toHaveAccessibleName('2 dari 3');
    });
});

const slides = (count: number) =>
    Array.from({ length: count }, (_, i) => ({ title: `Judul ${i + 1}`, body: `Isi ${i + 1}`, image: responsiveImage(`hero-${i + 1}`), link: null }));

describe('HeroSlider — isi dari data', () => {
    afterEach(restoreData);

    it('merender slide dari data; tombol kedua dari tautan tiap slide', () => {
        const [first, second, third] = slides(3);
        site.heroSlides = [
            { ...first!, link: { url: '/#jenjang', label: 'Lihat enam jenjang' } },
            { ...second!, link: { url: '/galeri', label: 'Lihat galeri' } },
            third!,
        ];
        render(<HeroSlider />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveAccessibleName('Judul 1');
        expect(screen.getByText('Isi 1')).toBeInTheDocument();
        expect(screen.getAllByRole('button', { name: /^Tampilkan slide/ })).toHaveLength(3);
        expect(screen.getByRole('button', { name: 'Lihat enam jenjang' })).toBeInTheDocument();

        press('Tampilkan slide 2');
        expect(screen.getByRole('link', { name: 'Lihat galeri' })).toHaveAttribute('href', '/galeri');

        // Slide tanpa tautan hanya punya tombol Informasi SPMB.
        press('Tampilkan slide 3');
        expect(screen.queryByRole('button', { name: /^Lihat|Tentang/ })).toBeNull();
        expect(screen.queryByRole('link', { name: /^Lihat|Tentang/ })).toBeNull();
    });

    it('foto slide memakai data media library', () => {
        site.heroSlides = slides(1);
        render(<HeroSlider />);

        const img = screen.getByRole('img', { name: 'Alt hero-1' });
        expect(img).toHaveAttribute('src', '/storage/1/conversions/hero-1-1600.webp');
        expect(img).toHaveAttribute('srcset', site.heroSlides[0]!.image!.srcset);
        expect(img.getAttribute('sizes')).toBeTruthy();
        expect(img).toHaveAttribute('width', '1600');
        expect(img).toHaveAttribute('height', '1200');
    });

    it('slide tanpa foto: placeholder bernama judulnya', () => {
        site.heroSlides = [{ title: 'Tanpa foto', body: 'Isi', image: null, link: null }];
        render(<HeroSlider />);

        expect(screen.getByRole('img', { name: 'Tanpa foto (foto menyusul)' })).toBeInTheDocument();
    });

    it('satu slide: tanpa carousel dan tanpa kontrol ganti', () => {
        site.heroSlides = slides(1);
        render(<HeroSlider />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveAccessibleName('Judul 1');
        expect(screen.queryByRole('button', { name: /slide/i })).toBeNull();
        expect(screen.queryByTestId('hero-progress')).toBeNull();
        expect(document.querySelector('[aria-roledescription]')).toBeNull();
    });

    // Satu pintu pendaftaran di portal (07 §4): halaman Informasi SPMB, bukan tombol Daftar.
    it('tombol utama hero menuju Informasi SPMB di tab baru', () => {
        render(<HeroSlider />);

        const link = screen.getByRole('link', { name: /Informasi SPMB/ });
        expect(link).toHaveAttribute('href', '/spmb');
        expect(link).toHaveAttribute('target', '_blank');
        expect(screen.queryByRole('link', { name: /aplikasi pendaftaran/i })).toBeNull();
    });

    it('tanpa slide: hero tanpa carousel, tetap berjudul dan bisa membuka Informasi SPMB', () => {
        site.heroSlides = [];
        render(<HeroSlider />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent(site.contact.yayasan);
        expect(screen.getByRole('link', { name: /Informasi SPMB/ })).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /slide/i })).toBeNull();
        expect(document.querySelector('[aria-roledescription]')).toBeNull();
        expect(screen.queryByRole('img')).toBeNull();
    });
});

describe('HeroSlider — chip status SPMB gabungan (BR-002)', () => {
    afterEach(restoreData);

    it('ada jenjang buka: "sudah dibuka" dengan tahun dari label periode', () => {
        setSpmb('closed');
        const open = units[3]!;
        open.spmb = { status: 'open', periodLabel: 'SPMB 2031/2032' };
        render(<HeroSlider />);

        expect(screen.getByText('SPMB 2031/2032 sudah dibuka')).toBeInTheDocument();
    });

    it('belum ada yang buka tetapi ada yang segera: "segera dibuka"', () => {
        setSpmb('closed');
        units[1]!.spmb = { status: 'soon', periodLabel: 'SPMB 2030/2031' };
        render(<HeroSlider />);

        expect(screen.getByText('SPMB 2030/2031 segera dibuka')).toBeInTheDocument();
        expect(screen.queryByText(/sudah dibuka/)).toBeNull();
    });

    it('semua ditutup: "Pendaftaran sedang ditutup"', () => {
        setSpmb('closed');
        render(<HeroSlider />);

        expect(screen.getByText('Pendaftaran sedang ditutup')).toBeInTheDocument();
        expect(screen.queryByText(/sudah dibuka/)).toBeNull();
    });

    it('label periode kosong: tanpa tahun karangan', () => {
        setSpmb('open', '');
        render(<HeroSlider />);

        expect(screen.getByText('SPMB sudah dibuka')).toBeInTheDocument();
    });
});

describe('HeroSlider — usia yayasan dari 25 April 1997', () => {
    const observer = window.IntersectionObserver;

    afterEach(() => {
        vi.useRealTimers();
        window.IntersectionObserver = observer;
    });

    for (const [date, age] of [['2026-12-25', '29'], ['2027-04-24', '29'], ['2027-04-25', '30']] as const) {
        it(`pada ${date} berusia ${age} tahun`, () => {
            vi.useFakeTimers({ toFake: ['Date'] });
            vi.setSystemTime(new Date(`${date}T12:00:00`));
            // Tanpa IntersectionObserver, Counter langsung menampilkan angka akhir.
            Reflect.deleteProperty(window, 'IntersectionObserver');

            render(<HeroSlider />);

            expect(screen.getByText(/tahun mendidik/).previousElementSibling).toHaveTextContent(age);
        });
    }
});

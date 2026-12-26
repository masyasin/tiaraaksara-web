import { fireEvent, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { responsiveImage, restoreData, setSpmb } from '@/test/data';
import { HeroSlider } from './HeroSlider';

/** Kartu tersembunyi memakai `aria-hidden`, jadi hanya slide aktif yang terbaca. */
const activeSlide = () => screen.getByRole('group', { name: /dari 3$/ });
const press = (name: string) => fireEvent.click(screen.getByRole('button', { name }));
// jsdom tak punya `AnimationEvent`, sehingga React mendengarkan nama berawalan `webkit`.
const finishProgress = () => fireEvent(screen.getByTestId('hero-progress'), new Event('webkitAnimationEnd', { bubbles: true }));
const cards = () => screen.getAllByTestId('hero-card');
const cardAt = (offset: number) => cards().find((card) => card.getAttribute('data-offset') === String(offset))!;
const region = () => screen.getByRole('region', { name: 'Sorotan Tiara Aksara' });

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
    it('h1 tetap nama yayasan, hanya slide pertama yang terbaca', () => {
        render(<HeroSlider />);

        expect(activeSlide()).toHaveAccessibleName('1 dari 3');
        expect(screen.getByRole('heading', { level: 1 })).toHaveAccessibleName(site.contact.yayasan);
        expect(screen.getByRole('heading', { level: 2 })).toHaveAccessibleName('Mahkota Ilmu untuk Generasi Berakhlak Mulia.');
        expect(screen.getByRole('button', { name: 'Lihat enam jenjang' })).toBeInTheDocument();
    });

    it('panah mengganti judul dan tautan, lalu berputar di ujung', () => {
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

    it('tombol jeda menghentikan pergantian, zoom, dan latar', () => {
        render(<HeroSlider />);
        expect(region()).not.toHaveAttribute('data-diam');

        press('Jeda slide');
        finishProgress();

        expect(activeSlide()).toHaveAccessibleName('1 dari 3');
        expect(region()).toHaveAttribute('data-diam');
        expect(screen.getByRole('button', { name: 'Putar slide otomatis' })).toBeInTheDocument();
    });

    // Keputusan engineer "Animasi Aktif" (07 §3.1.1): slider tidak mengikuti setelan kurangi gerak.
    it('tetap berputar walau perangkat meminta kurangi gerak; jeda menghentikannya', () => {
        preferReducedMotion();
        render(<HeroSlider />);

        finishProgress();
        expect(activeSlide()).toHaveAccessibleName('2 dari 3');

        press('Jeda slide');
        finishProgress();
        expect(activeSlide()).toHaveAccessibleName('2 dari 3');
    });

    it('geser jari ke kiri menampilkan slide berikutnya, geser kecil diabaikan', () => {
        render(<HeroSlider />);
        const swipe = (from: number, to: number) => {
            fireEvent.pointerDown(region(), { pointerType: 'touch', clientX: from });
            fireEvent.pointerUp(region(), { pointerType: 'touch', clientX: to });
        };

        swipe(200, 180);
        expect(activeSlide()).toHaveAccessibleName('1 dari 3');

        swipe(300, 180);
        expect(activeSlide()).toHaveAccessibleName('2 dari 3');
    });

    it('seret tetikus di kartu mengganti slide; di luar kartu tidak', () => {
        render(<HeroSlider />);
        const drag = (target: Element, from: number, to: number) => {
            fireEvent.pointerDown(target, { pointerType: 'mouse', button: 0, clientX: from });
            fireEvent.pointerMove(target, { pointerType: 'mouse', clientX: to });
            fireEvent.pointerUp(target, { pointerType: 'mouse', clientX: to });
        };

        drag(screen.getByRole('heading', { level: 2 }), 600, 300);
        expect(activeSlide()).toHaveAccessibleName('1 dari 3');

        drag(activeSlide(), 600, 300);
        expect(activeSlide()).toHaveAccessibleName('2 dari 3');
    });

    it('klik kartu tetangga menampilkan slidenya', () => {
        render(<HeroSlider />);

        fireEvent.click(cardAt(1));
        expect(activeSlide()).toHaveAccessibleName('2 dari 3');

        fireEvent.click(cardAt(-1));
        expect(activeSlide()).toHaveAccessibleName('1 dari 3');
    });

    // Kartu yang pindah dari ujung kiri ke ujung kanan tidak boleh melintas di depan pengunjung.
    it('hanya kartu yang berpindah ujung yang tidak dianimasikan', () => {
        render(<HeroSlider />);
        const jauhKiri = cardAt(-2);

        press('Slide berikutnya');

        expect(jauhKiri.style.transition).toBe('none');
        expect(cards().filter((card) => card.style.transition === 'none')).toHaveLength(1);
    });

    it('melompat dua slide: kartu yang tetap di tempat relatifnya tetap meluncur', () => {
        render(<HeroSlider />);
        const kanan = cardAt(1);

        press('Tampilkan slide 3');

        expect(kanan.getAttribute('data-offset')).toBe('-1');
        expect(kanan.style.transition).toBe('');
    });

    // Kotak `overflow: hidden` masih bisa digulir browser (fokus, cari di halaman) ke arah kartu tetangga.
    it('kembali ke tengah bila tergeser oleh gulir otomatis', () => {
        render(<HeroSlider />);
        const slider = region();
        Object.defineProperty(slider, 'scrollLeft', { value: 280, writable: true, configurable: true });

        fireEvent.scroll(slider);

        expect(slider.scrollLeft).toBe(0);
    });
});

const slides = (count: number) =>
    Array.from({ length: count }, (_, i) => ({ title: `Judul ${i + 1}`, body: `Isi ${i + 1}`, image: responsiveImage(`hero-${i + 1}`), imageMobile: null, link: null }));

describe('HeroSlider — isi dari data', () => {
    afterEach(restoreData);

    it('merender slide dari data; tautan dari tiap slide', () => {
        const [first, second, third] = slides(3);
        site.heroSlides = [
            { ...first!, link: { url: '/#jenjang', label: 'Lihat enam jenjang' } },
            { ...second!, link: { url: '/galeri', label: 'Lihat galeri' } },
            third!,
        ];
        render(<HeroSlider />);

        expect(screen.getByRole('heading', { level: 2 })).toHaveAccessibleName('Judul 1');
        expect(screen.getByText('Isi 1')).toBeInTheDocument();
        expect(screen.getAllByRole('button', { name: /^Tampilkan slide/ })).toHaveLength(3);
        expect(screen.getByRole('button', { name: 'Lihat enam jenjang' })).toBeInTheDocument();

        press('Tampilkan slide 2');
        expect(screen.getByRole('link', { name: 'Lihat galeri' })).toHaveAttribute('href', '/galeri');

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

    it('latar bercahaya memakai salinan kecil foto tiap slide', () => {
        site.heroSlides = slides(2).map((s, i) => ({ ...s, image: { ...s.image, lqip: `data:image/webp;base64,AAA${i}` } }));
        render(<HeroSlider />);

        const layers = screen.getAllByTestId('hero-ambient');
        expect(layers).toHaveLength(2);
        expect(layers[1]!.style.backgroundImage).toContain('data:image/webp;base64,AAA1');
        expect(layers[0]).toHaveAttribute('data-aktif');
        expect(layers[1]).not.toHaveAttribute('data-aktif');
    });

    it('semua slide punya foto tegak: ponsel memakai foto tegak', () => {
        site.heroSlides = slides(2).map((s, i) => ({ ...s, imageMobile: responsiveImage(`tegak-${i + 1}`) }));
        render(<HeroSlider />);

        const source = screen.getByRole('img', { name: 'Alt hero-1' }).previousElementSibling!;
        expect(source).toHaveAttribute('media', '(max-width: 639px)');
        expect(source).toHaveAttribute('srcset', site.heroSlides[0]!.imageMobile!.srcset);
        expect(region()).toHaveAttribute('data-tegak');
    });

    it('ada slide tanpa foto tegak: semua memakai foto mendatar', () => {
        const [first, second] = slides(2);
        site.heroSlides = [{ ...first!, imageMobile: responsiveImage('tegak-1') }, second!];
        render(<HeroSlider />);

        expect(document.querySelector('source')).toBeNull();
        expect(region()).not.toHaveAttribute('data-tegak');
    });

    // Dengan dua slide, kartu digandakan agar tetangga selalu ada di kedua sisi tanpa melintas.
    it('dua slide: kartu cukup untuk mengisi kedua sisi', () => {
        site.heroSlides = slides(2);
        render(<HeroSlider />);

        expect(cards().length).toBeGreaterThanOrEqual(5);
        expect(cardAt(-1)).toBeDefined();
        expect(cardAt(1)).toBeDefined();
        expect(screen.getAllByRole('group')).toHaveLength(1);
    });

    it('slide tanpa foto: placeholder bernama judulnya', () => {
        site.heroSlides = [{ title: 'Tanpa foto', body: 'Isi', image: null, imageMobile: null, link: null }];
        render(<HeroSlider />);

        expect(screen.getByRole('img', { name: 'Tanpa foto (foto menyusul)' })).toBeInTheDocument();
    });

    it('satu slide: tanpa carousel dan tanpa kontrol ganti', () => {
        site.heroSlides = slides(1);
        render(<HeroSlider />);

        expect(screen.getByRole('heading', { level: 2 })).toHaveAccessibleName('Judul 1');
        expect(screen.queryByRole('button', { name: /slide/i })).toBeNull();
        expect(screen.queryByTestId('hero-progress')).toBeNull();
        expect(cards()).toHaveLength(1);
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

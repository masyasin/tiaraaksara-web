import { fireEvent, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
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
        expect(screen.getByRole('heading', { level: 1 })).toHaveAccessibleName('Mahkota ilmu untuk generasi berakhlak mulia.');
        expect(screen.getByRole('button', { name: 'Lihat enam jenjang' })).toBeInTheDocument();
    });

    it('panah mengganti judul dan tombol kedua, lalu berputar di ujung', () => {
        render(<HeroSlider />);

        press('Slide berikutnya');
        expect(activeSlide()).toHaveAccessibleName('2 dari 3');
        expect(screen.getByRole('heading', { name: 'Belajar dengan adab dan prestasi' })).toBeInTheDocument();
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

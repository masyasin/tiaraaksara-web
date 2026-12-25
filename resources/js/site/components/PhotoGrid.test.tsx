import { createEvent, fireEvent, render, screen, within } from '@testing-library/react';
import { afterAll, beforeAll, describe, expect, it } from 'vitest';
import { PhotoGrid } from './cards';
import type { ResponsiveImage } from '@/types/page-data';

// jsdom belum punya `showModal`/`close` pada <dialog>; perilaku aslinya diuji di e2e.
const proto = HTMLDialogElement.prototype;
const original = { showModal: proto.showModal, close: proto.close };

beforeAll(() => {
    proto.showModal = function (this: HTMLDialogElement) {
        this.setAttribute('open', '');
    };
    proto.close = function (this: HTMLDialogElement) {
        this.removeAttribute('open');
        this.dispatchEvent(new Event('close'));
    };
});

afterAll(() => Object.assign(proto, original));

const image = (name: string): ResponsiveImage => ({ src: `/storage/${name}.webp`, srcset: '', width: 960, height: 640, alt: `Foto ${name}`, lqip: '' });
const photos = ['satu', 'dua', 'tiga'].map((name) => ({ image: image(name) }));

const dialog = () => screen.queryByRole('dialog', { name: 'Penampil foto' });
const thumb = (alt: string) => screen.getAllByRole('img', { name: alt })[0]!.closest('a')!;
const shown = () => within(dialog()!).getByRole('img').getAttribute('alt');
const press = (key: string) => fireEvent.keyDown(dialog()!, { key });

describe('PhotoGrid — lightbox', () => {
    it('membuka foto yang diklik di atas halaman, tanpa berpindah', () => {
        render(<PhotoGrid photos={photos} />);
        expect(dialog()).toBeNull();

        const click = createEvent.click(thumb('Foto dua'));
        fireEvent(thumb('Foto dua'), click);

        expect(click.defaultPrevented).toBe(true);
        expect(shown()).toBe('Foto dua');
        expect(dialog()).toHaveTextContent('2 / 3');
    });

    it('berpindah lewat tombol dan panah papan ketik, berputar di ujung', () => {
        render(<PhotoGrid photos={photos} />);
        fireEvent.click(thumb('Foto tiga'));

        fireEvent.click(within(dialog()!).getByRole('button', { name: 'Foto berikutnya' }));
        expect(shown()).toBe('Foto satu');

        fireEvent.click(within(dialog()!).getByRole('button', { name: 'Foto sebelumnya' }));
        expect(shown()).toBe('Foto tiga');

        press('ArrowRight');
        expect(shown()).toBe('Foto satu');
        press('ArrowLeft');
        expect(shown()).toBe('Foto tiga');
    });

    it('berpindah dengan geseran jari', () => {
        render(<PhotoGrid photos={photos} />);
        fireEvent.click(thumb('Foto satu'));
        const geser = (dari: number, ke: number) => {
            fireEvent.touchStart(dialog()!, { touches: [{ clientX: dari }] });
            fireEvent.touchEnd(dialog()!, { changedTouches: [{ clientX: ke }] });
        };

        geser(200, 100);
        expect(shown()).toBe('Foto dua');
        geser(100, 200);
        expect(shown()).toBe('Foto satu');
        // Ketukan yang sedikit bergerak bukan geseran.
        geser(100, 80);
        expect(shown()).toBe('Foto satu');
    });

    it('ditutup lewat tombol tutup', () => {
        render(<PhotoGrid photos={photos} />);
        fireEvent.click(thumb('Foto satu'));

        fireEvent.click(within(dialog()!).getByRole('button', { name: 'Tutup' }));

        expect(dialog()).toBeNull();
    });

    it('membiarkan Ctrl+klik membuka tab baru', () => {
        render(<PhotoGrid photos={photos} />);

        let dicegat: boolean | undefined;
        // Dibaca sesudah penangan React, lalu navigasinya dihentikan (jsdom tidak bisa).
        window.addEventListener('click', (e) => { dicegat = e.defaultPrevented; e.preventDefault(); }, { once: true });
        fireEvent.click(thumb('Foto satu'), { ctrlKey: true });

        expect(dicegat).toBe(false);
        expect(dialog()).toBeNull();
    });

    it('menautkan album bila petaknya berasal dari album', () => {
        render(<PhotoGrid photos={[{ image: image('wisuda'), href: '/galeri/wisuda', title: 'Wisuda 2026' }]} />);
        fireEvent.click(thumb('Foto wisuda'));

        expect(within(dialog()!).getByRole('link', { name: 'Lihat album Wisuda 2026' })).toHaveAttribute('href', '/galeri/wisuda');
        // Satu foto: tidak ada yang bisa digeser.
        expect(within(dialog()!).queryByRole('button', { name: 'Foto berikutnya' })).toBeNull();
    });
});

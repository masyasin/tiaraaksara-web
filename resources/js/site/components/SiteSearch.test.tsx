import { fireEvent, render, screen, within } from '@testing-library/react';
import { afterAll, beforeAll, describe, expect, it, vi } from 'vitest';
import { SiteSearch } from './SiteSearch';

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

const dialog = () => screen.queryByRole('dialog', { name: 'Cari di situs' });
const openByButton = () => fireEvent.click(screen.getByRole('button', { name: 'Cari' }));
const box = () => screen.getByRole('searchbox');
const type = (value: string) => fireEvent.change(box(), { target: { value } });
const results = () => within(dialog()!).getAllByRole('link');

describe('SiteSearch', () => {
    it('membuka popup lewat ikon dan memfokuskan kotak cari', () => {
        render(<SiteSearch />);
        expect(dialog()).toBeNull();

        openByButton();

        expect(dialog()).toBeInTheDocument();
        expect(box()).toHaveFocus();
    });

    it.each([{ ctrlKey: true }, { metaKey: true }])('membuka popup lewat %o + K tanpa memicu pintasan browser', (modifier) => {
        render(<SiteSearch />);

        const notPrevented = fireEvent.keyDown(window, { key: 'k', ...modifier });

        expect(notPrevented).toBe(false);
        expect(dialog()).toBeInTheDocument();
    });

    it('menyaring hasil sambil diketik', () => {
        render(<SiteSearch />);
        openByButton();

        type('sdit');

        expect(results()[0]).toHaveTextContent('SDIT Tiara Aksara');
        expect(results()[0]!.getAttribute('href')).toMatch(/\/\/sdit\./);
    });

    it('memberi tahu bila tidak ada hasil', () => {
        render(<SiteSearch />);
        openByButton();

        type('zzz');

        expect(within(dialog()!).getByRole('status')).toHaveTextContent('Tidak ada hasil untuk "zzz"');
        expect(within(dialog()!).queryAllByRole('link')).toHaveLength(0);
    });

    it('bisa ditelusuri dengan tombol panah', () => {
        render(<SiteSearch />);
        openByButton();
        type('tiara');

        fireEvent.keyDown(box(), { key: 'ArrowDown' });
        expect(results()[0]).toHaveFocus();

        fireEvent.keyDown(results()[0]!, { key: 'ArrowDown' });
        expect(results()[1]).toHaveFocus();

        fireEvent.keyDown(results()[1]!, { key: 'ArrowUp' });
        fireEvent.keyDown(results()[0]!, { key: 'ArrowUp' });
        expect(box()).toHaveFocus();
    });

    it('membuka hasil teratas saat Enter ditekan di kotak cari', () => {
        render(<SiteSearch />);
        openByButton();
        type('sdit');
        const opened = vi.fn((event: Event) => event.preventDefault());
        results()[0]!.addEventListener('click', opened);

        fireEvent.keyDown(box(), { key: 'Enter' });

        expect(opened).toHaveBeenCalledOnce();
    });

    it('menutup setelah hasil dipilih dan mulai kosong saat dibuka lagi', () => {
        render(<SiteSearch />);
        openByButton();
        type('sdit');
        results()[0]!.addEventListener('click', (event) => event.preventDefault());

        fireEvent.click(results()[0]!);
        expect(dialog()).toBeNull();

        openByButton();
        expect(box()).toHaveValue('');
    });

    it('menutup lewat tombol tutup', () => {
        render(<SiteSearch />);
        openByButton();

        fireEvent.click(screen.getByRole('button', { name: 'Tutup pencarian' }));

        expect(dialog()).toBeNull();
    });
});

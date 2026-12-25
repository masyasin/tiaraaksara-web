import { fireEvent, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { site, waLink } from '@/data/site';
import { FloatingActions } from './FloatingActions';

const contact = { ...site.contact };

const gulir = (y: number) => {
    Object.defineProperty(window, 'scrollY', { value: y, configurable: true });
    fireEvent.scroll(window);
};

const kurangiGerak = (matches: boolean) => {
    Object.defineProperty(window, 'matchMedia', {
        configurable: true,
        value: (query: string) => ({ matches, media: query, addEventListener: () => {}, removeEventListener: () => {} }),
    });
};

const chat = () => screen.queryByRole('link', { name: /mulai percakapan/i });
const naik = () => screen.queryByRole('button', { name: 'Kembali ke atas' });

afterEach(() => {
    Object.assign(site.contact, contact);
    gulir(0);
    vi.restoreAllMocks();
});

describe('tombol chat melayang', () => {
    it('menuju WhatsApp di tab baru dan menampilkan waktu aktif', () => {
        render(<FloatingActions />);

        expect(chat()).toHaveAttribute('href', waLink("Assalamu'alaikum, saya ingin bertanya tentang Tiara Aksara."));
        expect(chat()).toHaveAttribute('target', '_blank');
        expect(chat()).toHaveTextContent(`Aktif ${site.contact.hours}`);
    });

    it('di halaman unit pesannya menyebut unit itu', () => {
        render(<FloatingActions about="SDIT Tiara Aksara" />);

        expect(chat()?.getAttribute('href')).toContain(encodeURIComponent('SDIT Tiara Aksara'));
    });

    it('tanpa jam layanan tidak menulis "Aktif"; tanpa nomor tidak tampil', () => {
        site.contact.hours = '';
        const { unmount } = render(<FloatingActions />);
        expect(chat()).not.toHaveTextContent('Aktif');
        unmount();

        site.contact.whatsapp = '';
        render(<FloatingActions />);
        expect(chat()).toBeNull();
    });
});

describe('tombol kembali ke atas', () => {
    it('baru muncul setelah halaman digulir jauh', () => {
        render(<FloatingActions />);
        expect(naik()).toBeNull();

        gulir(900);
        expect(naik()).toBeInTheDocument();

        gulir(0);
        expect(naik()).toBeNull();
    });

    it.each([
        [false, 'smooth'],
        [true, 'auto'],
    ] as const)('menggulir ke puncak (gerak dikurangi: %s → %s)', (reduced, behavior) => {
        kurangiGerak(reduced);
        const scrollTo = vi.fn();
        Object.defineProperty(window, 'scrollTo', { configurable: true, value: scrollTo });
        render(<FloatingActions />);
        gulir(900);

        fireEvent.click(naik()!);

        expect(scrollTo).toHaveBeenCalledWith({ top: 0, behavior });
    });
});

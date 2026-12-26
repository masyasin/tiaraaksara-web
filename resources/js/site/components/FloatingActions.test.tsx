import { act, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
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

const chat = () => screen.queryByRole('link', { name: /chat kami/i });
const naik = () => screen.queryByRole('button', { name: 'Kembali ke atas' });
const sapaan = () => screen.queryByRole('link', { name: /ada yang bisa kami bantu/i });
const lewat = (ms: number) => act(() => { vi.advanceTimersByTime(ms); });

beforeEach(() => {
    localStorage.clear();
});

afterEach(() => {
    Object.assign(site.contact, contact);
    gulir(0);
    vi.useRealTimers();
    vi.restoreAllMocks();
});

describe('tombol chat melayang', () => {
    it('bulatan menuju WhatsApp di tab baru, tanpa waktu aktif', () => {
        render(<FloatingActions />);

        expect(chat()).toHaveAttribute('href', waLink("Assalamu'alaikum, saya ingin bertanya tentang Tiara Aksara."));
        expect(chat()).toHaveAttribute('target', '_blank');
        expect(chat()).not.toHaveTextContent('Aktif');
    });

    it('di halaman unit pesannya menyebut unit itu', () => {
        render(<FloatingActions about="SDIT Tiara Aksara" />);

        expect(chat()?.getAttribute('href')).toContain(encodeURIComponent('SDIT Tiara Aksara'));
    });

    it('tanpa nomor tidak ada tombol maupun sapaan', () => {
        vi.useFakeTimers();
        site.contact.whatsapp = '';
        render(<FloatingActions />);
        lewat(10_000);

        expect(chat()).toBeNull();
        expect(sapaan()).toBeNull();
    });
});

describe('sapaan sekali', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        // Sapaan hanya untuk pengunjung yang sudah lewat layar pertama.
        Object.defineProperty(window, 'scrollY', { value: 900, configurable: true });
    });

    it('tidak muncul di layar pertama, agar tombol slide tidak tertutup', () => {
        gulir(0);
        render(<FloatingActions />);

        lewat(10_000);

        expect(sapaan()).toBeNull();
    });

    it('bersembunyi saat pengunjung kembali ke atas', () => {
        render(<FloatingActions />);
        lewat(2500);

        gulir(0);

        expect(sapaan()).toBeNull();
    });

    it('muncul sesaat setelah melewati layar pertama, menuju WhatsApp, lalu hilang sendiri', () => {
        render(<FloatingActions />);
        expect(sapaan()).toBeNull();

        lewat(2500);
        expect(sapaan()).toHaveTextContent("Assalamu'alaikum");
        expect(sapaan()).toHaveAttribute('href', chat()!.getAttribute('href'));

        lewat(8000);
        expect(sapaan()).toBeNull();
        expect(chat()).toBeInTheDocument();
    });

    it('hanya sekali: kunjungan berikutnya tinggal bulatan', () => {
        const { unmount } = render(<FloatingActions />);
        lewat(2500);
        unmount();

        render(<FloatingActions />);
        lewat(10_000);

        expect(sapaan()).toBeNull();
        expect(chat()).toBeInTheDocument();
    });

    it('bisa ditutup', () => {
        render(<FloatingActions />);
        lewat(2500);

        fireEvent.click(screen.getByRole('button', { name: 'Tutup sapaan' }));

        expect(sapaan()).toBeNull();
    });

    it('tidak hilang selama disorot', () => {
        render(<FloatingActions />);
        lewat(2500);

        fireEvent.pointerEnter(sapaan()!.parentElement!);
        lewat(30_000);
        expect(sapaan()).toBeInTheDocument();

        fireEvent.pointerLeave(sapaan()!.parentElement!);
        lewat(8000);
        expect(sapaan()).toBeNull();
    });

    it('menunggu popup pengumuman ditutup lebih dulu', () => {
        const popup = document.body.appendChild(document.createElement('dialog'));
        popup.setAttribute('open', '');
        render(<FloatingActions />);

        lewat(10_000);
        expect(sapaan()).toBeNull();

        popup.remove();
        lewat(2500);
        expect(sapaan()).toBeInTheDocument();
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

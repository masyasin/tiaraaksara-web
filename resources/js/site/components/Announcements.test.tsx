import { fireEvent, render, screen } from '@testing-library/react';
import { afterAll, afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';
import { site } from '@/data/site';
import type { Popup, TickerItem } from '@/types/page-data';
import { AnnouncementPopup, AnnouncementTicker } from './Announcements';

// jsdom belum punya `showModal`/`close` pada <dialog>; perilaku aslinya diperiksa di peramban.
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

const popup = (overrides: Partial<Popup> = {}): Popup => ({
    title: 'Selamat Idul Fitri 1448 H',
    text: 'Mohon maaf lahir dan batin.',
    link: { label: 'Lihat agenda', href: '/agenda' },
    image: null,
    startsOn: '',
    endsOn: '',
    version: 'v1',
    ...overrides,
});

const item = (text: string, overrides: Partial<TickerItem> = {}): TickerItem => ({ text, href: '', startsOn: '', endsOn: '', ...overrides });

const dialog = () => screen.queryByRole('dialog');

/** Buka halaman: pasang lalu lepas komponen popup. */
const kunjungi = () => {
    const view = render(<AnnouncementPopup />);
    const tampil = dialog() !== null;
    view.unmount();

    return tampil;
};

beforeEach(() => {
    // Sabtu 26 Desember 2026, 10.00 WIB.
    vi.useFakeTimers({ toFake: ['Date'] });
    vi.setSystemTime(new Date('2026-12-26T03:00:00Z'));
    localStorage.clear();
    document.cookie = 'tiara_popup=; Max-Age=0; Path=/';
});

afterEach(() => {
    site.popups = [];
    site.ticker = [];
    vi.useRealTimers();
});

describe('popup pengumuman', () => {
    it('tampil dengan judul, isi, gambar, dan tombol tautan', () => {
        site.popups = [popup({ image: { src: '/storage/1/w960.webp', srcset: '', width: 1200, height: 800, alt: 'Kartu ucapan', lqip: null } })];

        render(<AnnouncementPopup />);

        expect(screen.getByRole('dialog', { name: 'Selamat Idul Fitri 1448 H' })).toBeInTheDocument();
        expect(screen.getByText('Mohon maaf lahir dan batin.')).toBeInTheDocument();
        expect(screen.getByRole('img', { name: 'Kartu ucapan' })).toHaveAttribute('src', '/storage/1/w960.webp');
        expect(screen.getByRole('link', { name: 'Lihat agenda' })).toHaveAttribute('href', '/agenda');
    });

    it('tidak ada bila belum diatur', () => {
        render(<AnnouncementPopup />);

        expect(dialog()).toBeNull();
    });

    it('sekali sehari per pengunjung', () => {
        site.popups = [popup()];

        expect(kunjungi()).toBe(true);
        expect(kunjungi()).toBe(false);

        vi.setSystemTime(new Date('2026-12-27T03:00:00Z'));
        expect(kunjungi()).toBe(true);
    });

    it('tampil lagi di hari yang sama bila isinya diubah', () => {
        site.popups = [popup()];
        kunjungi();

        site.popups = [popup({ version: 'v2' })];
        expect(kunjungi()).toBe(true);
    });

    it('tidak tampil bila sudah dilihat di subdomain lain (cookie bersama)', () => {
        site.popups = [popup()];
        document.cookie = 'tiara_popup=v1.2026-12-26; Path=/';

        expect(kunjungi()).toBe(false);
    });

    it.each([
        ['belum mulai', { startsOn: '2026-12-27' }],
        ['sudah lewat', { endsOn: '2026-12-25' }],
    ])('tidak tampil bila %s', (_, jadwal) => {
        site.popups = [popup(jadwal)];

        expect(kunjungi()).toBe(false);
    });

    it('jadwal dihitung dengan tanggal WIB, bukan tanggal perangkat', () => {
        // 31 Desember 18.00 UTC sudah 1 Januari di Jakarta.
        vi.setSystemTime(new Date('2026-12-31T18:00:00Z'));
        site.popups = [popup({ endsOn: '2026-12-31' })];
        expect(kunjungi()).toBe(false);

        site.popups = [popup({ startsOn: '2027-01-01' })];
        expect(kunjungi()).toBe(true);
    });

    it('dari beberapa, hanya yang pertama berlaku yang muncul', () => {
        // Server mengirim terurut dari tanggal mulai terbaru.
        site.popups = [
            popup({ title: 'Nanti', startsOn: '2027-01-01', version: 'a' }),
            popup({ title: 'Terbaru', startsOn: '2026-12-20', version: 'b' }),
            popup({ title: 'Lama', startsOn: '2026-12-01', version: 'c' }),
        ];

        render(<AnnouncementPopup />);

        expect(screen.getByRole('dialog', { name: 'Terbaru' })).toBeInTheDocument();
        expect(screen.queryByText('Lama')).toBeNull();
    });

    it('yang sudah dilihat tidak digantikan popup di bawahnya pada hari yang sama', () => {
        site.popups = [popup({ title: 'Terbaru' }), popup({ title: 'Lama', version: 'c' })];

        expect(kunjungi()).toBe(true);
        expect(kunjungi()).toBe(false);
    });

    it('ditutup lewat tombol atau klik di luar, bukan klik di dalam', () => {
        site.popups = [popup()];
        const view = render(<AnnouncementPopup />);

        fireEvent.click(screen.getByText('Mohon maaf lahir dan batin.'));
        expect(dialog()).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: 'Tutup' }));
        expect(dialog()).toBeNull();
        view.unmount();

        localStorage.clear();
        document.cookie = 'tiara_popup=; Max-Age=0; Path=/';
        render(<AnnouncementPopup />);
        fireEvent.click(dialog()!);
        expect(dialog()).toBeNull();
    });
});

describe('teks berjalan', () => {
    it('tidak ada bila tidak ada pengumuman yang berlaku', () => {
        site.ticker = [item('Lewat', { endsOn: '2026-12-25' }), item('Nanti', { startsOn: '2027-01-01' })];

        const { container } = render(<AnnouncementTicker />);

        expect(container).toBeEmptyDOMElement();
    });

    it('menampilkan yang berlaku beserta tautannya; salinan untuk putaran tidak terbaca', () => {
        site.ticker = [item('Libur semester', { href: '/agenda' }), item('Lewat', { endsOn: '2026-12-25' }), item('Rapor hari Sabtu')];

        render(<AnnouncementTicker />);

        // getByRole mengabaikan salinan yang `aria-hidden`.
        expect(screen.getByRole('link', { name: 'Libur semester' })).toHaveAttribute('href', '/agenda');
        // Tanpa garis bawah tetap (permintaan engineer); garisnya muncul saat disorot atau difokus.
        expect(screen.getByRole('link', { name: 'Libur semester' })).not.toHaveClass('underline');
        expect(screen.getByRole('link', { name: 'Libur semester' })).toHaveClass('hover:underline', 'focus-visible:underline');
        expect(screen.getByRole('region', { name: 'Pengumuman' })).toHaveTextContent('Rapor hari Sabtu');
        expect(screen.queryByText('Lewat')).toBeNull();
        const salinan = screen.getAllByText('Rapor hari Sabtu')[1]!.closest('[aria-hidden="true"]');
        expect(salinan).toHaveAttribute('inert');
    });

    it('bisa dijeda dan dijalankan lagi', () => {
        site.ticker = [item('Libur semester')];
        render(<AnnouncementTicker />);
        const track = () => screen.getAllByText('Libur semester')[0]!.closest('.ticker-track');

        fireEvent.click(screen.getByRole('button', { name: 'Jeda teks berjalan' }));
        expect(track()).toHaveAttribute('data-paused', 'true');

        fireEvent.click(screen.getByRole('button', { name: 'Jalankan teks berjalan' }));
        expect(track()).toHaveAttribute('data-paused', 'false');
    });
});

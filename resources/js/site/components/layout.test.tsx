import { act, fireEvent, render, screen, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { site } from '@/data/site';
import { affiliates, ownUnits } from '@/data/units';
import { Footer, Navbar, Testimonials } from './layout';

const theme = site.portalTheme;
const links = [{ id: 'jenjang', label: 'Jenjang' }];
const header = () => document.querySelector('header')!;
const menu = () => document.getElementById('menu-ponsel')!;

describe('Testimonials', () => {
    const items = [
        { name: 'Contoh Satu', role: 'Wali murid', units: [], summary: 'Kalimat contoh satu.' },
        { name: 'Contoh Dua', role: 'Wali murid', units: [], summary: 'Kalimat contoh dua.' },
    ];
    const tunggu = (ms: number) => act(() => { vi.advanceTimersByTime(ms); });

    it('tiap testimoni berlencana inisial nama yang tidak dibacakan pembaca layar', () => {
        render(<Testimonials items={[{ name: 'Siti Rahma Dewi', role: 'Wali murid', units: [], summary: 'Kalimat contoh.' }]} />);

        const inisial = screen.getByText('SR');

        expect(inisial).toHaveAttribute('aria-hidden', 'true');
    });

    it('pergantian otomatis bisa dijeda lewat tombol, lalu diputar lagi', () => {
        vi.useFakeTimers();
        render(<Testimonials items={items} />);

        const jeda = screen.getByRole('button', { name: 'Jeda testimoni' });
        fireEvent.focusIn(jeda);
        fireEvent.click(jeda);
        fireEvent.focusOut(jeda);
        tunggu(20_000);
        expect(screen.getByText('1 / 2')).toBeInTheDocument();

        // Fokus masih di tombol sesudah diklik: permintaan memutar harus tetap berlaku.
        const putar = screen.getByRole('button', { name: 'Putar testimoni' });
        fireEvent.focusIn(putar);
        fireEvent.click(putar);
        tunggu(6600);
        expect(screen.getByText('2 / 2')).toBeInTheDocument();
        vi.useRealTimers();
    });
});

describe('Footer — unduh aplikasi', () => {
    const render_ = (appUrl: string, appIosUrl: string) => {
        Object.assign(site.contact, { appUrl, appIosUrl });

        return render(<Footer view="portal" theme={site.portalTheme} />);
    };
    const tautan = (nama: RegExp) => screen.queryByRole('link', { name: nama });

    it('tombol Google Play dan App Store mengikuti alamat di pengaturan', () => {
        const asli = { ...site.contact };
        render_('https://play.google.com/store/apps/details?id=contoh', 'https://apps.apple.com/app/id1');

        expect(tautan(/google play/i)).toHaveAttribute('href', 'https://play.google.com/store/apps/details?id=contoh');
        expect(tautan(/google play/i)).toHaveAttribute('target', '_blank');
        expect(tautan(/app store/i)).toHaveAttribute('href', 'https://apps.apple.com/app/id1');
        Object.assign(site.contact, asli);
    });

    it('tombol yang alamatnya kosong tidak tampil', () => {
        const asli = { ...site.contact };
        render_('', '');

        expect(tautan(/google play/i)).toBeNull();
        expect(tautan(/app store/i)).toBeNull();
        Object.assign(site.contact, asli);
    });
});

describe('Footer — media sosial', () => {
    it('tiap ikon memakai warna asli layanannya', () => {
        render(<Footer view="portal" theme={site.portalTheme} />);
        const ikon = (label: string) => screen.getByRole('link', { name: label }).innerHTML;

        expect(ikon('Instagram')).toContain('#D62976');
        expect(ikon('YouTube')).toContain('#FF0000');
        expect(ikon('Facebook')).toContain('#1877F2');
        expect(ikon('TikTok')).toContain('#FE2C55');
    });
});

describe('Footer — peta', () => {
    it('tautan Google Maps berikon pin berwarna asli tanpa mengubah namanya', () => {
        render(<Footer view="portal" theme={site.portalTheme} />);
        const tautan = screen.getByRole('link', { name: 'Buka di Google Maps' });

        for (const warna of ['#1A73E8', '#EA4335', '#4285F4', '#FBBC04', '#34A853']) {
            expect(tautan.innerHTML).toContain(warna);
        }
    });
});

describe('Navbar', () => {
    it('di atas hero gelap: transparan dan bertulisan putih, lalu padat setelah digulir', () => {
        render(<Navbar links={links} view="portal" onDark />);
        expect(header()).toHaveAttribute('data-solid', 'false');

        Object.defineProperty(window, 'scrollY', { value: 200, configurable: true });
        fireEvent.scroll(window);
        expect(header()).toHaveAttribute('data-solid', 'true');

        Object.defineProperty(window, 'scrollY', { value: 0, configurable: true });
    });

    // Tanpa `backdrop-filter`: elemen menempel dengan blur membuat gulir di ponsel tersendat (rancangan §5.8).
    it('tidak memakai blur latar', () => {
        render(<Navbar links={links} view="portal" />);

        expect(header().className).not.toMatch(/backdrop-blur/);
    });

    it('pengalih tema hanya satu, di header, berupa ikon tanpa tulisan', () => {
        render(<Navbar links={links} view="portal" />);

        const toggles = screen.getAllByRole('button', { name: /^Tema:/, hidden: true });
        expect(toggles).toHaveLength(1);
        expect(menu().contains(toggles[0]!)).toBe(false);
        expect(toggles[0]!.textContent).toBe('');
        expect(within(menu()).queryByText(/^Tampilan/)).toBeNull();
    });

    it('menu ponsel menawarkan pemasangan aplikasi di perangkat yang mendukung', () => {
        vi.spyOn(navigator, 'userAgent', 'get').mockReturnValue('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)');

        render(<Navbar links={links} view="portal" />);

        expect(within(menu()).getByRole('button', { name: 'Pasang aplikasi', hidden: true })).toBeInTheDocument();
        vi.restoreAllMocks();
    });

    it('logo dan nama di header jenjang menuju beranda jenjang itu, di portal menuju beranda yayasan', () => {
        const nama = () => screen.getByRole('link', { name: /ke beranda$/ });

        const { unmount } = render(<Navbar links={links} view="smpit" />);
        expect(nama()).toHaveAttribute('href', '/smp');
        unmount();

        render(<Navbar links={links} view="portal" />);
        expect(nama()).toHaveAttribute('href', '/');
    });

    // Logo di header jenjang tidak lagi ke beranda yayasan, jadi jalan pulangnya harus selalu ada.
    it('header jenjang memuat jalan ke beranda yayasan sejak lebar laptop', () => {
        render(<Navbar links={links} view="smpit" />);

        const pulang = within(header().firstElementChild as HTMLElement).getByRole('link', { name: 'Semua Jenjang' });
        expect(pulang).toHaveAttribute('href', '/');
        expect(pulang.className.split(' ')).toContain('lg:flex');
    });

    it('halaman SPMB tanpa menu: satu pengalih tema di header', () => {
        render(<Navbar links={[]} view="portal" current="spmb" />);

        expect(screen.getAllByRole('button', { name: /^Tema:/ })).toHaveLength(1);
    });
});

describe('Footer', () => {
    it('memuat nama yayasan dan tautan kelima jenjang serta lembaga terkait', () => {
        render(<Footer theme={theme} view="portal" />);

        const footer = within(screen.getByRole('contentinfo'));
        expect(footer.getAllByText(site.contact.yayasan, { exact: false }).length).toBeGreaterThan(0);
        for (const u of ownUnits) expect(footer.getByRole('link', { name: u.short })).toBeInTheDocument();
        for (const u of affiliates) expect(footer.getByRole('link', { name: u.name })).toBeInTheDocument();
    });

    it.each(['portal', 'sdit'] as const)('menyebut pengembang dengan tautan yang terbuka di tab baru (%s)', (view) => {
        render(<Footer theme={theme} view={view} />);

        const footer = within(screen.getByRole('contentinfo'));
        const tautan = footer.getByRole('link', { name: 'PT Sintech Berkah Abadi' });

        expect(tautan).toHaveAttribute('href', 'https://sintechabadi.com/');
        expect(tautan).toHaveAttribute('target', '_blank');
        expect(tautan.getAttribute('rel')).toContain('noopener');
        expect(tautan.parentElement).toHaveTextContent('Dikembangkan oleh PT Sintech Berkah Abadi');
    });
});

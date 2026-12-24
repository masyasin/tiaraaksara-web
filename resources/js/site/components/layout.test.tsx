import { fireEvent, render, screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { Footer, Navbar } from './layout';

const theme = site.portalTheme;
const links = [{ id: 'jenjang', label: 'Jenjang' }];
const header = () => document.querySelector('header')!;
const menu = () => document.getElementById('menu-ponsel')!;

describe('Navbar', () => {
    it('di atas hero gelap: transparan dan bertulisan putih, lalu padat setelah digulir', () => {
        render(<Navbar theme={theme} links={links} view="portal" onDark />);
        expect(header()).toHaveAttribute('data-solid', 'false');

        Object.defineProperty(window, 'scrollY', { value: 200, configurable: true });
        fireEvent.scroll(window);
        expect(header()).toHaveAttribute('data-solid', 'true');

        Object.defineProperty(window, 'scrollY', { value: 0, configurable: true });
    });

    // Tanpa `backdrop-filter`: elemen menempel dengan blur membuat gulir di ponsel tersendat (rancangan §5.8).
    it('tidak memakai blur latar', () => {
        render(<Navbar theme={theme} links={links} view="portal" />);

        expect(header().className).not.toMatch(/backdrop-blur/);
    });

    it('pengalih tema juga ada di menu, untuk layar yang terlalu sempit', () => {
        render(<Navbar theme={theme} links={links} view="portal" />);

        expect(within(menu()).getByRole('button', { name: /^Tema:/, hidden: true })).toBeInTheDocument();
        expect(screen.getAllByRole('button', { name: /^Tema:/, hidden: true })).toHaveLength(2);
    });

    it('kedua pengalih tema selalu menunjukkan mode yang sama', () => {
        render(<Navbar theme={theme} links={links} view="portal" />);
        const [first, second] = screen.getAllByRole('button', { name: /^Tema:/, hidden: true });
        const before = first!.getAttribute('aria-label');

        fireEvent.click(second!);

        expect(first!.getAttribute('aria-label')).not.toBe(before);
        expect(first!.getAttribute('aria-label')).toBe(second!.getAttribute('aria-label'));
    });

    it('halaman SPMB tanpa menu: satu pengalih tema di header', () => {
        render(<Navbar theme={theme} links={[]} view="portal" current="spmb" />);

        expect(screen.getAllByRole('button', { name: /^Tema:/ })).toHaveLength(1);
    });
});

describe('Footer', () => {
    it('memuat nama yayasan dan tautan keenam jenjang', () => {
        render(<Footer theme={theme} view="portal" />);

        const footer = within(screen.getByRole('contentinfo'));
        expect(footer.getAllByText(site.contact.yayasan, { exact: false }).length).toBeGreaterThan(0);
        for (const u of units) expect(footer.getByRole('link', { name: u.short })).toBeInTheDocument();
    });
});

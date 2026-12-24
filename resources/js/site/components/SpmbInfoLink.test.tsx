import { render } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { Navbar } from './layout';

const original = units.map((u) => u.spmb.status);
const setStatus = (status: 'open' | 'soon' | 'closed') => units.forEach((u) => { u.spmb.status = status; });

afterEach(() => units.forEach((u, i) => { u.spmb.status = original[i]!; }));

const renderPortalNavbar = () => render(<Navbar theme={site.portalTheme} links={[]} view="portal" />);

describe('Navbar portal: satu tautan "Informasi SPMB"', () => {
    for (const status of ['open', 'soon', 'closed'] as const) {
        it(`SPMB ${status}: menu ponsel dan header desktop masing-masing satu tautan, di tab baru`, () => {
            setStatus(status);
            const { container } = renderPortalNavbar();

            const mobile = container.querySelectorAll('#menu-ponsel a');
            const all = Array.from(container.querySelectorAll('a[href="/spmb"]'));

            expect(mobile).toHaveLength(1);
            expect(all).toHaveLength(2);
            for (const link of all) {
                expect(link).toHaveTextContent('Informasi SPMB');
                expect(link).toHaveAttribute('target', '_blank');
                expect(link.getAttribute('rel')).toContain('noopener');
                expect(link).toHaveTextContent('membuka tab baru');
            }
            expect(mobile[0]).toBe(all.find((link) => link.closest('#menu-ponsel')));
            // Tidak ada lagi pemilih enam jenjang.
            expect(container.querySelector('[aria-haspopup="menu"]')).toBeNull();
        });
    }

    it('navbar unit tidak berubah: tanpa tautan "Informasi SPMB"', () => {
        const { container } = render(<Navbar theme={units[0]!.theme} links={[]} view={units[0]!.id} />);

        expect(container.querySelector('a[href="/spmb"]')).toBeNull();
    });
});

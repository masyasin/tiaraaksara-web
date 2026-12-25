import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import App from './App';

describe('App', () => {
    it('merender Portal di host apex (jsdom default: localhost)', () => {
        render(<App />);

        // Navbar portal menampilkan nama brand default "Tiara Aksara" (Brand,
        // bukan judul hero yang berubah-ubah per copywriting).
        expect(screen.getAllByText('Tiara Aksara').length).toBeGreaterThan(0);
        expect(screen.getByRole('heading', { level: 1 })).toBeInTheDocument();
    });

    // Elemen tujuan baru ada setelah React merender, jadi lompatan jangkar bawaan peramban meleset.
    it('menggulir ke bagian yang disebut alamat setelah halaman dirender', () => {
        const scrolled: string[] = [];
        const original = Element.prototype.scrollIntoView;
        Element.prototype.scrollIntoView = function (this: Element) {
            scrolled.push(this.id);
        };
        window.history.replaceState(null, '', '/#jenjang');

        try {
            render(<App />);

            expect(scrolled).toContain('jenjang');
        } finally {
            window.history.replaceState(null, '', '/');
            Element.prototype.scrollIntoView = original;
        }
    });
});

import { render, screen, waitFor } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import App from './App';
import { site } from '@/data/site';
import { units } from '@/data/units';

describe('App', () => {
    afterEach(() => { delete window.__PAGE_DATA__; });

    it('merender Portal di host apex (jsdom default: localhost)', () => {
        render(<App />);

        // Navbar portal menampilkan nama brand default "Tiara Aksara" (Brand,
        // bukan judul hero yang berubah-ubah per copywriting).
        expect(screen.getAllByText('Tiara Aksara').length).toBeGreaterThan(0);
        expect(screen.getByRole('heading', { level: 1 })).toBeInTheDocument();
    });

    it('data halaman teks: kodenya dimuat terpisah lalu dirender', async () => {
        window.__PAGE_DATA__ = {
            site, units,
            page: { view: 'text', slug: 'kurikulum', title: 'Kurikulum', lead: '', html: '<p>Isi kurikulum.</p>', image: null },
        };
        render(<App />);

        expect(await screen.findByText('Isi kurikulum.')).toBeInTheDocument();
        expect(screen.queryByRole('status')).toBeNull();
    });

    // Kode halaman menyusul, jadi efek "muncul saat digulir" harus jalan sesudah isinya ada;
    // tanpa itu elemen `.reveal` tetap tembus pandang.
    it('isi halaman yang dimuat belakangan tetap dimunculkan', async () => {
        const observer = window.IntersectionObserver;
        Reflect.deleteProperty(window, 'IntersectionObserver');
        window.__PAGE_DATA__ = {
            site, units,
            page: { view: 'facilities', items: [{ slug: 'kolam', name: 'Kolam', description: '', units: [], image: null }] },
        };
        // Modul segar: `lazy` yang sudah pernah termuat akan merender langsung dan menyamarkan urutannya.
        vi.resetModules();
        const { default: FreshApp } = await import('./App');

        try {
            render(<FreshApp />);
            const link = await screen.findByRole('link', { name: 'Kolam' });

            await waitFor(() => expect(link.closest('.reveal')).toHaveClass('is-in'));
        } finally {
            window.IntersectionObserver = observer;
        }
    });

    // Token pratinjau dibuka di host apex, jadi jenjangnya dikenali dari datanya.
    it('pratinjau revisi jenjang merender halaman jenjang itu, dengan penandanya', () => {
        window.__PAGE_DATA__ = {
            site, units, preview: true,
            page: {
                view: 'unit', unit: 'sdit', greeting: '', vision: 'Visi dari revisi.', missions: [], graduateProfile: [],
                subjects: [], extracurriculars: [], head: null, staff: [], achievements: [], gallery: [],
            },
        };
        render(<App />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveAccessibleName('SDIT Tiara Aksara');
        expect(screen.getByText('Visi dari revisi.')).toBeInTheDocument();
        expect(screen.getByRole('status')).toHaveTextContent('Pratinjau — belum terbit');
        // Penandanya di luar ThemeScope, tempat `--deep` tidak ada: latarnya harus token `:root`.
        expect(screen.getByRole('status')).toHaveClass('bg-night');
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

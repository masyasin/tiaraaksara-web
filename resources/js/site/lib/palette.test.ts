import { describe, expect, it } from 'vitest';

// `site.css` dan Blade dipindai di Pest (PortalThemeTest): Vitest mengosongkan isi CSS (`css: false`).
const sources = import.meta.glob<string>(['../**/*.{ts,tsx}', '!../**/*.test.*'], {
    query: '?raw',
    import: 'default',
    eager: true,
});

/** Emas lama (token, gradasi, krem keemasan) dan bayangan hijau tua pasangannya. */
const RETIRED = /\bgold\b|\bgilt\b|#e3c98a|#e9d29a|#2b1f08|#f1e0ad|#efdca6|#8f6a28|#a37b33|180 138 60|210 169 85|7,37,25|4,24,16/gi;

describe('palet situs: warna emas sudah dibuang (07 §2.2)', () => {
    it('pindaian memang membaca isi komponen', () => {
        expect(Object.keys(sources).length).toBeGreaterThan(20);
        const layout = Object.entries(sources).find(([file]) => file.endsWith('layout.tsx'));
        expect(layout?.[1]).toContain('export function Navbar');
    });

    it('tidak ada sisa warna emas di kode situs publik', () => {
        const offenders = Object.entries(sources).flatMap(([file, text]) =>
            [...new Set(text.match(RETIRED) ?? [])].map((match) => `${file}: ${match}`),
        );

        expect(offenders).toEqual([]);
    });
});

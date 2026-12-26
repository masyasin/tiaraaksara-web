import { render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { judul } from '@/lib/judul';
import { restoreData } from '@/test/data';
import { Portal } from './Portal';
import { SpmbPage } from './SpmbPage';
import { UnitPage } from './UnitPage';

afterEach(restoreData);

/** Judul yang belum huruf besar-kecil (07 §7). Pertanyaan FAQ tetap kalimat biasa. */
const belumSesuai = () =>
    Array.from(document.querySelectorAll('h1, h2, h3'))
        .filter((h) => !h.closest('#faq h3'))
        .map((h) => h.querySelector('.sr-only')?.textContent ?? h.textContent ?? '')
        .filter((teks) => teks !== judul(teks));

describe('Judul huruf besar-kecil', () => {
    it('beranda, termasuk isi yang diketik pengelola dengan huruf kecil', () => {
        site.heroSlides = [{ title: 'belajar dengan adab', body: 'Isi', image: null, imageMobile: null, link: null }];
        site.news = [{ slug: 'siswa-juara', unit: null, t: 'siswa juara lomba di tangerang', d: 'Ringkasan', image: null }];
        site.programs = [{ t: 'kreativitas seni', items: ['a'], image: null }];
        site.facilities = [{ name: 'ruang kelas', image: null }];
        site.reasons = [{ t: 'lokasi strategis', d: 'Dekat dari rumah' }];
        site.ambulance = { enabled: true, phone: '081111222333', phoneLabel: '0811', text: '' };
        render(<Portal />);

        expect(belumSesuai()).toEqual([]);
        expect(screen.getByRole('heading', { level: 2, name: 'Belajar dengan Adab' })).toBeInTheDocument();
        // Judul yang tidak memakai elemen heading.
        for (const teks of ['Kreativitas Seni', 'Ruang Kelas', 'Lokasi Strategis', 'Program Akademik', 'Program Khusus']) {
            expect(screen.getByText(teks)).toBeInTheDocument();
        }
        expect(screen.getByRole('heading', { name: 'Siswa Juara Lomba di Tangerang' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Kabar Sekolah' })).toBeInTheDocument();
    });

    it.each(units.map((u) => [u.id, u] as const))('halaman jenjang %s', (_id, u) => {
        render(<UnitPage u={u} />);

        expect(belumSesuai()).toEqual([]);
    });

    it('halaman Informasi SPMB', () => {
        render(<SpmbPage />);

        expect(belumSesuai()).toEqual([]);
    });
});

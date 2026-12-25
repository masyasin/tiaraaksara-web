import { describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { buildIndex, search } from './search';

const index = buildIndex({ site, units });
const find = (query: string) => search(index, query);

describe('pencarian situs', () => {
    it('menampilkan halaman dan jenjang saja selagi kotaknya kosong', () => {
        const groups = new Set(find('  ').map((item) => item.group));

        expect([...groups].sort()).toEqual(['Halaman', 'Jenjang']);
    });

    it('menaruh jenjang paling atas saat namanya dicari', () => {
        expect(find('sdit')[0]).toMatchObject({ group: 'Jenjang', title: 'SDIT Tiara Aksara' });
    });

    it('tetap menemukan tanpa tanda petik dan tanda hubung', () => {
        expect(find('alquran').map((item) => item.title)).toContain('TKQ Tiara Aksara');
    });

    it('mensyaratkan semua kata ada', () => {
        expect(find('sentra main').map((item) => item.title)).toContain('Sentra Main');
        expect(find('sentra zzz')).toEqual([]);
    });

    it('mengarahkan program jenjang ke bagian program di subdomainnya', () => {
        expect(find('sentra main')[0]?.href).toMatch(/\/\/tkq\.[^/]+\/#program$/);
    });

    it('ikut mencari isi jawaban tanya jawab', () => {
        const hit = find('huruf latin').find((item) => item.group === 'Tanya Jawab');

        expect(hit?.title).toBe('Apakah anak harus sudah bisa membaca?');
        expect(hit?.href).toMatch(/\/\/tkq\.[^/]+\/#faq$/);
    });

    it('tidak menawarkan bagian beranda yang kosong', () => {
        const empty = buildIndex({ site: { ...site, facilities: [], news: [] }, units });
        const pages = empty.filter((item) => item.group === 'Halaman').map((item) => item.title);

        expect(pages).not.toContain('Fasilitas');
        expect(pages).not.toContain('Kabar Sekolah');
        expect(pages).toContain('Informasi SPMB');
    });

    it('mengarahkan berita ke halaman detailnya, dan "Kabar Sekolah" ke daftar berita', () => {
        const news = [{ slug: 'juara-lomba', unit: 'sdit' as const, t: 'juara lomba sains', d: 'Ringkasan', image: null }];
        const items = buildIndex({ site: { ...site, news }, units });

        expect(search(items, 'juara lomba sains')[0]).toMatchObject({ group: 'Berita', hint: 'SDIT' });
        expect(search(items, 'juara lomba sains')[0]?.href).toMatch(/^https?:\/\/[^/]+\/berita\/juara-lomba$/);
        expect(items.find((item) => item.title === 'Kabar Sekolah')?.href).toMatch(/^https?:\/\/[^/]+\/berita$/);
    });

    it('menawarkan halaman domain utama yang punya isi, dan hanya itu', () => {
        const data = { ...site, nav: { profil: true, fasilitas: true, galeri: false }, pages: [{ slug: 'beasiswa', title: 'Beasiswa' }] };
        const items = buildIndex({ site: data, units });
        const href = (title: string) => items.find((item) => item.group === 'Halaman' && item.title === title)?.href;

        expect(href('Profil Yayasan')).toMatch(/\/profil$/);
        expect(href('Semua Fasilitas')).toMatch(/\/fasilitas$/);
        expect(href('Beasiswa')).toMatch(/\/halaman\/beasiswa$/);
        expect(href('Fasilitas')).toMatch(/\/#fasilitas$/);
        expect(href('Galeri')).toBeUndefined();
        expect(href('Agenda')).toBeUndefined();
    });

    it('memberi setiap hasil kunci yang unik', () => {
        expect(new Set(index.map((item) => item.id)).size).toBe(index.length);
    });
});

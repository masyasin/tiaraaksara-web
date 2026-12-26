import { afterEach, describe, expect, it } from 'vitest';
import { units } from '@/data/units';
import { newsPath, postPath } from './news';
import { newsNav } from './pages';
import { domainFor, hrefFor, resolveView, rootDomain, scrollToId } from './routing';

/** Jenjang beralamat path di domain utama (`/sd`, 03 ADR-009). */
const buka = (path: string) => window.history.replaceState(null, '', path);

afterEach(() => buka('/'));

describe('resolveView', () => {
    it.each([['/tkq', 'tkq'], ['/tk', 'tkit'], ['/sd', 'sdit'], ['/smp/', 'smpit'], ['/smk/berita', 'smkit'], ['/daarel-allaamah/berita/juara', 'pesantren']])(
        'mengenali jenjang dari alamat %s',
        (path, id) => {
            buka(path);
            expect(resolveView()).toBe(id);
        },
    );

    it.each(['/', '/spmb', '/berita/unit/sd', '/sdit', '/halaman/sd'])('%s adalah halaman yayasan', (path) => {
        buka(path);
        expect(resolveView()).toBe('portal');
    });
});

describe('alamat jenjang', () => {
    it('ditaut relatif terhadap domain yang sedang dibuka', () => {
        buka('/sd');
        expect(hrefFor('portal')).toBe('/');
        expect(hrefFor('tkit')).toBe('/tk');
        expect(hrefFor('pesantren')).toBe('/daarel-allaamah');
    });

    it('ditulis lengkap dengan domainnya untuk ditampilkan', () => {
        expect(rootDomain()).toBe(window.location.hostname);
        expect(domainFor('portal')).toBe(rootDomain());
        expect(domainFor('sdit')).toBe(`${rootDomain()}/sd`);
    });
});

describe('tautan berita mengikuti halaman yang dibuka', () => {
    it('di halaman yayasan', () => {
        expect(postPath('juara')).toBe('/berita/juara');
        expect(newsPath(null, 2)).toBe('/berita/halaman/2');
        expect(newsPath('sdit', 1)).toBe('/berita/unit/sd');
    });

    it('di halaman jenjang tetap di bawah path jenjang', () => {
        buka('/sd');

        expect(postPath('juara')).toBe('/sd/berita/juara');
        expect(newsPath(null, 1)).toBe('/sd/berita');
        expect(newsPath(null, 3)).toBe('/sd/berita/halaman/3');
    });

    it('menu halaman berita jenjang menuju bagian di beranda jenjang itu', () => {
        buka('/sd/berita');
        const items = newsNav('sdit');

        expect(items[0]).toMatchObject({ label: 'Beranda', href: '/sd' });
        expect(items.at(-1)).toMatchObject({ label: 'Berita', href: '/sd/berita' });
        expect(items.slice(1, -1).every((item) => item.href?.startsWith('/sd#'))).toBe(true);
        expect(units.find((u) => u.id === 'sdit')?.path).toBe('sd');
    });
});

describe('scrollToId', () => {
    it('tidak melempar bila elemen tujuan tidak ada', () => {
        expect(() => scrollToId('tidak-ada')).not.toThrow();
    });

    it('memanggil scrollIntoView pada elemen yang ditemukan', () => {
        const el = document.createElement('div');
        el.id = 'jenjang';
        el.scrollIntoView = () => {};
        document.body.appendChild(el);

        expect(() => scrollToId('jenjang')).not.toThrow();

        el.remove();
    });
});

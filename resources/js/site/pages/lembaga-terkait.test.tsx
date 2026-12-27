/** Pesantren bernaung di yayasan lain: lima jenjang Tiara Aksara, lalu panel lembaga terkait. */
import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { Footer } from '@/components/layout';
import { HeroSlider } from '@/components/HeroSlider';
import { site } from '@/data/site';
import { affiliates, ownUnits, units } from '@/data/units';
import { buildIndex, search } from '@/lib/search';
import { restoreData, setSpmb } from '@/test/data';
import type { Section } from '@/types/page-data';
import { Portal } from './Portal';
import { SpmbPage } from './SpmbPage';
import { UnitPage } from './UnitPage';

afterEach(restoreData);

const el = (id: string) => document.getElementById(id);
const unit = (id: string) => units.find((u) => u.id === id)!;
const hrefs = (root: HTMLElement) => within(root).queryAllByRole('link').map((a) => a.getAttribute('href'));
const setPanel = (value: Partial<Section>) => {
    site.sections = { ...site.sections, 'lembaga-terkait': { title: '', lead: '', image: null, hidden: false, ...value } };
};
const tanpaBlokPanel = () => {
    const sections = { ...site.sections };
    delete sections['lembaga-terkait'];
    site.sections = sections;
};

describe('pembagian jenjang', () => {
    it('hanya pesantren yang di luar yayasan', () => {
        expect(ownUnits.map((u) => u.id)).toEqual(['tkq', 'tkit', 'sdit', 'smpit', 'smkit']);
        expect(affiliates.map((u) => u.id)).toEqual(['pesantren']);
    });
});

describe('beranda', () => {
    it('seksi jenjang memuat lima pintu tanpa pesantren', () => {
        render(<Portal />);

        const jenjang = within(el('jenjang')!);
        expect(jenjang.getAllByRole('listitem')).toHaveLength(5);
        expect(hrefs(el('jenjang')!)).not.toContain('/daarel-allaamah');
    });

    it('panel pesantren memakai redaksi bawaan bila bloknya belum dibuat', () => {
        tanpaBlokPanel();
        render(<Portal />);

        const panel = within(el('lembaga-terkait')!);
        expect(panel.getByRole('heading', { level: 2 })).toHaveTextContent(unit('pesantren').full);
        expect(el('lembaga-terkait')).toHaveTextContent("bernaung di bawah Yayasan Daar el-'Allaamah, terpisah dari Yayasan Lembaga Islam Tiara Aksara");

        const tombol = panel.getByRole('link', { name: /Kunjungi Website Pesantren/ });
        expect(tombol).toHaveAttribute('href', '/daarel-allaamah');
        expect(tombol).toHaveAttribute('target', '_blank');
        expect(tombol.getAttribute('rel')).toContain('noopener');
    });

    it('judul, redaksi, alamat, dan teks tombol panel bisa diganti dari admin', () => {
        setPanel({ title: 'Pesantren Mitra', lead: 'Redaksi dari admin.', link: 'https://contoh.sch.id', linkLabel: 'Buka situsnya' });
        render(<Portal />);

        const panel = within(el('lembaga-terkait')!);
        expect(panel.getByRole('heading', { level: 2 })).toHaveTextContent('Pesantren Mitra');
        expect(panel.getByText('Redaksi dari admin.')).toBeInTheDocument();
        expect(panel.getByRole('link', { name: /Buka situsnya/ })).toHaveAttribute('href', 'https://contoh.sch.id');
    });

    it('blok draf menyembunyikan panel', () => {
        setPanel({ hidden: true });
        render(<Portal />);

        expect(el('lembaga-terkait')).toBeNull();
    });
});

describe('daftar milik yayasan', () => {
    it('halaman SPMB tidak memuat status pesantren', () => {
        setSpmb('open');
        render(<SpmbPage />);

        const daftar = screen.getByRole('list', { name: 'Status per Jenjang' });
        expect(within(daftar).getAllByRole('listitem')).toHaveLength(5);
        expect(within(daftar).queryByRole('heading', { name: unit('pesantren').name })).toBeNull();
        expect(screen.getByText('Pendaftaran dibuka untuk 5 jenjang')).toBeInTheDocument();
    });

    it('pendaftaran pesantren yang dibuka tidak membuat hero beranda ikut "dibuka"', () => {
        setSpmb('closed');
        unit('pesantren').spmb = { status: 'open', periodLabel: 'SPMB 2030/2031' };
        render(<HeroSlider />);

        expect(screen.getAllByText('Pendaftaran sedang ditutup').length).toBeGreaterThan(0);
        expect(screen.queryByText(/sudah dibuka/)).toBeNull();
    });

    it('footer yayasan menaruh pesantren di "Lembaga Terkait", bukan di "Jenjang"', () => {
        render(<Footer theme={site.portalTheme} view="portal" />);

        const jenjang = screen.getByRole('list', { name: 'Jenjang' });
        const terkait = screen.getByRole('list', { name: 'Lembaga Terkait' });
        expect(hrefs(jenjang)).not.toContain('/daarel-allaamah');
        expect(within(jenjang).getAllByRole('link')).toHaveLength(5);
        expect(within(terkait).getByRole('link', { name: unit('pesantren').name })).toHaveAttribute('href', '/daarel-allaamah');
    });

    it('footer pesantren menyebut sekolah Tiara Aksara sebagai lembaga terkait', () => {
        render(<Footer theme={unit('pesantren').theme} view="pesantren" />);

        expect(screen.queryByRole('list', { name: 'Jenjang' })).toBeNull();
        const terkait = screen.getByRole('list', { name: 'Lembaga Terkait' });
        expect(within(terkait).getAllByRole('link')).toHaveLength(5);
    });

    it('pencarian mengelompokkan pesantren sebagai lembaga terkait, bukan jenjang', () => {
        const awal = search(buildIndex({ site, units }), '');

        expect(awal.filter((i) => i.group === 'Jenjang')).toHaveLength(5);
        expect(awal.filter((i) => i.group === 'Lembaga Terkait').map((i) => i.href)).toEqual(['/daarel-allaamah']);
    });

    it('"Jenjang Lain" di halaman sekolah tidak memuat pesantren', () => {
        render(<UnitPage u={unit('sdit')} />);

        const seksi = screen.getByRole('heading', { name: 'Jenjang Lain di Tiara Aksara' }).closest('section')!;
        expect(within(seksi).getAllByRole('link')).toHaveLength(4);
        expect(hrefs(seksi)).not.toContain('/daarel-allaamah');
    });

    it('halaman pesantren menautkan kelima sekolah Tiara Aksara', () => {
        render(<UnitPage u={unit('pesantren')} />);

        expect(screen.queryByRole('heading', { name: 'Jenjang Lain di Tiara Aksara' })).toBeNull();
        const seksi = screen.getByRole('heading', { name: 'Sekolah Tiara Aksara' }).closest('section')!;
        expect(within(seksi).getAllByRole('link')).toHaveLength(5);
    });
});

import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { NewsShell } from '@/components/NewsShell';
import { RegisterButton } from '@/components/RegisterButton';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { responsiveImage, restoreData, setSpmb } from '@/test/data';
import { UnitPage } from './UnitPage';

afterEach(restoreData);

const sdit = () => units.find((u) => u.id === 'sdit')!;
const panel = () => within(document.getElementById('spmb')!);

describe('Halaman unit — foto dari data', () => {
    it('hero, program, panel SPMB, dan kartu jenjang lain memakai foto unit', () => {
        units.forEach((u) => {
            u.images = { model: responsiveImage(`${u.id}-model`), hero2: responsiveImage(`${u.id}-dua`), hero3: responsiveImage(`${u.id}-tiga`) };
        });
        render(<UnitPage u={sdit()} />);

        expect(screen.getByRole('img', { name: 'Alt sdit-model' })).toHaveAttribute('srcset', sdit().images.model!.srcset);
        expect(screen.getByRole('img', { name: 'Alt sdit-dua' })).toHaveAttribute('src', '/storage/1/conversions/sdit-dua-1600.webp');
        // Dua di seksi program (desktop & ponsel) dan satu di panel SPMB.
        expect(screen.getAllByRole('img', { name: 'Alt sdit-tiga' })).toHaveLength(3);
        expect(screen.getByRole('img', { name: 'Alt tkq-model' })).toBeInTheDocument();
    });

    it('tanpa foto: placeholder bernama', () => {
        units.forEach((u) => { u.images = { model: null, hero2: null, hero3: null }; });
        render(<UnitPage u={sdit()} />);

        expect(screen.getByRole('img', { name: 'Siswa SDIT Tiara Aksara (foto menyusul)' })).toBeInTheDocument();
        expect(screen.getByRole('img', { name: 'Kegiatan belajar SDIT Tiara Aksara (foto menyusul)' })).toBeInTheDocument();
    });
});

describe('Halaman unit — nomor WhatsApp jenjang', () => {
    const nomorChat = () => Array.from(document.querySelectorAll<HTMLAnchorElement>('a[href^="https://wa.me/"]'), (a) => new URL(a.href).pathname.slice(1));
    const kontak = () => within(document.getElementById('kontak')!);
    const isiNomor = () => Object.assign(sdit(), { whatsapp: '6281299990000', whatsappLabel: '0812 9999 0000' });

    // `restoreData` tidak membuang kunci yang baru ditambahkan.
    afterEach(() => {
        delete sdit().whatsapp;
        delete sdit().whatsappLabel;
    });

    it('semua tombol chat dan baris kontak memakai nomor jenjang itu', () => {
        setSpmb('closed');
        isiNomor();
        render(<UnitPage u={sdit()} />);

        expect(nomorChat().length).toBeGreaterThan(3);
        expect(new Set(nomorChat())).toEqual(new Set(['6281299990000']));
        expect(kontak().getByText('0812 9999 0000')).toBeInTheDocument();
    });

    it('tanpa nomor sendiri, jenjang memakai nomor yayasan', () => {
        setSpmb('closed');
        render(<UnitPage u={sdit()} />);

        expect(new Set(nomorChat())).toEqual(new Set([site.contact.whatsapp]));
        expect(kontak().getByText(site.contact.whatsappLabel)).toBeInTheDocument();
    });

    it('halaman berita jenjang: tombol chat memakai nomor dan nama jenjang itu', () => {
        isiNomor();
        render(<NewsShell view="sdit"><p>Berita</p></NewsShell>);

        expect(new Set(nomorChat())).toEqual(new Set(['6281299990000']));
        expect(decodeURIComponent(screen.getByRole('link', { name: /Chat kami lewat WhatsApp/ }).getAttribute('href')!)).toContain(sdit().name);
    });

    it('nomor yayasan kosong, jenjang bernomor sendiri tetap punya tombol chat', () => {
        const { contact } = site;
        site.contact = { ...contact, whatsapp: '' };
        isiNomor();
        render(<UnitPage u={sdit()} />);

        expect(screen.getByRole('link', { name: /Chat kami lewat WhatsApp/ }).getAttribute('href')).toContain('wa.me/6281299990000');
    });

    it('di portal, "Tanya panitia" jenjang yang ditutup menuju nomor jenjang itu', () => {
        setSpmb('closed');
        isiNomor();
        render(<RegisterButton unit="sdit" src="unit-card" />);

        expect(nomorChat()).toEqual(['6281299990000']);
    });
});

describe('Halaman unit — ikon butir', () => {
    it('pilar dan program: ikon tanpa pembungkus, warnanya bergiliran', () => {
        render(<UnitPage u={sdit()} />);

        for (const id of ['profil', 'program']) {
            const cards = Array.from(document.getElementById(id)!.querySelectorAll<HTMLElement>('[data-butir]'));
            expect(cards.length).toBeGreaterThan(1);
            cards.forEach((card) => expect(card.querySelector('svg')!.parentElement).toBe(card));
            expect(new Set(cards.map((card) => card.style.getPropertyValue('--brand-light'))).size).toBe(Math.min(cards.length, 4));
        }
    });
});

describe('Halaman unit — kartu jenjang bermerek sendiri', () => {
    it('hanya memakai warna dari palet jenjang itu, dan tetap bergiliran', () => {
        const pesantren = units.find((u) => u.id === 'pesantren')!;
        pesantren.theme = { ...pesantren.theme, brand: '0 112 110', accent: '146 220 107' };
        pesantren.sections = { identitas: { title: "Daar el-'Allaamah", lead: 'Pondok Pesantren', image: responsiveImage('logo-daar'), hidden: false } };
        render(<UnitPage u={pesantren} />);

        for (const id of ['profil', 'program']) {
            const warna = Array.from(document.getElementById(id)!.querySelectorAll<HTMLElement>('[data-butir]'), (card) => card.style.getPropertyValue('--brand-light'));
            expect(new Set(warna)).toEqual(new Set(['0 112 110', '80 121 59']));
        }
    });
});

describe('Halaman unit — jenjang tanpa foto potong', () => {
    const pesantren = () => units.find((u) => u.id === 'pesantren')!;

    it('lengkung hero diisi foto kegiatannya, tidak dibiarkan kosong dan tidak digandakan', () => {
        pesantren().images = { model: null, hero2: responsiveImage('asrama'), hero3: null };
        render(<UnitPage u={pesantren()} />);

        expect(screen.getAllByRole('img', { name: 'Alt asrama' })).toHaveLength(1);
        expect(screen.queryByRole('img', { name: 'Siswa Pesantren Tiara Aksara (foto menyusul)' })).toBeNull();
        expect(screen.queryByRole('img', { name: 'Kegiatan belajar Pesantren Tiara Aksara (foto menyusul)' })).toBeNull();
    });

    it('kartu "jenjang lain" juga memakai foto kegiatannya', () => {
        units.find((u) => u.id === 'smkit')!.images = { model: null, hero2: responsiveImage('asrama'), hero3: null };
        render(<UnitPage u={sdit()} />);

        expect(screen.getByRole('img', { name: 'Alt asrama' })).toBeInTheDocument();
    });
});

describe('Halaman unit — panel SPMB mengikuti status jenjangnya', () => {
    it('jenjang tutup walau jenjang lain buka: "sedang ditutup"', () => {
        setSpmb('open');
        sdit().spmb = { status: 'closed', periodLabel: 'SPMB 2030/2031' };
        render(<UnitPage u={sdit()} />);

        expect(panel().getByRole('heading', { level: 2 })).toHaveTextContent('Pendaftaran Sedang Ditutup');
    });

    it('jenjang buka: "sudah dibuka" dengan tahun periodenya, alur dari data', () => {
        setSpmb('closed');
        sdit().spmb = { status: 'open', periodLabel: 'SPMB 2032/2033' };
        site.spmbSteps = ['Langkah tunggal'];
        render(<UnitPage u={sdit()} />);

        expect(panel().getByRole('heading', { level: 2 })).toHaveTextContent('Pendaftaran 2032/2033 Sudah Dibuka');
        expect(panel().getAllByRole('listitem')).toHaveLength(1);
        expect(panel().getByText('Langkah tunggal')).toBeInTheDocument();
        const wa = panel().getByRole('link', { name: 'Tanya lewat WhatsApp' });
        expect(decodeURIComponent(wa.getAttribute('href')!)).toContain(`SPMB 2032 ${sdit().name}`);
    });

    it('segera: judul "segera dibuka"', () => {
        sdit().spmb = { status: 'soon', periodLabel: 'SPMB 2030/2031' };
        render(<UnitPage u={sdit()} />);

        expect(panel().getByRole('heading', { level: 2 })).toHaveTextContent('Pendaftaran 2030/2031 Segera Dibuka');
    });

    it('tanpa langkah: daftar alur tidak dirender; saat tutup tidak menyebut kursi terbatas', () => {
        site.spmbSteps = [];
        sdit().spmb = { status: 'closed', periodLabel: '' };
        render(<UnitPage u={sdit()} />);

        expect(panel().queryByRole('list')).toBeNull();
        expect(panel().queryByText(/terbatas/)).toBeNull();
    });
});

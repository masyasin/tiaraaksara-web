/** Teks dan seksi beranda, halaman jenjang, dan SPMB datang dari admin (rancangan §5). */
import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { responsiveImage, restoreData } from '@/test/data';
import type { Section, SectionKey, UnitExtra } from '@/types/page-data';
import { Portal } from './Portal';
import { SpmbPage } from './SpmbPage';
import { UnitPage } from './UnitPage';

afterEach(restoreData);

const el = (id: string) => document.getElementById(id);
const sdit = () => units.find((u) => u.id === 'sdit')!;
const draft: Section = { title: '', lead: '', image: null, hidden: true };
const setSection = (key: SectionKey, value: Partial<Section>) => {
    site.sections = { ...site.sections, [key]: { ...site.sections[key]!, ...value } };
};

describe('beranda', () => {
    it('memakai judul dan pengantar seksi dari admin', () => {
        setSection('jenjang', { title: 'pintu baru', lead: 'Pengantar dari admin.' });
        render(<Portal />);

        const jenjang = within(el('jenjang')!);
        expect(jenjang.getByRole('heading', { level: 2 })).toHaveTextContent('Pintu Baru');
        expect(jenjang.getByText('Pengantar dari admin.')).toBeInTheDocument();
    });

    it('seksi draf hilang beserta menunya', () => {
        site.sections = { ...site.sections, sambutan: draft, fasilitas: draft };
        render(<Portal />);

        expect(el('tentang')).toBeNull();
        expect(el('fasilitas')).toBeNull();
        const nav = within(document.querySelector('header nav')!);
        expect(nav.queryByRole('button', { name: 'Profil' })).toBeNull();
        expect(nav.queryByRole('button', { name: 'Fasilitas' })).toBeNull();
        expect(nav.getByRole('button', { name: 'Jenjang' })).toBeInTheDocument();
    });

    it('halaman profil terbit: menu dan seksi tentang menautkannya', () => {
        site.nav = { ...site.nav, profil: true };
        render(<Portal />);

        expect(within(document.querySelector('header nav')!).getByRole('link', { name: 'Profil' })).toHaveAttribute('href', '/profil');
        expect(within(el('tentang')!).getByRole('link', { name: 'Baca profil yayasan' })).toHaveAttribute('href', '/profil');
    });

    it('paragraf berpetik pada sambutan tampil sebagai kutipan, dengan nama ketua', () => {
        setSection('sambutan', { title: 'Judul', lead: 'Paragraf biasa.\n\n“Kutipan ketua.”' });
        render(<Portal />);

        const tentang = el('tentang')!;
        expect(tentang.querySelector('blockquote')).toHaveTextContent('“Kutipan ketua.”');
        expect(within(tentang).getByText(site.chairman!.name)).toBeInTheDocument();
    });

    it('cerita yayasan menampilkan foto utama dan foto tambahannya', () => {
        setSection('sambutan', { image: responsiveImage('wisuda') });
        site.sambutanPhotos = [responsiveImage('umroh'), responsiveImage('siswa')];
        render(<Portal />);

        const alts = within(el('tentang')!).getAllByRole('img').map((img) => img.getAttribute('alt'));
        expect(alts).toEqual(['Alt wisuda', 'Alt umroh', 'Alt siswa']);
    });

    it('sambutan ketua tampil sebagai seksi sendiri, dan namanya tidak diulang di cerita yayasan', () => {
        site.sections = { ...site.sections, 'sambutan-ketua': { title: 'Selayang Pandang', lead: 'Kalimat sambutan contoh.', image: responsiveImage('ketua'), hidden: false } };
        site.nav = { ...site.nav, profil: true };
        render(<Portal />);

        const sambutan = within(el('sambutan')!);
        expect(sambutan.getByRole('heading', { level: 2 })).toHaveTextContent('Selayang Pandang');
        expect(sambutan.getByText('Kalimat sambutan contoh.')).toBeInTheDocument();
        expect(sambutan.getByText(site.chairman!.name)).toBeInTheDocument();
        expect(sambutan.getByRole('img', { name: 'Alt ketua' })).toBeInTheDocument();
        expect(sambutan.getByRole('link', { name: 'Baca sambutan lengkap' })).toHaveAttribute('href', '/profil');
        expect(within(el('tentang')!).queryByText(site.chairman!.name)).toBeNull();
    });

    it('tanpa kata sambutan, seksi sambutan ketua tidak ada', () => {
        render(<Portal />);

        expect(el('sambutan')).toBeNull();
    });

    it('pimpinan diambil dari data staf; kosong berarti tanpa seksi', () => {
        site.leaders = [{ name: 'Pak Kepala', position: 'Kepala SDIT', units: ['sdit'], image: responsiveImage('kepala') }];
        const { unmount } = render(<Portal />);
        expect(within(el('pimpinan')!).getByText('Pak Kepala')).toBeInTheDocument();
        unmount();

        site.leaders = [];
        render(<Portal />);
        expect(el('pimpinan')).toBeNull();
    });

    it('prestasi, galeri, dan agenda tampil hanya bila ada isinya', () => {
        const { unmount } = render(<Portal />);
        expect(el('prestasi')).toBeNull();
        expect(el('agenda')).toBeNull();
        unmount();

        site.achievements = [{ title: 'juara satu', description: '', level: 'Kota', year: 2026, unit: 'sdit', image: null }];
        site.events = [{ title: 'penerimaan rapor', description: '', dateLabel: '2 Januari 2027', location: '', unit: null, image: null }];
        site.gallery = [{ image: responsiveImage('foto'), album: 'wisuda', title: 'Wisuda' }];
        site.nav = { ...site.nav, galeri: true };
        render(<Portal />);

        expect(within(el('prestasi')!).getByRole('heading', { name: 'Juara Satu' })).toBeInTheDocument();
        expect(within(el('prestasi')!).getByRole('link', { name: 'Lihat semua prestasi' })).toHaveAttribute('href', '/prestasi');
        expect(within(el('agenda')!).getByRole('heading', { name: 'Penerimaan Rapor' })).toBeInTheDocument();
        expect(within(el('kehidupan')!).getByRole('img', { name: 'Alt foto' }).closest('a')).toHaveAttribute('href', '/galeri/wisuda');
        expect(within(el('kehidupan')!).getByRole('link', { name: 'Lihat semua foto' })).toHaveAttribute('href', '/galeri');
    });

    it('pita, kurikulum, video, dan logo mengikuti data; yang kosong tidak tampil', () => {
        site.ribbon = [];
        site.curriculum = [];
        site.videos = [];
        site.partners = { ptn: [], industri: [{ name: 'mitra baru', image: null, url: 'https://contoh.id' }], strategis: [] };
        render(<Portal />);

        expect(screen.queryByLabelText('Keunggulan Tiara Aksara')).toBeNull();
        expect(el('kurikulum')).toBeNull();
        expect(el('video')).toBeNull();
        expect(el('logo')).toBeNull();
        expect(screen.getByRole('link', { name: 'mitra baru' })).toHaveAttribute('href', 'https://contoh.id');
    });
});

const extra = (value: Partial<UnitExtra> = {}): UnitExtra => ({
    view: 'unit', unit: 'sdit', greeting: '', vision: '', missions: [], graduateProfile: [], subjects: [],
    extracurriculars: [], head: null, staff: [], achievements: [], gallery: [], ...value,
});

describe('halaman jenjang', () => {
    it('tanpa isi tambahan tidak merender seksi kosong', () => {
        render(<UnitPage u={sdit()} extra={extra()} />);

        for (const id of ['sambutan', 'visi', 'lulusan', 'pelajaran', 'guru', 'prestasi', 'galeri']) expect(el(id)).toBeNull();
    });

    it('sambutan pesantren berjudul "Sambutan Pengasuh", sesuai jabatan di profilnya', () => {
        render(<UnitPage u={units.find((u) => u.id === 'pesantren')!} extra={extra({ unit: 'pesantren', greeting: 'Selamat datang.' })} />);

        expect(within(el('sambutan')!).getByRole('heading', { name: 'Sambutan Pengasuh' })).toBeInTheDocument();
    });

    it('jenjang dengan merek sendiri tidak membawa pengunjung ke halaman galeri dan prestasi yayasan', () => {
        const pesantren = units.find((u) => u.id === 'pesantren')!;
        pesantren.sections = { ...pesantren.sections, identitas: { title: "Daar el-'Allaamah", lead: 'Pondok Pesantren', image: responsiveImage('logo-daar'), hidden: false } };
        const foto = responsiveImage('foto');

        render(<UnitPage u={pesantren} extra={extra({
            unit: 'pesantren',
            achievements: [{ title: 'juara', description: '', level: '', year: null, unit: 'pesantren', image: null }],
            gallery: [{ image: foto, album: 'rancangan', title: 'Rancangan' }],
        })} />);

        expect(within(el('galeri')!).queryByRole('link', { name: 'Lihat semua foto' })).toBeNull();
        expect(within(el('prestasi')!).queryByRole('link', { name: 'Lihat semua prestasi' })).toBeNull();
        // Ctrl+klik membuka berkas fotonya, bukan halaman album bermerek yayasan.
        expect(within(el('galeri')!).getByRole('img', { name: 'Alt foto' }).closest('a')).toHaveAttribute('href', foto.src);
    });

    const tanyaJawab = (jumlah: number) => {
        const u = sdit();
        u.faq = Array.from({ length: jumlah }, (_, i) => ({ q: `Pertanyaan ${i + 1}?`, a: `Jawaban ${i + 1}.` }));
        render(<UnitPage u={u} extra={extra()} />);

        return { faq: within(el('faq')!), kolom: el('faq')!.querySelectorAll<HTMLElement>('[data-faq-column]') };
    };

    it('tanya jawab yang panjang dibagi dua kolom, dan ajakan WhatsApp mengisi sela kolom kedua', () => {
        const { faq, kolom } = tanyaJawab(9);

        expect(kolom).toHaveLength(2);
        expect(within(kolom[1]!).getByRole('link', { name: 'Tanya lewat WhatsApp' })).toBeInTheDocument();
        // Jawaban yang terbuka dari awal membuat kedua kolom timpang.
        expect(faq.getByRole('button', { name: 'Pertanyaan 1?' })).toHaveAttribute('aria-expanded', 'false');
    });

    it('tanya jawab yang pendek tetap satu kolom dengan jawaban pertama terbuka', () => {
        const { faq, kolom } = tanyaJawab(5);

        expect(kolom).toHaveLength(1);
        expect(within(kolom[0]!).queryByRole('link', { name: 'Tanya lewat WhatsApp' })).toBeNull();
        expect(faq.getByRole('link', { name: 'Tanya lewat WhatsApp' })).toBeInTheDocument();
        expect(faq.getByRole('button', { name: 'Pertanyaan 1?' })).toHaveAttribute('aria-expanded', 'true');
    });

    it('menampilkan sambutan, visi misi, lulusan, pelajaran, ekskul, guru, prestasi, dan galeri', () => {
        const person = { name: 'Bu Kepala', position: 'Kepala SDIT', units: ['sdit' as const], image: null };
        render(<UnitPage u={sdit()} extra={extra({
            greeting: 'Selamat datang.', vision: 'Visi kami.', missions: ['Misi satu'], graduateProfile: ['Jujur'], subjects: ['Matematika'],
            extracurriculars: [{ name: 'Pramuka', type: 'wajib' }, { name: 'Silat', type: 'pilihan' }],
            head: person, staff: [{ ...person, name: 'Pak Guru', position: 'Wali kelas' }],
            achievements: [{ title: 'juara', description: '', level: '', year: null, unit: 'sdit', image: null }],
            gallery: [{ image: responsiveImage('foto'), album: 'outing', title: 'Outing' }],
        })} />);

        expect(within(el('sambutan')!).getByRole('heading', { name: 'Sambutan Kepala SDIT' })).toBeInTheDocument();
        expect(within(el('sambutan')!).getByText('Bu Kepala')).toBeInTheDocument();
        expect(within(el('visi')!).getByText('Visi kami.')).toBeInTheDocument();
        expect(within(el('visi')!).getByText('Misi satu')).toBeInTheDocument();
        expect(within(el('lulusan')!).getByText('Jujur')).toBeInTheDocument();
        expect(within(el('pelajaran')!).getByRole('heading', { name: 'Wajib' })).toBeInTheDocument();
        expect(within(el('pelajaran')!).getByText('Silat')).toBeInTheDocument();
        expect(within(el('guru')!).getByText('Pak Guru')).toBeInTheDocument();
        expect(within(el('prestasi')!).getByRole('heading', { name: 'Juara' })).toBeInTheDocument();
        // Album ada di domain utama.
        expect(within(el('galeri')!).getByRole('img', { name: 'Alt foto' }).closest('a')?.getAttribute('href')).toMatch(/\/galeri\/outing$/);
    });

    it('kartu guru yang tidak memenuhi satu baris tetap di tengah', () => {
        const person = { name: 'Bu Guru', position: 'Guru', units: ['tkq' as const], image: null };
        render(<UnitPage u={sdit()} extra={extra({ staff: [person] })} />);

        const butir = within(el('guru')!).getByText('Bu Guru').closest('li')!;
        // Lebarnya tetap seukuran satu dari lima kolom di layar lebar.
        expect(butir).toHaveClass('lg:w-[calc((100%-96px)/5)]');
        expect(butir.parentElement).toHaveClass('flex', 'flex-wrap', 'justify-center');
    });

    it('kartu prestasi yang tidak memenuhi satu baris tetap di tengah', () => {
        render(<UnitPage u={sdit()} extra={extra({ achievements: [{ title: 'juara', description: '', level: '', year: null, unit: 'sdit', image: null }] })} />);

        const butir = within(el('prestasi')!).getByRole('heading', { name: 'Juara' }).closest('li')!;
        expect(butir).toHaveClass('lg:w-[calc((100%-40px)/3)]');
        expect(butir.parentElement).toHaveClass('flex', 'flex-wrap', 'justify-center');
    });

    it('seksi draf hilang beserta menunya, dan {jam} diganti jam layanan', () => {
        const u = sdit();
        u.sections = { ...u.sections, keseharian: draft };
        const { unmount } = render(<UnitPage u={u} />);

        expect(el('keseharian')).toBeNull();
        expect(within(document.querySelector('header nav')!).queryByRole('button', { name: 'Keseharian' })).toBeNull();
        expect(within(el('faq')!).getByText(new RegExp(site.contact.hours))).toBeInTheDocument();
        expect(screen.queryByText(/\{jam\}/)).toBeNull();
        unmount();
    });
});

describe('halaman SPMB', () => {
    it('memakai teks seksi spmb, dan banyak brosur menuju daftar unduhan', () => {
        setSection('spmb', { title: 'penerimaan murid', lead: 'Pengantar SPMB dari admin.' });
        const file = { title: 'Brosur', period: '', url: 'https://drive.google.com/a', unit: null };
        site.downloads = [file, { ...file, url: 'https://drive.google.com/b' }];
        render(<SpmbPage />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Penerimaan Murid');
        expect(screen.getByText('Pengantar SPMB dari admin.')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Brosur dan biaya' })).toHaveAttribute('href', '/unduhan');
    });

    it('tanpa unduhan tidak menawarkan brosur', () => {
        site.downloads = [];
        render(<SpmbPage />);

        expect(screen.queryByRole('link', { name: 'Brosur dan biaya' })).toBeNull();
    });
});

import { act, fireEvent, render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { site } from '@/data/site';
import { ownUnits, units } from '@/data/units';
import { responsiveImage, restoreData, setSpmb } from '@/test/data';
import { Portal } from './Portal';

afterEach(restoreData);

const section = (id: string) => document.getElementById(id);
const navButton = (name: string) => screen.queryAllByRole('button', { name });

describe('Portal — seksi testimoni', () => {
    it('tampil bila ada testimoni terbit', () => {
        render(<Portal />);

        expect(screen.getByRole('button', { name: 'Testimoni berikutnya' })).toBeInTheDocument();
    });

    // BR-004: testimoni tanpa izin tertulis tetap draft, jadi daftar terbit bisa kosong.
    it('disembunyikan seluruhnya bila belum ada yang terbit', () => {
        site.testimonials = [];

        render(<Portal />);

        expect(screen.queryByRole('button', { name: 'Testimoni berikutnya' })).not.toBeInTheDocument();
        expect(screen.queryByText('1 / 0')).not.toBeInTheDocument();
    });
});

describe('Portal — angka', () => {
    it('memberi tiap angka warnanya sendiri', () => {
        render(<Portal />);

        const cards = within(section('angka')!).getAllByRole('term').map((term) => term.parentElement!);
        const colors = cards.map((card) => card.style.getPropertyValue('--brand-light'));

        expect(cards.length).toBeGreaterThan(1);
        expect(colors).not.toContain('');
        expect(new Set(colors).size).toBe(cards.length);
    });
});

describe('Portal — fasilitas dari data', () => {
    it('merender nama dan foto fasilitas dari data', () => {
        site.facilities = [
            { name: 'Aula serbaguna', image: responsiveImage('aula') },
            { name: 'Kebun sekolah', image: null },
        ];
        render(<Portal />);

        const gallery = within(section('fasilitas')!);
        expect(gallery.getAllByRole('figure')).toHaveLength(2);
        const img = gallery.getByRole('img', { name: 'Alt aula' });
        expect(img).toHaveAttribute('src', '/storage/1/conversions/aula-1600.webp');
        expect(img).toHaveAttribute('srcset', site.facilities[0]!.image!.srcset);
        expect(img.getAttribute('sizes')).toBeTruthy();
        expect(img).toHaveAttribute('width', '1600');
        expect(img).toHaveAttribute('height', '1200');
        expect(gallery.getByRole('img', { name: 'Kebun sekolah (foto menyusul)' })).toBeInTheDocument();
    });

    it('tanpa fasilitas unggulan: seksi dan menunya hilang', () => {
        site.facilities = [];
        render(<Portal />);

        expect(section('fasilitas')).toBeNull();
        expect(navButton('Fasilitas')).toHaveLength(0);
    });
});

describe('Portal — kegiatan dari data', () => {
    it('merender semua program beserta fotonya', () => {
        site.programs = Array.from({ length: 5 }, (_, i) => ({ t: `Kegiatan ${i + 1}`, items: ['a', 'b'], image: responsiveImage(`act-${i + 1}`) }));
        render(<Portal />);

        const activities = within(section('kehidupan')!);
        expect(activities.getAllByRole('figure')).toHaveLength(5);
        expect(activities.getByText('Kegiatan 5')).toBeInTheDocument();
        expect(activities.getByRole('img', { name: 'Alt act-5' })).toBeInTheDocument();
    });

    it('tanpa program: seksi dan menunya hilang', () => {
        site.programs = [];
        render(<Portal />);

        expect(section('kehidupan')).toBeNull();
        expect(navButton('Kegiatan')).toHaveLength(0);
    });
});

describe('Portal — berita dari data', () => {
    it('berjudul "Kabar Sekolah"', () => {
        render(<Portal />);

        expect(within(section('berita')!).getByRole('heading', { level: 2 })).toHaveTextContent('Kabar Sekolah');
    });

    it('berita yayasan berlabel "Yayasan", berita jenjang memakai nama jenjangnya', () => {
        site.news = [
            { slug: 'kabar-yayasan', unit: null, t: 'Kabar yayasan', d: 'Ringkasan', image: responsiveImage('berita') },
            { slug: 'kabar-sdit', unit: 'sdit', t: 'Kabar SDIT', d: 'Ringkasan', image: null },
        ];
        render(<Portal />);

        const news = within(section('berita')!);
        expect(news.getByRole('link', { name: /Kabar Yayasan/ })).toHaveTextContent('Yayasan');
        expect(news.getByRole('link', { name: /Kabar SDIT/ })).toHaveTextContent('SDIT Tiara Aksara');
        expect(news.getByRole('img', { name: 'Alt berita' })).toHaveAttribute('srcset', site.news[0]!.image!.srcset);
        expect(news.getByRole('img', { name: 'Kabar SDIT (foto menyusul)' })).toBeInTheDocument();
    });

    it('tiap berita menuju halaman detailnya, ditambah tautan ke daftar berita', () => {
        site.news = [{ slug: 'kabar-sdit', unit: 'sdit', t: 'Kabar SDIT', d: 'Ringkasan', image: null }];
        render(<Portal />);

        const hrefs = within(section('berita')!).getAllByRole('link').map((a) => a.getAttribute('href'));
        expect(hrefs).toEqual(['/berita/kabar-sdit', '/berita']);
    });

    it('tanpa berita: seksi dan menunya hilang', () => {
        site.news = [];
        render(<Portal />);

        expect(section('berita')).toBeNull();
        expect(navButton('Berita')).toHaveLength(0);
    });
});

describe('Portal — ikon butir', () => {
    it.each(['alasan', 'kurikulum'])('seksi %s: tiap butir punya ikonnya sendiri', (id) => {
        render(<Portal />);

        const icons = Array.from(section(id)!.querySelectorAll('li svg'), (svg) => svg.getAttribute('class'));
        expect(icons.length).toBe(section(id)!.querySelectorAll('li').length);
        expect(new Set(icons).size).toBe(icons.length);
    });

    it.each(['alasan', 'kurikulum'])('seksi %s: ikon tanpa pembungkus', (id) => {
        render(<Portal />);

        section(id)!.querySelectorAll('li').forEach((card) => expect(card.querySelector('svg')!.parentElement).toBe(card));
    });

    it('warna kartu bergiliran: yang bersebelahan maupun yang di bawahnya tidak sama', () => {
        render(<Portal />);
        const warna = Array.from(section('alasan')!.querySelectorAll<HTMLElement>('li'), (card) => card.style.getPropertyValue('--soft-light'));

        expect(new Set(warna).size).toBeGreaterThanOrEqual(4);
        warna.forEach((satu, i) => {
            expect(satu).not.toBe(warna[i + 1]);
            expect(satu).not.toBe(warna[i + 5]);
        });
    });
});

describe('Portal — tombol geser fasilitas', () => {
    const kotak = () => within(section('fasilitas')!).getByRole('button', { name: 'Fasilitas berikutnya' }).parentElement!;
    const fasilitas = (n: number) => Array.from({ length: n }, (_, i) => ({ name: `Ruang ${i}`, image: null }));

    it('disembunyikan di layar lebar bila semua kartu sudah terlihat', () => {
        site.facilities = fasilitas(4);
        render(<Portal />);

        expect(kotak()).toHaveClass('lg:hidden');
    });

    it('tampil bila ada yang bisa digeser', () => {
        site.facilities = fasilitas(5);
        render(<Portal />);

        expect(kotak()).not.toHaveClass('lg:hidden');
    });
});

describe('Portal — berita bisa digeser', () => {
    const banyak = () => Array.from({ length: 9 }, (_, i) => ({ slug: `kabar-${i}`, unit: null, t: `Kabar ${i}`, d: 'Ringkasan', image: null }));
    const originalMatchMedia = window.matchMedia;
    const originalScrollTo = HTMLElement.prototype.scrollTo;

    afterEach(() => {
        window.matchMedia = originalMatchMedia;
        HTMLElement.prototype.scrollTo = originalScrollTo;
        vi.useRealTimers();
    });

    it('semua berita dari server tampil, dengan tombol sebelumnya dan berikutnya', () => {
        site.news = banyak();
        render(<Portal />);

        const news = within(section('berita')!);
        expect(news.getByRole('button', { name: 'Berita sebelumnya' })).toBeInTheDocument();
        expect(news.getByRole('button', { name: 'Berita berikutnya' })).toBeInTheDocument();
        expect(news.getAllByRole('link').map((a) => a.getAttribute('href')))
            .toEqual([...site.news.map((n) => `/berita/${n.slug}`), '/berita']);
    });

    it('bergeser sendiri, dan berhenti selagi disorot', () => {
        const scrollTo = vi.fn();
        HTMLElement.prototype.scrollTo = scrollTo;
        vi.useFakeTimers();
        site.news = banyak();
        site.facilities = [];
        render(<Portal />);
        const row = within(section('berita')!).getByLabelText('Daftar berita terbaru');

        act(() => { vi.advanceTimersByTime(4000); });
        expect(scrollTo).toHaveBeenCalled();

        scrollTo.mockClear();
        fireEvent.pointerEnter(row);
        act(() => { vi.advanceTimersByTime(12000); });
        expect(scrollTo).not.toHaveBeenCalled();
    });

    it('gerak dikurangi: tidak bergeser sendiri', () => {
        window.matchMedia = vi.fn().mockImplementation((query: string) => ({
            matches: query.includes('prefers-reduced-motion'), media: query, addEventListener: vi.fn(), removeEventListener: vi.fn(),
        }));
        const scrollTo = vi.fn();
        HTMLElement.prototype.scrollTo = scrollTo;
        vi.useFakeTimers();
        site.news = banyak();
        render(<Portal />);

        act(() => { vi.advanceTimersByTime(12000); });
        expect(scrollTo).not.toHaveBeenCalled();
    });
});

describe('Portal — ambulans dari data', () => {
    const heading = () => screen.queryByRole('heading', { name: /Ambulans Gratis/ });

    it('telepon dan teks tombol dari data', () => {
        site.ambulance = { enabled: true, phone: '6281111222333', phoneLabel: '0811 1122 2333', text: 'Panggil ambulans' };
        render(<Portal />);

        const link = screen.getByRole('link', { name: 'Panggil ambulans' });
        expect(link.getAttribute('href')).toMatch(/^https:\/\/wa\.me\/6281111222333\?text=/);
        expect(screen.getByText('0811 1122 2333')).toBeInTheDocument();
    });

    it('nomor lokal dari admin dibentuk ke format WhatsApp', () => {
        site.ambulance = { enabled: true, phone: '0811-1122 2333', phoneLabel: '0811-1122 2333', text: '' };
        render(<Portal />);

        const link = screen.getByRole('link', { name: 'Hubungi 0811-1122 2333' });
        expect(link.getAttribute('href')).toMatch(/^https:\/\/wa\.me\/6281111222333\?text=/);
    });

    it('dimatikan: kartu hilang', () => {
        site.ambulance = { ...site.ambulance, enabled: false };
        render(<Portal />);

        expect(heading()).toBeNull();
    });

    it('tanpa nomor: kartu hilang, bukan tautan rusak', () => {
        site.ambulance = { enabled: true, phone: '', phoneLabel: '', text: 'Panggil ambulans' };
        render(<Portal />);

        expect(heading()).toBeNull();
    });
});

describe('Portal — susunan beranda (rancangan §5.1)', () => {
    const denganAgenda = () => {
        site.events = [{ title: 'Penerimaan rapor', description: '', dateLabel: '2 Januari 2027', location: '', unit: null, image: null }];
    };

    // Cerita yayasan sesudah angka; kabar dan agenda sesudah pilihan jenjang (keputusan engineer, 26 Des 2026).
    it('urutan seksi tetap', () => {
        denganAgenda();
        site.sections = { ...site.sections, 'sambutan-ketua': { title: 'Selayang Pandang', lead: 'Sambutan.', image: null, hidden: false } };
        render(<Portal />);

        const ids = ['angka', 'tentang', 'jenjang', 'berita', 'agenda', 'sambutan', 'pimpinan', 'alasan', 'kurikulum', 'fasilitas', 'kehidupan', 'video', 'testimoni', 'logo', 'faq'];
        const found = Array.from(document.querySelectorAll('main section[id]'), (s) => s.id).filter((id) => ids.includes(id));
        expect(found).toEqual(ids);
    });

    it('testimoni berlatar lembut tidak berdempetan dengan seksi lembut sesudahnya', () => {
        render(<Portal />);

        expect(section('testimoni')).toHaveClass('bg-soft');
        expect(section('testimoni')!.nextElementSibling).not.toHaveClass('bg-soft');
    });

    it('menu: Profil, Jenjang, Fasilitas, Kegiatan, Berita', () => {
        render(<Portal />);

        const items = Array.from(document.querySelectorAll('header nav button'), (b) => b.textContent);
        expect(items).toEqual(['Profil', 'Jenjang', 'Fasilitas', 'Kegiatan', 'Berita']);
    });

    it('angka dari data; tanpa angka, seksinya hilang', () => {
        site.stats = [{ value: 12, suffix: '+', label: 'Angka uji' }];
        const { unmount } = render(<Portal />);
        expect(within(section('angka')!).getByText('Angka uji')).toBeInTheDocument();
        unmount();

        site.stats = [];
        render(<Portal />);
        expect(section('angka')).toBeNull();
    });

    it('tiap kartu angka memakai ikon sesuai labelnya, bukan bintang yang sama', () => {
        site.stats = [{ value: 1, suffix: '', label: 'Siswa aktif' }, { value: 2, suffix: '', label: 'Alumni' }];
        render(<Portal />);

        const icons = Array.from(section('angka')!.querySelectorAll('svg'), (svg) => svg.getAttribute('class') ?? '');
        expect(icons).toHaveLength(2);
        expect(icons[0]).toContain('lucide-backpack');
        expect(icons[1]).toContain('lucide-graduation-cap');
    });

    it('tiap butir pita keunggulan punya ikon sesuai isinya', () => {
        render(<Portal />);

        // Daftar biasa: tiap butir sekali saja, tanpa salinan untuk efek bergulir.
        const daftar = screen.getByRole('list', { name: 'Keunggulan Tiara Aksara' });
        expect(within(daftar).getAllByRole('listitem').map((butir) => butir.textContent)).toEqual(site.ribbon);
        const icons = Array.from(daftar.querySelectorAll('svg'), (svg) => svg.getAttribute('class') ?? '');
        expect(icons).toHaveLength(site.ribbon.length);
        expect(icons[0]).toContain('lucide-book-marked');
        expect(icons[6]).toContain('lucide-waves');
    });

    it('lima pintu: satu tautan per jenjang ke situsnya sendiri', () => {
        render(<Portal />);

        const links = within(section('jenjang')!).getAllByRole('link');
        expect(links).toHaveLength(ownUnits.length);
        ownUnits.forEach((u, i) => expect(links[i]).toHaveTextContent(u.name));
    });

    // Sebagian nama muat satu baris dan sebagian tidak; dipatahkan sama agar sejajar.
    it('nama jenjang selalu dua baris: singkatan lalu nama yayasan', () => {
        render(<Portal />);

        const headings = within(section('jenjang')!).getAllByRole('heading', { level: 3 });
        headings.forEach((h, i) => {
            expect(Array.from(h.querySelectorAll('span'), (s) => s.textContent)).toEqual([units[i]!.short, 'Tiara Aksara']);
            expect(h).toHaveTextContent(units[i]!.name);
        });
    });

    it('jenjang tanpa foto potong memakai foto kegiatannya, bukan pintu kosong', () => {
        const last = ownUnits.length - 1;
        units[last]!.images = { model: null, hero2: responsiveImage('kegiatan'), hero3: null };
        render(<Portal />);

        const door = within(section('jenjang')!).getAllByRole('link')[last]!;
        expect(within(door).getByRole('img', { name: 'Alt kegiatan' })).toHaveClass('object-cover');
    });

    it('jenjang tanpa foto sama sekali menampilkan logonya sendiri, utuh', () => {
        const last = ownUnits.length - 1;
        units[last]!.images = { model: null, hero2: null, hero3: null };
        units[last]!.sections = { identitas: { title: 'Yayasan Contoh', lead: '', image: responsiveImage('logo'), hidden: false } };
        render(<Portal />);

        const door = within(section('jenjang')!).getAllByRole('link')[last]!;
        expect(within(door).getByRole('img', { name: 'Alt logo' })).toHaveClass('object-contain');
    });

    it('jenjang beridentitas sendiri menampilkan logonya walau punya foto', () => {
        const last = ownUnits.length - 1;
        units[last]!.images = { model: null, hero2: responsiveImage('kegiatan'), hero3: null };
        units[last]!.sections = { identitas: { title: 'Yayasan Contoh', lead: '', image: responsiveImage('logo'), hidden: false } };
        render(<Portal />);

        const door = within(section('jenjang')!).getAllByRole('link')[last]!;
        expect(within(door).getByRole('img', { name: 'Alt logo' })).toHaveClass('object-contain');
        expect(within(door).queryByRole('img', { name: 'Alt kegiatan' })).toBeNull();
    });

    it('lencana "SPMB dibuka" hanya pada jenjang yang open (07 §4)', () => {
        setSpmb('closed');
        units[2]!.spmb = { status: 'open', periodLabel: 'SPMB 2030/2031' };
        render(<Portal />);

        const links = within(section('jenjang')!).getAllByRole('link');
        expect(links.filter((a) => a.textContent?.includes('SPMB dibuka'))).toEqual([links[2]]);
    });
});

describe('Portal — tanya jawab', () => {
    const column = (element: Element) => Array.from(element.querySelectorAll('button'), (b) => b.textContent);
    const columns = () => Array.from(section('faq')!.querySelectorAll('[data-faq-column]'), column);
    const faqs = Array.from({ length: 5 }, (_, i) => ({ q: `Pertanyaan ${i + 1}?`, a: `Jawaban ${i + 1}.` }));

    it('dibagi dua kolom dengan urutan baca tetap', () => {
        site.faqs = faqs;
        render(<Portal />);

        expect(columns()).toEqual([
            ['Pertanyaan 1?', 'Pertanyaan 2?', 'Pertanyaan 3?'],
            ['Pertanyaan 4?', 'Pertanyaan 5?'],
        ]);
    });

    it('satu pertanyaan saja: tidak menyisakan kolom kosong', () => {
        site.faqs = faqs.slice(0, 1);
        render(<Portal />);

        expect(columns()).toEqual([['Pertanyaan 1?']]);
    });

    it('membuka jawaban di satu kolom menutup yang di kolom lain', () => {
        site.faqs = faqs;
        render(<Portal />);
        const faq = within(section('faq')!);

        fireEvent.click(faq.getByRole('button', { name: 'Pertanyaan 1?' }));
        fireEvent.click(faq.getByRole('button', { name: 'Pertanyaan 4?' }));

        expect(faq.getByRole('button', { name: 'Pertanyaan 4?' })).toHaveAttribute('aria-expanded', 'true');
        expect(faq.getByRole('button', { name: 'Pertanyaan 1?' })).toHaveAttribute('aria-expanded', 'false');
    });
});

// Jumlah logo diatur admin, jadi barisnya tidak boleh menyisakan kolom kosong di satu sisi.
describe('Portal — baris logo mitra', () => {
    it.each([
        [4, 'md:w-[calc((100%-6rem)/4)]'],
        [5, 'lg:w-[calc((100%-8rem)/5)]'],
        [7, 'lg:w-[calc((100%-10rem)/6)]'],
    ])('%i logo: di tengah, selebar %s', (jumlah, lebar) => {
        const strategis = Array.from({ length: jumlah }, (_, i) => ({ name: `Mitra ${i}`, image: null, url: '' }));
        site.partners = { ...site.partners, strategis };
        render(<Portal />);

        const butir = screen.getByText('Mitra 0').closest('li')!;
        expect(butir).toHaveClass(lebar);
        expect(butir.parentElement).toHaveClass('flex', 'flex-wrap', 'justify-center');
    });
});

describe('Portal — tanpa panel pendaftaran', () => {
    it('pintu SPMB hanya lewat tautan "Informasi SPMB", tanpa seksi panel di bawah', () => {
        render(<Portal />);

        expect(section('spmb')).toBeNull();
        expect(screen.getAllByRole('link', { name: /Informasi SPMB/ }).length).toBeGreaterThan(0);
    });
});

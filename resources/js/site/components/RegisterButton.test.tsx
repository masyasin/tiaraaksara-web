import { render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { RegisterButton } from './RegisterButton';
import type { PageData } from '@/types/page-data';

describe('RegisterButton', () => {
    it('unit tanpa status khusus (open): tautan langsung ke /daftar, bukan dialog', () => {
        render(<RegisterButton unit="sdit" src="hero">Daftar ke SDIT</RegisterButton>);

        const link = screen.getByText('Daftar ke SDIT').closest('a');
        expect(link).toHaveAttribute('href', '/daftar?unit=sdit&src=hero');
    });

    it('tanpa unit (portal): tautan ke /daftar dengan unit kosong', () => {
        render(<RegisterButton src="nav">Daftar sekarang</RegisterButton>);

        expect(screen.getByText('Daftar sekarang').closest('a')).toHaveAttribute('href', '/daftar?unit=&src=nav');
    });

    it('menyertakan label aksesibel yang menyebut tujuan aplikasi pendaftaran', () => {
        render(<RegisterButton unit="tkit" src="hero" />);

        expect(screen.getByRole('link')).toHaveAccessibleName(expect.stringMatching(/membuka aplikasi pendaftaran/i));
    });

    // WCAG 2.5.3 (label di dalam nama): pengguna perintah suara mengucapkan teks
    // yang mereka lihat, jadi nama aksesibel harus diawali teks itu.
    it('nama aksesibel diawali teks yang terlihat, lalu menyebut aplikasi pendaftaran', () => {
        render(<RegisterButton unit="sdit" src="hero">Daftar ke SDIT</RegisterButton>);

        expect(screen.getByRole('link')).toHaveAccessibleName(/^Daftar ke SDIT\s*, membuka aplikasi pendaftaran SDIT/);
    });
});

describe('RegisterButton — status spmb "soon"/"closed" (07 §4)', () => {
    afterEach(() => {
        delete window.__PAGE_DATA__;
        vi.resetModules();
    });

    it('"soon": label nonaktif + tautan WhatsApp terpisah, bukan tautan /daftar', async () => {
        window.__PAGE_DATA__ = pageDataWithStatus('soon');
        vi.resetModules();
        const { RegisterButton: FreshRegisterButton } = await import('./RegisterButton');

        render(<FreshRegisterButton unit="sdit" src="hero" />);

        expect(screen.getByText('Segera dibuka')).toHaveAttribute('aria-disabled', 'true');
        const wa = screen.getByRole('link', { name: 'Tanya panitia' });
        expect(wa).toHaveAttribute('href', expect.stringContaining('wa.me'));
        expect(screen.queryByRole('link', { name: /daftar/i })).not.toBeInTheDocument();
    });

    it('"closed": satu-satunya tautan adalah WhatsApp "Tanya panitia"', async () => {
        window.__PAGE_DATA__ = pageDataWithStatus('closed');
        vi.resetModules();
        const { RegisterButton: FreshRegisterButton } = await import('./RegisterButton');

        render(<FreshRegisterButton unit="sdit" src="hero" />);

        const link = screen.getByRole('link', { name: 'Tanya panitia' });
        expect(link).toHaveAttribute('href', expect.stringContaining('wa.me'));
        expect(link).not.toHaveAttribute('href', expect.stringContaining('/daftar'));
    });
});

function pageDataWithStatus(status: 'soon' | 'closed'): PageData {
    return {
        site: {
            rootDomain: 'tiara.test',
            contact: {
                yayasan: 'Yayasan Uji', address: '-', phone: '-', whatsapp: '6280000000000',
                whatsappLabel: '-', email: '-', hours: '-', brochure: '-', maps: '-', socials: [], appUrl: '', appIosUrl: '',
            },
            portalTheme: { paper: '255 255 255', ink: '0 0 0', brand: '0 0 0', deep: '0 0 0', accent: '0 0 0', soft: '0 0 0', brandDark: '0 0 0', softDark: '0 0 0' },
            stats: [], reasons: [], programs: [], testimonials: [], news: [], faqs: [],
            heroSlides: [], facilities: [], spmbSteps: [], ambulance: { enabled: false, phone: '', phoneLabel: '', text: '' }, popups: [], ticker: [],
            sections: {}, ribbon: [], curriculum: [], videos: [], partners: { ptn: [], industri: [], strategis: [] },
            leaders: [], chairman: null, sambutanPhotos: [],achievements: [], gallery: [], events: [], downloads: [],
            pages: [], nav: { profil: false, fasilitas: false, galeri: false },
        },
        units: [
            {
                id: 'sdit', path: 'sd', short: 'SDIT', name: 'SDIT Uji', full: '-', arabic: '-', age: '-', tagline: '-', intro: '-',
                facts: [], pillars: [], programTitle: '-', programs: [], dayTitle: '-', day: [], facilities: [], faq: [],
                theme: { paper: '255 255 255', ink: '0 0 0', brand: '0 0 0', deep: '0 0 0', accent: '0 0 0', soft: '0 0 0', brandDark: '0 0 0', softDark: '0 0 0' },
                spmb: { status, periodLabel: 'SPMB uji' },
                images: { model: null, hero2: null, hero3: null },
                sections: {},
            },
        ],
    };
}

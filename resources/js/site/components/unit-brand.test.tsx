/**
 * Jenjang yang punya identitas sendiri (seksi `identitas` berfoto, mis.
 * Pondok Pesantren Daar el-'Allaamah) memakai merek itu di header dan footer.
 */
import { render, screen, within } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { unitById } from '@/data/units';
import { responsiveImage, restoreData } from '@/test/data';
import { Footer, Navbar } from './layout';

const header = () => document.querySelector('header')!;
const footer = () => screen.getByRole('contentinfo');
const ALAMAT = 'Jln. Raya Sadeng RT01/02, Leuwisadeng, Kabupaten Bogor';

const beriIdentitas = () => {
    unitById.pesantren.sections = {
        identitas: { title: "Daar el-'Allaamah", lead: 'Pondok Pesantren', image: responsiveImage('logo-daar'), hidden: false, link: 'https://www.instagram.com/daarelallaamah' },
        footer: { title: 'Yayasan Daar El-Allaamah', lead: ALAMAT, image: null, hidden: false },
    };
};

describe('merek jenjang sendiri', () => {
    beforeEach(() => {
        beriIdentitas();
        site.contact = { ...site.contact, appUrl: 'https://play.google.com/store/apps/details?id=contoh' };
    });
    afterEach(restoreData);

    it('header memakai logo, sebutan, dan nama jenjang itu', () => {
        render(<Navbar links={[]} view="pesantren" title="Pesantren Daar el-'Allaamah" sub="Pondok" />);

        const nama = within(header()).getByRole('link', { name: /ke beranda$/ });
        expect(nama).toHaveTextContent("Pondok PesantrenDaar el-'Allaamah");
        expect(nama.querySelector('img')).toHaveAttribute('src', responsiveImage('logo-daar').src);
        expect(nama).not.toHaveTextContent('Tiara');
    });

    it('footer memuat pemegang hak cipta, alamat, peta, dan Instagram-nya', () => {
        render(<Footer view="pesantren" theme={unitById.pesantren.theme} />);
        const isi = within(footer());

        expect(footer()).toHaveTextContent(`© ${new Date().getFullYear()} Yayasan Daar El-Allaamah`);
        expect(footer()).not.toHaveTextContent(`© ${new Date().getFullYear()} ${site.contact.yayasan}`);
        expect(isi.getByText(ALAMAT)).toBeInTheDocument();
        expect(isi.getByRole('link', { name: 'Buka di Google Maps' })).toHaveAttribute('href', `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(ALAMAT)}`);
        expect(isi.getByRole('link', { name: 'Instagram' })).toHaveAttribute('href', 'https://www.instagram.com/daarelallaamah');
        // Media sosial dan aplikasi milik Tiara Aksara tidak dipasang di bawah merek lain.
        expect(isi.queryByRole('link', { name: 'YouTube' })).toBeNull();
        expect(isi.queryByRole('link', { name: /google play/i })).toBeNull();
    });

    it('jenjang tanpa identitas sendiri tetap memakai identitas yayasan', () => {
        render(<Footer view="sdit" theme={unitById.sdit.theme} />);

        expect(footer()).toHaveTextContent(`© ${new Date().getFullYear()} ${site.contact.yayasan}`);
        expect(within(footer()).getByRole('link', { name: 'YouTube' })).toBeInTheDocument();
    });

    it('ikon tab peramban memakai logo jenjang itu', () => {
        document.head.innerHTML = '<link rel="icon" type="image/png" sizes="64x64" href="/images/brand/favicon-64.png">';
        const ikon = () => document.head.querySelector('link[rel="icon"]')!;

        render(<Navbar links={[]} view="sdit" title="SDIT Tiara Aksara" sub="Sekolah" />);
        expect(ikon()).toHaveAttribute('href', '/images/brand/favicon-64.png');

        render(<Navbar links={[]} view="pesantren" title="Pesantren Daar el-'Allaamah" sub="Pondok" />);
        expect(ikon()).toHaveAttribute('href', responsiveImage('logo-daar').src);
        // Ukuran dan jenis lama tidak berlaku untuk logo unggahan.
        expect(ikon()).not.toHaveAttribute('sizes');
        expect(ikon()).not.toHaveAttribute('type');
    });

    it('seksi identitas yang disembunyikan tidak mengganti merek', () => {
        unitById.pesantren.sections.identitas!.hidden = true;
        render(<Footer view="pesantren" theme={unitById.pesantren.theme} />);

        expect(footer()).toHaveTextContent(`© ${new Date().getFullYear()} ${site.contact.yayasan}`);
    });
});

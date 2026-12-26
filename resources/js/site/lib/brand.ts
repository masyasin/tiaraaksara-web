/**
 * Jenjang bisa punya merek sendiri, mis. Pondok Pesantren Daar el-'Allaamah:
 * seksi `identitas` berfoto (logo, nama, sebutan, Instagram) dan seksi
 * `footer` (pemegang hak cipta, alamat). Semuanya diisi dari admin.
 */
import { useEffect } from 'react';
import { unitById } from '@/data/units';
import type { View } from '@/lib/routing';

export type OwnBrand = { logo: string; name: string; kicker: string; instagram: string; holder: string; address: string };

/** `null` = memakai identitas yayasan. */
export const ownBrand = (view: View): OwnBrand | null => {
    if (view === 'portal') return null;

    const { identitas, footer } = unitById[view].sections;
    if (!identitas?.image || identitas.hidden || !identitas.title) return null;

    const legal = footer?.hidden ? undefined : footer;
    const link = identitas.link ?? '';

    return {
        logo: identitas.image.src,
        name: identitas.title,
        kicker: identitas.lead,
        instagram: /^https:\/\/(www\.)?instagram\.com\//.test(link) ? link : '',
        holder: legal?.title ?? '',
        address: legal?.lead ?? '',
    };
};

/**
 * Ikon tab bawaan server milik yayasan; jenjang bermerek sendiri menggantinya.
 * Cukup sekali jalan: pindah jenjang selalu memuat halaman baru.
 */
export const useBrandIcon = (logo: string | undefined): void => {
    useEffect(() => {
        if (!logo) return;

        document.head.querySelectorAll<HTMLLinkElement>('link[rel="icon"]').forEach((link) => {
            link.removeAttribute('type');
            link.removeAttribute('sizes');
            link.href = logo;
        });
    }, [logo]);
};

/** Pencarian Google Maps untuk sebuah alamat tertulis. */
export const mapsSearch = (address: string): string => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`;

/**
 * Pengendali tema gelap (FR-008, 07 §5). Disimpan di `localStorage` (dibungkus
 * try/catch — bisa diblokir, dan terpisah per subdomain) **dan** cookie
 * `Domain=.{rootDomain}` (03 §9: satu situs lintas subdomain unit) ber-
 * `SameSite=Lax`, 1 tahun, supaya skrip anti-kedip di `<head>`
 * (`resources/views/site.blade.php`, baca cookie yang sama) bisa memasang
 * `.dark` sebelum CSS dimuat, walau halaman disajikan dari cache penuh
 * (BR-010). Kunci penyimpanan di sini HARUS sama dengan yang ditulis
 * tangan di skrip inline blade.
 */

import { rootDomain } from './routing';

export type ThemeMode = 'light' | 'dark' | 'system';

export const THEME_STORAGE_KEY = 'tiara-theme';
export const THEME_COOKIE_NAME = 'tiara_theme';

const isModeValue = (v: unknown): v is ThemeMode => v === 'light' || v === 'dark' || v === 'system';

const prefersDark = (): boolean => window.matchMedia('(prefers-color-scheme: dark)').matches;

function readCookieMode(): ThemeMode | null {
    const match = document.cookie.match(/(?:^|; )tiara_theme=([^;]+)/);
    const value = match ? decodeURIComponent(match[1] ?? '') : null;

    return isModeValue(value) ? value : null;
}

/**
 * localStorage dulu (per subdomain, cepat), lalu cookie (dibagi lintas
 * subdomain lewat `Domain`) — supaya pilihan yang dibuat di satu host
 * (mis. apex) tetap terbaca benar di host lain (mis. subdomain unit) yang
 * belum pernah mengisi localStorage-nya sendiri.
 */
export function readStoredMode(): ThemeMode {
    try {
        const raw = localStorage.getItem(THEME_STORAGE_KEY);
        if (isModeValue(raw)) return raw;
    } catch {
        // Storage tidak tersedia (mode privat/diblokir) — coba cookie.
    }

    return readCookieMode() ?? 'system';
}

function writeCookie(mode: ThemeMode): void {
    const oneYear = 60 * 60 * 24 * 365;
    document.cookie = `${THEME_COOKIE_NAME}=${mode}; Max-Age=${oneYear}; Path=/; Domain=.${rootDomain()}; SameSite=Lax`;
}

/** `true` bila kelas `.dark` harus dipasang untuk mode ini saat ini. */
export function isDarkFor(mode: ThemeMode): boolean {
    return mode === 'dark' || (mode === 'system' && prefersDark());
}

export function applyMode(mode: ThemeMode): void {
    document.documentElement.classList.toggle('dark', isDarkFor(mode));
}

/** Simpan pilihan (storage + cookie) dan terapkan langsung. */
export function setMode(mode: ThemeMode): void {
    try {
        localStorage.setItem(THEME_STORAGE_KEY, mode);
    } catch {
        // Storage tidak tersedia — cookie saja sudah cukup untuk kunjungan berikut.
    }
    writeCookie(mode);
    applyMode(mode);
}

/**
 * Dengarkan perubahan preferensi sistem selama mode "system" dipilih
 * (toggle ikon matahari/bulan ikut berubah tanpa reload). Kembalikan fungsi
 * pelepas listener.
 */
export function watchSystemPreference(onChange: () => void): () => void {
    const mq = window.matchMedia('(prefers-color-scheme: dark)');
    mq.addEventListener('change', onChange);

    return () => mq.removeEventListener('change', onChange);
}

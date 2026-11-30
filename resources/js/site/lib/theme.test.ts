import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { applyMode, isDarkFor, readStoredMode, setMode, THEME_COOKIE_NAME, THEME_STORAGE_KEY, watchSystemPreference } from './theme';

function clearCookie() {
    document.cookie = `${THEME_COOKIE_NAME}=; Max-Age=0; Path=/`;
}

beforeEach(() => {
    localStorage.clear();
    clearCookie();
    document.documentElement.classList.remove('dark');
});

afterEach(() => {
    localStorage.clear();
    clearCookie();
    document.documentElement.classList.remove('dark');
});

describe('readStoredMode', () => {
    it('kembali ke "system" bila belum ada pilihan tersimpan', () => {
        expect(readStoredMode()).toBe('system');
    });

    it('membaca nilai valid dari localStorage', () => {
        localStorage.setItem(THEME_STORAGE_KEY, 'dark');
        expect(readStoredMode()).toBe('dark');
    });

    it('mengabaikan nilai tidak valid di localStorage', () => {
        localStorage.setItem(THEME_STORAGE_KEY, 'bukan-mode');
        expect(readStoredMode()).toBe('system');
    });

    it('tidak melempar bila localStorage diblokir (mode privat)', () => {
        const spy = vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
            throw new Error('diblokir');
        });

        expect(readStoredMode()).toBe('system');

        spy.mockRestore();
    });
});

describe('isDarkFor', () => {
    it('true untuk mode "dark"', () => {
        expect(isDarkFor('dark')).toBe(true);
    });

    it('false untuk mode "light"', () => {
        expect(isDarkFor('light')).toBe(false);
    });

    it('mengikuti prefers-color-scheme untuk mode "system"', () => {
        const matchMediaSpy = vi.spyOn(window, 'matchMedia').mockImplementation(
            (query: string) =>
                ({
                    matches: query.includes('dark'),
                    media: query,
                    addEventListener: vi.fn(),
                    removeEventListener: vi.fn(),
                }) as unknown as MediaQueryList,
        );

        expect(isDarkFor('system')).toBe(true);

        matchMediaSpy.mockRestore();
    });
});

describe('setMode', () => {
    it('menyimpan ke localStorage, cookie, dan menerapkan kelas .dark', () => {
        setMode('dark');

        expect(localStorage.getItem(THEME_STORAGE_KEY)).toBe('dark');
        expect(document.cookie).toContain(`${THEME_COOKIE_NAME}=dark`);
        expect(document.documentElement.classList.contains('dark')).toBe(true);
    });

    it('melepas kelas .dark saat kembali ke "light"', () => {
        setMode('dark');
        setMode('light');

        expect(document.documentElement.classList.contains('dark')).toBe(false);
    });

    it('tetap menulis cookie walau localStorage diblokir', () => {
        const spy = vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
            throw new Error('diblokir');
        });

        expect(() => setMode('dark')).not.toThrow();
        expect(document.cookie).toContain(`${THEME_COOKIE_NAME}=dark`);

        spy.mockRestore();
    });
});

describe('applyMode', () => {
    it('memasang .dark hanya bila mode benar-benar gelap', () => {
        applyMode('light');
        expect(document.documentElement.classList.contains('dark')).toBe(false);

        applyMode('dark');
        expect(document.documentElement.classList.contains('dark')).toBe(true);
    });
});

describe('watchSystemPreference', () => {
    it('mendaftarkan dan melepas listener perubahan preferensi sistem', () => {
        const addEventListener = vi.fn();
        const removeEventListener = vi.fn();
        vi.spyOn(window, 'matchMedia').mockReturnValue({
            matches: false,
            media: '(prefers-color-scheme: dark)',
            addEventListener,
            removeEventListener,
        } as unknown as MediaQueryList);

        const unwatch = watchSystemPreference(() => {});
        expect(addEventListener).toHaveBeenCalledWith('change', expect.any(Function));

        unwatch();
        expect(removeEventListener).toHaveBeenCalledWith('change', expect.any(Function));

        vi.restoreAllMocks();
    });
});

import { act, render, screen } from '@testing-library/react';
import { fireEvent } from '@testing-library/react';
import { afterEach, beforeAll, describe, expect, it, vi } from 'vitest';
import { captureInstallPrompt, registerServiceWorker } from '@/lib/pwa';
import { InstallApp } from './InstallApp';

const button = () => screen.queryByRole('button', { name: 'Pasang aplikasi' });

/** Peristiwa pemasangan milik Chromium, tidak ada di jsdom. */
function offerInstall(prompt = vi.fn().mockResolvedValue(undefined)) {
    const event = Object.assign(new Event('beforeinstallprompt', { cancelable: true }), {
        prompt,
        userChoice: Promise.resolve({ outcome: 'accepted' as const }),
    });
    act(() => {
        window.dispatchEvent(event);
    });

    return { event, prompt };
}

const onIphone = () => vi.spyOn(navigator, 'userAgent', 'get').mockReturnValue('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)');

beforeAll(() => captureInstallPrompt());

afterEach(() => {
    act(() => {
        window.dispatchEvent(new Event('appinstalled'));
    });
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

describe('InstallApp', () => {
    it('tidak tampil bila peramban tidak menawarkan pemasangan', () => {
        render(<InstallApp />);

        expect(button()).toBeNull();
    });

    it('memanggil dialog pemasangan peramban, lalu menghilang karena tawarannya sekali pakai', async () => {
        render(<InstallApp />);
        const { event, prompt } = offerInstall();

        expect(event.defaultPrevented).toBe(true);
        await act(async () => {
            fireEvent.click(button()!);
        });

        expect(prompt).toHaveBeenCalledTimes(1);
        expect(button()).toBeNull();
    });

    it('menangkap tawaran yang datang sebelum komponen tampil', () => {
        offerInstall();

        render(<InstallApp />);

        expect(button()).not.toBeNull();
    });

    it('di iOS menjelaskan langkahnya, karena tidak ada dialog pemasangan', () => {
        onIphone();
        render(<InstallApp />);

        expect(screen.queryByText(/Tambah ke Layar Utama/)).toBeNull();
        fireEvent.click(button()!);

        expect(screen.getByText(/Bagikan, lalu Tambah ke Layar Utama/)).toBeInTheDocument();
        expect(button()).toHaveAttribute('aria-expanded', 'true');
    });

    it('tidak tampil bila situs sudah dibuka sebagai aplikasi', () => {
        onIphone();
        vi.stubGlobal('matchMedia', (query: string) => ({ matches: query === '(display-mode: standalone)', addEventListener: vi.fn(), removeEventListener: vi.fn() }));

        render(<InstallApp />);

        expect(button()).toBeNull();
    });
});

describe('registerServiceWorker', () => {
    it('mendaftarkan /sw.js setelah halaman selesai dimuat', () => {
        const register = vi.fn().mockResolvedValue(undefined);
        vi.stubGlobal('navigator', { serviceWorker: { register } });

        registerServiceWorker();
        expect(register).not.toHaveBeenCalled();
        window.dispatchEvent(new Event('load'));

        expect(register).toHaveBeenCalledWith('/sw.js');
    });

    it('diam di peramban tanpa service worker', () => {
        vi.stubGlobal('navigator', {});
        const listen = vi.spyOn(window, 'addEventListener');

        registerServiceWorker();

        expect(listen).not.toHaveBeenCalled();
    });
});

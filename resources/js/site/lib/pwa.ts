import { useSyncExternalStore } from 'react';

/** Dipancarkan Chromium saat situs layak dipasang; belum ada di lib.dom. */
interface BeforeInstallPromptEvent extends Event {
    prompt(): Promise<void>;
}

export type InstallState = 'prompt' | 'ios' | 'hidden';

let offer: BeforeInstallPromptEvent | null = null;
const subscribers = new Set<() => void>();

function setOffer(next: BeforeInstallPromptEvent | null): void {
    offer = next;
    subscribers.forEach((notify) => notify());
}

function subscribe(notify: () => void): () => void {
    subscribers.add(notify);

    return () => subscribers.delete(notify);
}

/** Dipanggil sebelum React tampil: tawaran peramban bisa datang lebih dulu dari tombolnya. */
export function captureInstallPrompt(): void {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        setOffer(event as BeforeInstallPromptEvent);
    });
    window.addEventListener('appinstalled', () => setOffer(null));
}

export function registerServiceWorker(): void {
    if (!('serviceWorker' in navigator)) return;

    // Setelah `load`, agar pendaftaran tidak berebut jaringan dengan halaman pertama.
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => undefined);
    }, { once: true });
}

const isStandalone = (): boolean =>
    window.matchMedia('(display-mode: standalone)').matches || (navigator as Navigator & { standalone?: boolean }).standalone === true;

// iPadOS mengaku sebagai Mac; yang membedakannya layar sentuh.
const isIos = (): boolean => /iphone|ipad|ipod/i.test(navigator.userAgent) || (/macintosh/i.test(navigator.userAgent) && navigator.maxTouchPoints > 1);

export function useInstall(): { state: InstallState; install: () => Promise<void> } {
    const current = useSyncExternalStore(subscribe, () => offer);
    const state: InstallState = isStandalone() ? 'hidden' : current ? 'prompt' : isIos() ? 'ios' : 'hidden';

    const install = async () => {
        if (!current) return;
        // Satu tawaran hanya bisa dipakai sekali, apa pun jawaban pengguna.
        setOffer(null);
        await current.prompt();
    };

    return { state, install };
}

/*
 * Service worker situs (ADR-008). Ditulis tangan, tanpa paket (03 §4).
 *
 * Halaman  : jaringan dulu, salinan terakhir saat luring, lalu /luring.
 * Aset     : /build/assets/ bernama ber-hash, jadi cache dulu.
 * Foto     : tampil dari cache, diperbarui di latar.
 * Lainnya  : tidak disentuh — /daftar, pratinjau, non-GET, origin lain.
 *
 * Mematikan: rilis berkas ini dengan isi yang memanggil
 * `self.registration.unregister()`; peramban mengambilnya sendiri.
 */

// Naikkan bila aturan cache berubah: cache versi lama dibuang saat aktif.
const VERSION = 'v1';
const CORE = `tiara-inti-${VERSION}`;
const PAGES = `tiara-halaman-${VERSION}`;
const ASSETS = `tiara-aset-${VERSION}`;
const PHOTOS = `tiara-foto-${VERSION}`;
const LIMITS = { [PAGES]: 20, [ASSETS]: 80, [PHOTOS]: 60 };

const OFFLINE_URL = '/luring';
const LOGO_URL = '/images/brand/logo.webp';
const NEVER = ['/daftar', '/pratinjau', '/csp-report'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CORE)
            .then((cache) => cache.addAll([OFFLINE_URL, LOGO_URL]))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    const current = [CORE, PAGES, ASSETS, PHOTOS];

    event.waitUntil(
        caches
            .keys()
            .then((names) => Promise.all(names.filter((name) => name.startsWith('tiara-') && !current.includes(name)).map((name) => caches.delete(name))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') return;

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) return;
    if (NEVER.some((path) => url.pathname === path || url.pathname.startsWith(`${path}/`))) return;

    if (request.mode === 'navigate') {
        event.respondWith(page(event));
    } else if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(asset(event));
    } else if (url.pathname.startsWith('/storage/')) {
        event.respondWith(photo(event));
    } else if (url.pathname === LOGO_URL) {
        event.respondWith(fetch(request).catch(async () => (await caches.match(request)) || Response.error()));
    }
});

/** Simpan lalu buang entri tertua di atas batas; `put` menaruh entri di urutan terakhir. */
async function store(name, request, response) {
    const cache = await caches.open(name);
    await cache.put(request, response);
    const keys = await cache.keys();
    await Promise.all(keys.slice(0, Math.max(0, keys.length - LIMITS[name])).map((key) => cache.delete(key)));
}

async function page(event) {
    const { request } = event;

    try {
        const response = await fetch(request);
        const noStore = (response.headers.get('Cache-Control') || '').includes('no-store');

        if (response.status === 200 && !noStore) {
            event.waitUntil(store(PAGES, request, response.clone()));
        }

        event.waitUntil(refreshOffline());

        return response;
    } catch {
        return (await caches.match(request)) || (await caches.match(OFFLINE_URL)) || Response.error();
    }
}

let offlineRefreshed = false;

/** Kontak di /luring ikut CMS, padahal SW jarang dipasang ulang: perbarui sekali per masa hidup. */
async function refreshOffline() {
    if (offlineRefreshed) return;
    offlineRefreshed = true;

    try {
        const response = await fetch(OFFLINE_URL);

        if (response.status === 200) {
            const cache = await caches.open(CORE);
            await cache.put(OFFLINE_URL, response);
        }
    } catch {
        offlineRefreshed = false;
    }
}

async function asset(event) {
    const cached = await caches.match(event.request);

    if (cached) return cached;

    const response = await fetch(event.request);

    if (response.status === 200) {
        event.waitUntil(store(ASSETS, event.request, response.clone()));
    }

    return response;
}

async function photo(event) {
    const cached = await caches.match(event.request);
    const fresh = fetch(event.request).then((response) => {
        if (response.status === 200) {
            event.waitUntil(store(PHOTOS, event.request, response.clone()));
        }

        return response;
    });

    if (!cached) return fresh;

    event.waitUntil(fresh.catch(() => undefined));

    return cached;
}

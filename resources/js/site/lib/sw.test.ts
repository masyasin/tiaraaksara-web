import { beforeEach, describe, expect, it, vi } from 'vitest';
import source from '../../../../public/sw.js?raw';

// `public/sw.js` bukan modul: dijalankan di sini dengan `self`, `caches`, dan
// jaringan tiruan supaya aturan cache-nya (ADR-008) teruji tanpa peramban.
const ORIGIN = 'https://tiaraaksara.sch.id';

type FakeRequest = { url: string; method: string; mode: string };
type Target = FakeRequest | string;
type Network = (target: Target) => Promise<Response>;

const hrefOf = (target: Target): string => new URL(typeof target === 'string' ? target : target.url, ORIGIN).href;

class FakeCache {
    entries = new Map<string, Response>();

    constructor(private readonly network: Network) {}

    async match(target: Target) {
        return this.entries.get(hrefOf(target))?.clone();
    }

    async put(target: Target, response: Response) {
        this.entries.delete(hrefOf(target));
        this.entries.set(hrefOf(target), response);
    }

    async addAll(urls: string[]) {
        for (const url of urls) await this.put(url, await this.network(url));
    }

    async delete(target: Target) {
        return this.entries.delete(hrefOf(target));
    }

    async keys() {
        return [...this.entries.keys()].map((url) => ({ url, method: 'GET', mode: 'cors' }));
    }
}

class FakeCacheStorage {
    stores = new Map<string, FakeCache>();

    constructor(private readonly network: Network) {}

    async open(name: string) {
        const cache = this.stores.get(name) ?? new FakeCache(this.network);
        this.stores.set(name, cache);

        return cache;
    }

    async keys() {
        return [...this.stores.keys()];
    }

    async delete(name: string) {
        return this.stores.delete(name);
    }

    async match(target: Target) {
        for (const cache of this.stores.values()) {
            const found = await cache.match(target);
            if (found) return found;
        }

        return undefined;
    }

    urls() {
        return [...this.stores.values()].flatMap((cache) => [...cache.entries.keys()].map((url) => url.replace(ORIGIN, '')));
    }
}

let offline = false;
let version = 1;
let headers: Record<string, string> = {};
let status = 200;

const network = vi.fn<Network>(async (target) => {
    if (offline) throw new TypeError('Failed to fetch');

    return new Response(`${new URL(hrefOf(target)).pathname} v${version}`, { status, headers });
});

let caches: FakeCacheStorage;
let listeners: Map<string, (event: object) => void>;

function load() {
    listeners = new Map();
    const self = {
        location: { origin: ORIGIN },
        addEventListener: (type: string, listener: (event: object) => void) => listeners.set(type, listener),
        skipWaiting: vi.fn(),
        clients: { claim: vi.fn() },
    };
    new Function('self', 'caches', 'fetch', source)(self, caches, network);
}

async function dispatch(type: string, detail: object = {}) {
    const waits: Promise<unknown>[] = [];
    let responded: Promise<Response> | undefined;

    listeners.get(type)?.({
        ...detail,
        waitUntil: (promise: Promise<unknown>) => waits.push(promise),
        respondWith: (promise: Promise<Response>) => {
            responded = Promise.resolve(promise);
        },
    });

    const response = await responded;
    // Daftar bisa bertambah selagi ditunggu (simpan di latar).
    for (let i = 0; i < waits.length; i++) await waits[i];

    return response;
}

const request = (path: string, extra: Partial<FakeRequest> = {}): FakeRequest => ({ url: hrefOf(path), method: 'GET', mode: 'cors', ...extra });
const get = (path: string) => dispatch('fetch', { request: request(path) });
const open = (path: string) => dispatch('fetch', { request: request(path, { mode: 'navigate' }) });
const text = async (response: Response | undefined) => response?.text();

beforeEach(async () => {
    offline = false;
    version = 1;
    headers = {};
    status = 200;
    network.mockClear();
    caches = new FakeCacheStorage(network);
    load();
    await dispatch('install');
});

describe('service worker — pemasangan', () => {
    it('menyimpan halaman luring dan logo', () => {
        expect(caches.urls()).toEqual(expect.arrayContaining(['/luring', '/images/brand/logo.webp']));
    });

    it('membuang cache versi lama milik situs, bukan cache lain', async () => {
        await caches.open('tiara-halaman-v0');
        await caches.open('milik-lain');

        await dispatch('activate');

        expect(await caches.keys()).toContain('milik-lain');
        expect(await caches.keys()).not.toContain('tiara-halaman-v0');
        expect(caches.urls()).toContain('/luring');
    });
});

describe('service worker — yang tidak disentuh', () => {
    it.each([
        ['tautan Daftar', request('/daftar?unit=sdit', { mode: 'navigate' })],
        ['pratinjau', request('/pratinjau/abc', { mode: 'navigate' })],
        ['laporan CSP', request('/csp-report')],
        ['kiriman POST', request('/', { method: 'POST', mode: 'navigate' })],
        ['origin lain', { url: 'https://spmb.tiaraaksara.sch.id/', method: 'GET', mode: 'navigate' }],
        ['berkas lain', request('/sitemap.xml')],
    ])('%s diteruskan langsung ke jaringan', async (_name, target) => {
        network.mockClear();

        expect(await dispatch('fetch', { request: target })).toBeUndefined();
        expect(network).not.toHaveBeenCalled();
    });
});

describe('service worker — halaman', () => {
    it('mengutamakan jaringan, lalu menyajikan salinan saat luring', async () => {
        expect(await text(await open('/'))).toBe('/ v1');

        version = 2;
        expect(await text(await open('/'))).toBe('/ v2');

        offline = true;
        expect(await text(await open('/'))).toBe('/ v2');
    });

    it('halaman yang belum pernah dibuka diganti halaman luring', async () => {
        offline = true;

        expect(await text(await open('/spmb'))).toBe('/luring v1');
    });

    it('tidak menyimpan jawaban no-store maupun galat', async () => {
        headers = { 'Cache-Control': 'no-store, private' };
        await open('/rahasia');
        headers = {};
        status = 500;
        await open('/rusak');

        expect(caches.urls()).not.toContain('/rahasia');
        expect(caches.urls()).not.toContain('/rusak');
    });

    it('menyimpan paling banyak 20 halaman tanpa menggusur halaman luring', async () => {
        for (let i = 1; i <= 25; i++) await open(`/berita-${i}`);

        const pages = caches.urls().filter((url) => url.startsWith('/berita-'));
        expect(pages).toHaveLength(20);
        expect(pages).not.toContain('/berita-5');
        expect(pages).toContain('/berita-25');
        expect(caches.urls()).toContain('/luring');
    });

    it('memperbarui halaman luring sekali per masa hidup, supaya kontaknya tidak basi', async () => {
        version = 2;
        network.mockClear();

        await open('/');
        await open('/spmb');

        expect(network.mock.calls.filter(([target]) => target === '/luring')).toHaveLength(1);
        offline = true;
        expect(await text(await open('/belum'))).toBe('/luring v2');
    });
});

describe('service worker — aset dan foto', () => {
    it('aset build diambil dari cache setelah pertama kali', async () => {
        await get('/build/assets/main-abc.js');
        network.mockClear();
        version = 2;

        expect(await text(await get('/build/assets/main-abc.js'))).toBe('/build/assets/main-abc.js v1');
        expect(network).not.toHaveBeenCalled();
    });

    it('foto disajikan dari cache lalu diperbarui di latar', async () => {
        await get('/storage/1/foto.webp');
        version = 2;

        expect(await text(await get('/storage/1/foto.webp'))).toBe('/storage/1/foto.webp v1');
        expect(await text(await get('/storage/1/foto.webp'))).toBe('/storage/1/foto.webp v2');
    });

    it('foto yang tersimpan tetap tampil saat luring', async () => {
        await get('/storage/1/foto.webp');
        offline = true;

        expect(await text(await get('/storage/1/foto.webp'))).toBe('/storage/1/foto.webp v1');
    });

    it('logo tetap tampil di halaman luring', async () => {
        offline = true;

        expect(await text(await get('/images/brand/logo.webp'))).toBe('/images/brand/logo.webp v1');
    });
});

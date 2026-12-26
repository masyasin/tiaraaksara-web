import { test, expect, type Page } from '@playwright/test';

/**
 * PWA (ADR-008) di peramban sungguhan. Service worker butuh secure context,
 * sedangkan `http://tiara.test` bukan; flag di bawah menganggapnya aman.
 * Hanya Chromium (lihat playwright.config.ts). Butuh `npm run build`.
 */
test.use({
    // Chromium penuh: headless shell bawaan Playwright mengabaikan flag di bawah.
    channel: 'chromium',
    launchOptions: { args: ['--unsafely-treat-insecure-origin-as-secure=http://tiara.test'] },
});

const PORTAL = 'http://tiara.test';

/** Buka, tunggu worker mengambil alih, lalu muat ulang agar halaman ini tersimpan olehnya. */
async function install(page: Page, path = '/') {
    await page.goto(`${PORTAL}${path}`, { waitUntil: 'load' });
    await page.waitForFunction(() => navigator.serviceWorker.controller !== null);
    await page.reload({ waitUntil: 'load' });
}

const cachedPaths = (page: Page) =>
    page.evaluate(async () => {
        const paths: string[] = [];
        for (const name of await caches.keys()) {
            for (const request of await (await caches.open(name)).keys()) paths.push(new URL(request.url).pathname);
        }

        return paths;
    });

test.describe('PWA', () => {
    // Satu origin, satu PWA (ADR-009): halaman jenjang memakai manifest yang sama.
    for (const [name, path] of [['portal', '/'], ['jenjang', '/sd']] as const) {
        test(`${name}: manifest dan ikon diterima peramban untuk pemasangan`, async ({ page, context }) => {
            await install(page, path);
            const session = await context.newCDPSession(page);

            const manifest = await session.send('Page.getAppManifest');
            const { installabilityErrors } = await session.send('Page.getInstallabilityErrors');

            expect(manifest.errors).toEqual([]);
            expect(manifest.url).toBe(`${PORTAL}/manifest.webmanifest`);
            // Konteks Playwright mirip mode penyamaran; hanya keberatan itu yang boleh tersisa.
            expect(installabilityErrors.map((error) => error.errorId).filter((id) => id !== 'in-incognito')).toEqual([]);
        });
    }

    test('saat luring: halaman yang pernah dibuka tetap tampil, yang belum diganti halaman luring', async ({ page, context }) => {
        const violations: string[] = [];
        page.on('console', (message) => {
            if (/Content Security Policy/i.test(message.text())) violations.push(message.text());
        });
        await install(page);
        const heading = await page.locator('h1').first().innerText();
        await expect.poll(() => cachedPaths(page)).toContain('/');

        await context.setOffline(true);
        await page.reload({ waitUntil: 'load' });
        await expect(page.locator('h1').first()).toHaveText(heading, { useInnerText: true });

        await page.goto(`${PORTAL}/privasi`, { waitUntil: 'load' });
        await expect(page.getByRole('heading', { name: 'Anda Sedang Luring' })).toBeVisible();
        await expect(page.getByRole('img', { name: /Logo/ })).toHaveJSProperty('complete', true);
        expect(await page.getByRole('img', { name: /Logo/ }).evaluate((img: HTMLImageElement) => img.naturalWidth)).toBeGreaterThan(0);

        // Tautan di dalam paragraf mengikuti warna teks: biru bawaan tak terbaca di tema gelap.
        const phone = page.locator('p a[href^="tel:"]');
        expect(await phone.evaluate((a) => getComputedStyle(a).color)).toBe(await phone.evaluate((a) => getComputedStyle(a.parentElement!).color));

        expect(violations).toEqual([]);
        await context.setOffline(false);
    });

    test('yang tersimpan: halaman luring, aset build, tanpa tautan Daftar', async ({ page }) => {
        await install(page);

        await expect.poll(() => cachedPaths(page)).toContain('/luring');
        const paths = await cachedPaths(page);
        expect(paths.some((path) => path.startsWith('/build/assets/'))).toBe(true);
        expect(paths.filter((path) => path.startsWith('/daftar'))).toEqual([]);
    });
});

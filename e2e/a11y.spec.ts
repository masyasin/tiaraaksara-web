import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';

/**
 * T-035, 10 §1: axe pada beranda portal, enam halaman jenjang, dan halaman konten,
 * tema terang & gelap. Ambang lulus 10 §2: 0 pelanggaran `serious` atau `critical`.
 * Server situs (`tiara.test`) harus sudah berjalan.
 */

const PAGES = [
    'http://tiara.test/',
    'http://tiara.test/tkq',
    'http://tiara.test/tk',
    'http://tiara.test/sd',
    'http://tiara.test/smp',
    'http://tiara.test/smk',
    'http://tiara.test/daarel-allaamah',
    'http://tiara.test/profil',
    'http://tiara.test/berita',
    'http://tiara.test/galeri',
    'http://tiara.test/fasilitas',
    'http://tiara.test/prestasi',
    'http://tiara.test/agenda',
    'http://tiara.test/unduhan',
];

async function open(page: Page, url: string, theme: 'light' | 'dark') {
    await page.addInitScript((value) => {
        localStorage.setItem('tiara-theme', value);
        document.cookie = `tiara_theme=${value}; Path=/; SameSite=Lax`;
    }, theme);
    // Tanpa animasi: warna di tengah transisi bukan warna yang dibaca orang.
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto(url, { waitUntil: 'load' });
    await page.locator('footer').waitFor();
}

/**
 * Gerak dikurangi masih menyisakan pudar (07 §6), jadi emulasi saja tidak cukup:
 * axe harus membaca warna akhir, bukan warna di tengah animasi.
 */
async function settle(page: Page) {
    await page.waitForFunction(() =>
        document.getAnimations().every((animation) => animation.playState !== 'running' || animation.effect?.getComputedTiming().iterations === Infinity),
    );
}

/**
 * Testimoni dan slider beranda tetap berganti saat gerak dikurangi (07 §6,
 * §3.1.1), sehingga halaman yang memuatnya tidak pernah diam: dijeda lewat
 * tombolnya sendiri dulu.
 */
async function pauseAutoplay(page: Page) {
    for (const name of ['Jeda testimoni', 'Jeda slide']) {
        const pause = page.getByRole('button', { name });
        if (await pause.count() > 0) await pause.click();
    }
}

async function seriousViolations(page: Page): Promise<string[]> {
    await pauseAutoplay(page);
    await settle(page);
    const { violations } = await new AxeBuilder({ page }).analyze();

    return violations
        .filter((violation) => violation.impact === 'serious' || violation.impact === 'critical')
        .map((violation) => `${violation.id} (${violation.impact}): ${violation.nodes.map((node) => node.target.join(' ')).join(' | ')}`);
}

for (const theme of ['light', 'dark'] as const) {
    test.describe(`T-035 — axe, tema ${theme}`, () => {
        for (const url of PAGES) {
            test(url, async ({ page }) => {
                await open(page, url, theme);

                expect(await seriousViolations(page)).toEqual([]);
            });
        }

        test('artikel berita terbaru', async ({ page }) => {
            await open(page, 'http://tiara.test/berita', theme);
            const href = await page
                .locator('main a[href^="/berita/"]:not([href^="/berita/unit/"]):not([href^="/berita/halaman/"])')
                .first()
                .getAttribute('href');

            expect(href).not.toBeNull();
            await open(page, `http://tiara.test${href}`, theme);

            expect(await seriousViolations(page)).toEqual([]);
        });
    });
}

test('halaman masuk admin lolos axe', async ({ page }) => {
    await page.goto('http://admin.tiara.test/login', { waitUntil: 'load' });
    await page.locator('input[type="password"]').waitFor();

    expect(await seriousViolations(page)).toEqual([]);
});

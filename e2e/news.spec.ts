import { expect, test } from '@playwright/test';

// Halaman berita (T-028) di peramban nyata. Butuh berita terbit di `tiara.test`.
test.describe('T-028 — halaman berita', () => {
    test('daftar membuka detail berita', async ({ page }) => {
        await page.goto('http://tiara.test/berita');
        const link = page.locator('main a[href*="/berita/"]:not([href*="/unit/"]):not([href*="/halaman/"])').first();
        const address = await link.getAttribute('href');

        await link.click();

        await expect(page).toHaveURL(new RegExp(`${address!.split('/').pop()!}$`));
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    });

    // Header beranda dan berita sama isinya; header /spmb menukar menu dengan tombol "Beranda".
    for (const width of [320, 360, 390, 430, 480]) {
        test(`${width}px: nama yayasan di header tetap satu baris`, async ({ page }) => {
            await page.setViewportSize({ width, height: 800 });

            for (const address of ['http://tiara.test/', 'http://tiara.test/berita', 'http://tiara.test/spmb']) {
                await page.goto(address);
                await page.locator('footer').waitFor();
                await page.evaluate(() => document.fonts.ready);

                const lines = await page.locator('header').getByText('Tiara Aksara', { exact: true }).evaluate((el) => {
                    const range = document.createRange();
                    range.selectNodeContents(el);

                    return range.getClientRects().length;
                });

                expect(lines, address).toBe(1);
            }
        });
    }
});

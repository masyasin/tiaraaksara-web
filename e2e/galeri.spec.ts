import { expect, test } from '@playwright/test';

test.describe('lightbox galeri', () => {
    for (const [width, height] of [[390, 844], [1440, 900]] as const) {
        test(`${width}px: foto album terbuka di atas halaman dan bisa digeser`, async ({ page }) => {
            await page.setViewportSize({ width, height });
            await page.goto('http://tiara.test/galeri/gallery', { waitUntil: 'load' });
            const alamat = page.url();

            await page.locator('main ul a').first().click();

            const penampil = page.getByRole('dialog', { name: 'Penampil foto' });
            await expect(penampil).toBeVisible();
            expect(page.url()).toBe(alamat);

            const foto = penampil.getByRole('img');
            await expect.poll(() => foto.evaluate((img: HTMLImageElement) => img.complete && img.naturalWidth > 0)).toBe(true);
            // Foto dan kedua tombol geser utuh di dalam layar, tanpa saling menindih.
            await expect(foto).toBeInViewport({ ratio: 1 });
            const berikut = penampil.getByRole('button', { name: 'Foto berikutnya' });
            await expect(berikut).toBeInViewport({ ratio: 1 });
            const [gambar, tombol] = [(await foto.boundingBox())!, (await berikut.boundingBox())!];
            expect(gambar.y + gambar.height).toBeLessThanOrEqual(tombol.y);
            expect(await page.evaluate(() => getComputedStyle(document.documentElement).overflow)).toBe('hidden');

            await expect(penampil).toContainText('1 / ');
            await page.keyboard.press('ArrowRight');
            await expect(penampil).toContainText('2 / ');

            await page.keyboard.press('Escape');
            await expect(penampil).toBeHidden();
            // Fokus kembali ke foto pemicunya, bukan jatuh ke <body>.
            await expect(page.locator('main ul a').first()).toBeFocused();
        });
    }

    test('beranda: foto membuka penampil dengan tautan ke albumnya', async ({ page }) => {
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        await page.locator('#kehidupan a[aria-haspopup="dialog"]').first().click();

        const penampil = page.getByRole('dialog', { name: 'Penampil foto' });
        await expect(penampil.getByRole('link', { name: /Lihat album/ })).toHaveAttribute('href', /^\/galeri\//);
        await penampil.getByRole('button', { name: 'Tutup' }).click();
        await expect(penampil).toBeHidden();
    });
});

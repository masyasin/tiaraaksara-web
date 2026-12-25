import { expect, test } from '@playwright/test';

// Pencarian situs: perilaku <dialog> asli dan pindah halaman, yang tak bisa diuji di jsdom.
test.describe('pencarian situs', () => {
    const dialog = 'dialog[aria-label="Cari di situs"]';

    test('Ctrl+K membuka popup, Enter membuka hasil teratas', async ({ page }) => {
        await page.goto('http://tiara.test/');
        await page.locator('footer').waitFor();

        await page.keyboard.press('Control+k');
        await expect(page.locator(dialog)).toBeVisible();
        await expect(page.getByRole('searchbox')).toBeFocused();

        await page.getByRole('searchbox').fill('sdit');
        await page.keyboard.press('Enter');

        await expect(page).toHaveURL(/\/\/sdit\.tiara\.test\//);
    });

    test('Esc menutup popup dan mengembalikan fokus ke ikon', async ({ page }) => {
        await page.goto('http://tiara.test/');
        const trigger = page.getByRole('button', { name: 'Cari', exact: true });

        // Lewat papan ketik: Safari tidak memberi fokus pada tombol yang diklik tetikus.
        await trigger.focus();
        await page.keyboard.press('Enter');
        await page.getByRole('searchbox').fill('tahfidz');
        await page.keyboard.press('Escape');

        await expect(page.locator(dialog)).toHaveCount(0);
        await expect(trigger).toBeFocused();
    });

    test('hasil di halaman yang sama menggulir ke bagiannya', async ({ page }) => {
        await page.goto('http://tiara.test/');
        // Tombol pintas baru terpasang setelah React selesai memasang halaman.
        await page.locator('footer').waitFor();

        await page.keyboard.press('Control+k');
        await page.getByRole('searchbox').fill('fasilitas');
        await page.locator(`${dialog} a[href$="#fasilitas"]`).first().click();

        await expect(page.locator(dialog)).toHaveCount(0);
        await expect(page.locator('#fasilitas')).toBeInViewport();
    });

    test('tautan ke bagian di halaman lain mendarat di bagian itu', async ({ page }) => {
        await page.goto('http://sdit.tiara.test/#program');

        await expect(page.locator('#program')).toBeInViewport();
    });

    test('di ponsel hanya tombol header yang diringkas, tombol hero tetap lengkap', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('http://tiara.test/');
        await page.locator('footer').waitFor();
        // Teks yang disembunyikan secara visual (`sr-only`) berlebar 1 px.
        const wordWidth = (scope: string) =>
            page.locator(`${scope} a[href="/spmb"] span span`).first().evaluate((el) => el.getBoundingClientRect().width);

        expect(await wordWidth('header nav + div')).toBeLessThanOrEqual(1);
        expect(await wordWidth('main')).toBeGreaterThan(20);
    });

    for (const width of [360, 390]) {
        test(`ikon cari terlihat dan header tidak meluap di ${width} px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 800 });
            for (const url of ['http://tiara.test/', 'http://smkit.tiara.test/', 'http://tiara.test/spmb']) {
                await page.goto(url);
                await expect(page.getByRole('button', { name: 'Cari', exact: true })).toBeInViewport({ ratio: 1 });
                const overflow = await page.evaluate(() => {
                    const row = document.querySelector('header .wrap')!;
                    const edge = row.getBoundingClientRect().right - parseFloat(getComputedStyle(row).paddingRight);

                    return Math.max(...Array.from(row.querySelectorAll<HTMLElement>('a, button'), (el) => el).filter((el) => el.offsetParent).map((el) => el.getBoundingClientRect().right - edge));
                });
                expect(overflow, url).toBeLessThanOrEqual(1);
            }
        });
    }
});

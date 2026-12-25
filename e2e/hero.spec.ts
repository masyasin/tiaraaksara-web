import { test, expect, type Locator, type Page } from '@playwright/test';

/** T-024 — hero slider & navbar portal. Butuh situs yang sudah di-build di `tiara.test`. */

type Link = { url: string; label: string } | null;

const LINKED: Link[] = [
    { url: '/#jenjang', label: 'Lihat enam jenjang' },
    { url: '/#kehidupan', label: 'Lihat kegiatan siswa' },
    { url: '/#tentang', label: 'Tentang yayasan' },
];
/** Admin boleh mengosongkan tautan: slide pertama tanpa tombol kedua. */
const FIRST_UNLINKED: Link[] = [null, LINKED[1]!, LINKED[2]!];

/**
 * Tombol kedua hero diisi dari database. Dipaksa di sini agar uji tata letak
 * tidak bergantung pada isi database mesin yang menjalankannya.
 */
async function forceHeroLinks(page: Page, links: Link[]) {
    await page.addInitScript((forced) => {
        let data: { site?: { heroSlides: { link: Link }[] } } | undefined;
        Object.defineProperty(window, '__PAGE_DATA__', {
            configurable: true,
            get: () => data,
            set: (value: typeof data) => {
                value?.site?.heroSlides.forEach((slide, i) => {
                    slide.link = forced[i] ?? null;
                });
                data = value;
            },
        });
    }, links);
}

const open = async (page: Page, motion: 'reduce' | 'no-preference', width = 1440, height = 900, links = LINKED) => {
    await forceHeroLinks(page, links);
    await page.setViewportSize({ width, height });
    await page.emulateMedia({ reducedMotion: motion });
    await page.goto('http://tiara.test/', { waitUntil: 'load' });
    await page.evaluate(() => document.fonts.ready);
    const carousel = page.getByRole('region', { name: 'Sorotan Tiara Aksara' });
    return { carousel, slide: (n: number) => carousel.getByRole('group', { name: `${n} dari 3` }) };
};

/** Lebih lama dari satu putaran (6 dtk) — bila slide belum berganti, memang tertahan. */
const LONGER_THAN_ONE_SLIDE = 7500;

/**
 * Nama slide yang tampil sekarang. Putaran mulai saat slider terpasang, jadi di mesin
 * lambat halaman baru selesai dimuat setelah slide 1 lewat.
 */
const shownSlide = async (carousel: Locator) => {
    const shown = carousel.getByRole('group');
    await expect(shown).toHaveCount(1);
    return (await shown.getAttribute('aria-label'))!;
};
const nextSlide = (label: string) => `${(Number(label.split(' ')[0]) % 3) + 1} dari 3`;

test.describe('T-024 — hero slider', () => {
    // Sebagian uji menunggu satu sampai dua putaran penuh di luar waktu muat halaman.
    test.describe.configure({ timeout: 60_000 });

    test('berputar sendiri saat gerak diizinkan', async ({ page }) => {
        const { carousel } = await open(page, 'no-preference');
        await page.mouse.move(0, 0);

        const first = await shownSlide(carousel);
        await expect(carousel.getByRole('group', { name: nextSlide(first) })).toBeVisible({ timeout: 10_000 });
    });

    test('ditahan selama teksnya disorot, lanjut setelah ditinggalkan', async ({ page }) => {
        const { carousel } = await open(page, 'no-preference');

        await carousel.getByRole('group').hover();
        const held = await shownSlide(carousel);
        await page.waitForTimeout(LONGER_THAN_ONE_SLIDE);
        expect(await shownSlide(carousel)).toBe(held);

        await page.mouse.move(0, 0);
        await expect(carousel.getByRole('group', { name: nextSlide(held) })).toBeVisible({ timeout: 10_000 });
    });

    test('ditahan selama fokus papan ketik ada di dalamnya', async ({ page }) => {
        const { carousel } = await open(page, 'no-preference');
        await page.mouse.move(0, 0);

        await carousel.getByRole('button', { name: 'Slide berikutnya' }).focus();
        const held = await shownSlide(carousel);
        await page.waitForTimeout(LONGER_THAN_ONE_SLIDE);

        expect(await shownSlide(carousel)).toBe(held);
    });

    test('gerak dikurangi: diam, panah dan tombol putar tetap bekerja', async ({ page }) => {
        const { carousel, slide } = await open(page, 'reduce');
        await page.mouse.move(0, 0);

        await page.waitForTimeout(LONGER_THAN_ONE_SLIDE);
        await expect(slide(1)).toBeVisible();

        await carousel.getByRole('button', { name: 'Slide berikutnya' }).click();
        await expect(slide(2)).toBeVisible();

        await carousel.getByRole('button', { name: 'Putar slide otomatis' }).click();
        await page.mouse.move(0, 0);
        await expect(slide(3)).toBeVisible({ timeout: 10_000 });
    });

    test('laptop 1366×700: judul sampai kontrol slider muat di layar pertama', async ({ page }) => {
        const { carousel } = await open(page, 'reduce', 1366, 700);
        const next = (await carousel.getByRole('button', { name: 'Slide berikutnya' }).boundingBox())!;

        expect(next.y + next.height).toBeLessThanOrEqual(700);
    });

    test('ponsel 390×844: foto di atas judul, tombol daftar di layar pertama', async ({ page }) => {
        const { carousel } = await open(page, 'reduce', 390, 844);
        const photo = (await carousel.getByRole('img', { name: 'Siswi Tiara Aksara dalam upacara bendera' }).boundingBox())!;
        const title = (await carousel.getByRole('heading', { level: 1 }).boundingBox())!;
        const register = (await carousel.getByRole('link', { name: /Informasi SPMB/ }).boundingBox())!;

        expect(photo.y).toBeLessThan(title.y);
        expect(register.y + register.height).toBeLessThanOrEqual(844);
    });

    for (const { width, size, align } of [
        { width: 360, size: [30, 34], align: 'center' },
        { width: 390, size: [30, 34], align: 'center' },
        { width: 768, size: [44, 44], align: 'center' },
        { width: 1440, size: [40, 56], align: 'left' },
    ]) {
        test(`${width}px: ukuran dan letak judul mengikuti perangkat`, async ({ page }) => {
            const { carousel } = await open(page, 'reduce', width);
            const title = carousel.getByRole('heading', { level: 1 });
            const style = await title.evaluate((el) => ({ size: parseFloat(getComputedStyle(el).fontSize), align: getComputedStyle(el).textAlign }));

            expect(style.size).toBeGreaterThanOrEqual(size[0]!);
            expect(style.size).toBeLessThanOrEqual(size[1]!);
            expect(style.align).toBe(align);

            // Saat di tengah, seluruh tombol ikut sumbu yang sama.
            if (align !== 'center') return;
            const boxes = await Promise.all(
                [carousel.getByRole('link', { name: /Informasi SPMB/ }), carousel.getByRole('button', { name: 'Lihat enam jenjang' })].map((item) => item.boundingBox()),
            );
            const left = Math.min(...boxes.map((box) => box!.x));
            const right = Math.max(...boxes.map((box) => box!.x + box!.width));
            expect(Math.abs((left + right) / 2 - width / 2)).toBeLessThanOrEqual(2);
        });
    }

    for (const width of [360, 768]) {
        test(`${width}px: slide tanpa tautan — tombol SPMB tetap di tengah`, async ({ page }) => {
            const { carousel } = await open(page, 'reduce', width, 900, FIRST_UNLINKED);
            const box = (await carousel.getByRole('link', { name: /Informasi SPMB/ }).boundingBox())!;

            expect(Math.abs(box.x + box.width / 2 - width / 2)).toBeLessThanOrEqual(2);
        });
    }

    for (const width of [390, 1024, 1440]) {
        test(`${width}px: tinggi sama di setiap slide, tanpa gulir mendatar`, async ({ page }) => {
            const { carousel, slide } = await open(page, 'reduce', width, 900, FIRST_UNLINKED);
            const heights: number[] = [];

            for (const n of [1, 2, 3]) {
                await carousel.getByRole('button', { name: `Tampilkan slide ${n}` }).click();
                await expect(slide(n)).toBeVisible();
                heights.push(await carousel.evaluate((el) => el.getBoundingClientRect().height));
                expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBe(0);
            }

            expect(new Set(heights).size, heights.join(', ')).toBe(1);
        });
    }
});

test.describe('T-024 — navbar portal', () => {
    test('tembus di atas hero, padat setelah digulir, tingginya tetap', async ({ page }) => {
        await open(page, 'reduce', 1280);
        const header = page.locator('header').first();
        const bottom = () => header.evaluate((el) => el.getBoundingClientRect().bottom);

        await expect(header).toHaveAttribute('data-solid', 'false');
        await expect(header).toHaveCSS('background-color', /rgba\(.*, 0\)/);
        expect(await bottom()).toBe(80);

        await page.evaluate(() => window.scrollTo(0, 600));

        await expect(header).toHaveAttribute('data-solid', 'true');
        await expect(header).not.toHaveCSS('background-color', /rgba\(.*, 0\)/);
        expect(await bottom()).toBe(80);
    });

    test('garis bawah meluncur ke menu yang disorot', async ({ page }) => {
        await open(page, 'no-preference', 1280);
        const nav = page.locator('header nav');
        const mark = nav.locator('[data-testid="nav-indicator"]');
        await expect(mark).toHaveCSS('opacity', '0');

        for (const label of ['Profil', 'Fasilitas']) {
            // Tombol gulir selama seksinya di beranda, tautan setelah halamannya terbit.
            const item = nav.locator('a, button').filter({ hasText: new RegExp(`^${label}$`) });
            await item.hover();
            await expect(mark).toHaveCSS('opacity', '1');
            const target = (await item.boundingBox())!;
            // Garis harus berada tepat di dalam lebar menu yang disorot.
            await expect.poll(async () => {
                const box = (await mark.boundingBox())!;
                return box.x >= target.x - 1 && box.x + box.width <= target.x + target.width + 1 && box.width >= target.width / 2;
            }).toBe(true);
        }
    });
});

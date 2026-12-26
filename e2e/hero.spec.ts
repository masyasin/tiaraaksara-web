import { test, expect, type Locator, type Page } from '@playwright/test';

/** T-024 — hero slider & navbar portal. Butuh situs yang sudah di-build di `tiara.test`. */

type Forced = { mobile?: boolean | 'sebagian'; popup?: boolean };

/**
 * Slide dan popup dipaksa lewat skrip awal agar uji gerak dan tata letak tidak
 * bergantung pada isi database mesin yang menjalankannya.
 */
async function forceHero(page: Page, options: Forced = {}) {
    await page.addInitScript(({ mobile = true, popup = false }: Forced) => {
        const gambar = (w: number, h: number, warna: string, alt: string) => ({
            src: `data:image/svg+xml,${encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><rect width="100%" height="100%" fill="${warna}"/></svg>`)}`,
            srcset: '', width: w, height: h, alt, lqip: null,
        });
        const slide = (n: number, warna: string, title: string, link: { url: string; label: string } | null) => ({
            title,
            body: 'Keterangan singkat slide',
            link,
            image: gambar(1890, 1063, warna, `Foto slide ${n}`),
            imageMobile: mobile === true || (mobile === 'sebagian' && n === 1) ? gambar(1063, 1890, warna, `Foto slide ${n}`) : null,
        });
        const slides = [
            slide(1, 'teal', 'Mahkota ilmu untuk generasi berakhlak mulia.', { url: '/#jenjang', label: 'Lihat enam jenjang' }),
            slide(2, 'navy', 'Belajar dengan adab dan prestasi', { url: '/#kehidupan', label: 'Lihat kegiatan siswa' }),
            slide(3, 'maroon', 'Satu keluarga, enam jenjang', null),
        ];
        const popups = popup ? [{ title: 'Pengumuman uji', text: '', link: null, image: null, startsOn: '2000-01-01', endsOn: '2099-12-31', version: 'uji' }] : [];
        let data: { site?: Record<string, unknown> } | undefined;
        Object.defineProperty(window, '__PAGE_DATA__', {
            configurable: true,
            get: () => data,
            set: (value: typeof data) => {
                if (value?.site) Object.assign(value.site, { heroSlides: slides, popups });
                data = value;
            },
        });
    }, options);
}

const open = async (page: Page, { motion = 'no-preference', width = 1440, height = 900, ...forced }: Forced & { motion?: 'reduce' | 'no-preference'; width?: number; height?: number } = {}) => {
    await forceHero(page, forced);
    await page.setViewportSize({ width, height });
    await page.emulateMedia({ reducedMotion: motion });
    await page.goto('http://tiara.test/', { waitUntil: 'load' });
    await page.evaluate(() => document.fonts.ready);
    const carousel = page.getByRole('region', { name: 'Sorotan Tiara Aksara' });
    return { carousel, slide: (n: number) => carousel.getByRole('group', { name: `${n} dari 3` }) };
};

/** Animasi pembuka selesai, sehingga posisi yang diukur sudah posisi akhirnya. */
const settled = async (page: Page) => {
    await expect(page.locator('.slider-hero')).not.toHaveAttribute('data-masuk');
    await page.waitForTimeout(1000);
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

const box = async (locator: Locator) => (await locator.boundingBox())!;

test.describe('T-024 — hero slider', () => {
    // Sebagian uji menunggu satu sampai dua putaran penuh di luar waktu muat halaman.
    test.describe.configure({ timeout: 60_000 });

    // Keputusan engineer "Animasi Aktif": setelan kurangi gerak tidak menghentikan slider.
    for (const motion of ['no-preference', 'reduce'] as const) {
        test(`berputar sendiri (${motion}), berhenti setelah dijeda`, async ({ page }) => {
            const { carousel } = await open(page, { motion });
            await page.mouse.move(0, 0);

            const first = await shownSlide(carousel);
            await expect(carousel.getByRole('group', { name: nextSlide(first) })).toBeVisible({ timeout: 10_000 });

            await carousel.getByRole('button', { name: 'Jeda slide' }).click();
            await page.mouse.move(0, 0);
            const held = await shownSlide(carousel);
            await page.waitForTimeout(LONGER_THAN_ONE_SLIDE);
            expect(await shownSlide(carousel)).toBe(held);
        });
    }

    test('ditahan selama judulnya disorot, lanjut setelah ditinggalkan', async ({ page }) => {
        const { carousel } = await open(page);
        await settled(page);

        await carousel.getByRole('heading', { level: 2 }).hover();
        const held = await shownSlide(carousel);
        await page.waitForTimeout(LONGER_THAN_ONE_SLIDE);
        expect(await shownSlide(carousel)).toBe(held);

        await page.mouse.move(0, 0);
        await expect(carousel.getByRole('group', { name: nextSlide(held) })).toBeVisible({ timeout: 10_000 });
    });

    test('ditahan selama fokus papan ketik ada di dalamnya', async ({ page }) => {
        const { carousel } = await open(page);
        await page.mouse.move(0, 0);

        await carousel.getByRole('button', { name: 'Slide berikutnya' }).focus();
        const held = await shownSlide(carousel);
        await page.waitForTimeout(LONGER_THAN_ONE_SLIDE);

        expect(await shownSlide(carousel)).toBe(held);
    });

    test('kartu tetangga diklik dan kartu aktif diseret mengganti slide', async ({ page }) => {
        const { carousel, slide } = await open(page);
        await settled(page);
        await carousel.getByRole('button', { name: 'Jeda slide' }).click();
        await carousel.getByRole('button', { name: 'Tampilkan slide 1' }).click();

        await carousel.locator('[data-testid="hero-card"][data-offset="1"]').click({ position: { x: 24, y: 40 } });
        await expect(slide(2)).toBeVisible();
        await page.waitForTimeout(1000);

        const card = await box(slide(2));
        await page.mouse.move(card.x + card.width * 0.6, card.y + 80);
        await page.mouse.down();
        await page.mouse.move(card.x + card.width * 0.3, card.y + 80, { steps: 8 });
        await page.mouse.up();
        await expect(slide(3)).toBeVisible();
    });

    test('gerak ditahan selama popup pengumuman terbuka', async ({ page }) => {
        const { carousel } = await open(page, { popup: true });
        const states = () => carousel.evaluate((el) => [...new Set(el.getAnimations({ subtree: true }).filter((a) => a instanceof CSSAnimation).map((a) => a.playState))]);
        const popup = page.getByRole('dialog', { name: 'Pengumuman uji' });
        await expect(popup).toBeVisible();

        await expect.poll(states).toEqual(['paused']);

        await popup.getByRole('button', { name: 'Tutup' }).click();
        await expect.poll(states).toContain('running');
    });

    // Browser ikut menggulir kotak `overflow: hidden` saat menyorot isinya (fokus, cari di halaman).
    test('tidak tergeser ke samping oleh gulir otomatis', async ({ page }) => {
        const { carousel } = await open(page, { width: 1024, height: 768 });
        await settled(page);

        await carousel.getByRole('button', { name: 'Tampilkan slide 3' }).evaluate((el) => el.scrollIntoView({ block: 'center', inline: 'center' }));

        // Pengembaliannya berjalan pada peristiwa gulir, satu bingkai kemudian.
        await expect.poll(() => carousel.evaluate((el) => el.scrollLeft)).toBe(0);
    });

    test('laptop 1366×700: slide dan kontrolnya muat di layar pertama', async ({ page }) => {
        const { carousel } = await open(page, { width: 1366, height: 700 });
        await settled(page);

        const pause = await box(carousel.getByRole('button', { name: 'Jeda slide' }));

        expect(pause.y + pause.height).toBeLessThanOrEqual(700);
    });

    test('ponsel 390×844: foto tegak, tombol SPMB di layar pertama', async ({ page }) => {
        const { carousel, slide } = await open(page, { width: 390, height: 844 });
        await settled(page);
        await carousel.getByRole('button', { name: 'Jeda slide' }).click();
        await carousel.getByRole('button', { name: 'Tampilkan slide 1' }).click();

        const card = await box(slide(1));
        const register = await box(carousel.getByRole('link', { name: /Informasi SPMB/ }));
        const source = await slide(1).getByRole('img').evaluate((img: HTMLImageElement) => decodeURIComponent(img.currentSrc));

        expect(card.height / card.width).toBeGreaterThan(1.7);
        expect(source).toContain('width="1063"');
        expect(register.y + register.height).toBeLessThanOrEqual(844);
    });

    test('ponsel: bila ada slide tanpa foto tegak, semua memakai foto mendatar', async ({ page }) => {
        const { slide, carousel } = await open(page, { width: 390, height: 844, mobile: 'sebagian' });
        await settled(page);
        await carousel.getByRole('button', { name: 'Jeda slide' }).click();
        await carousel.getByRole('button', { name: 'Tampilkan slide 1' }).click();

        const card = await box(slide(1));
        const source = await slide(1).getByRole('img').evaluate((img: HTMLImageElement) => decodeURIComponent(img.currentSrc));

        expect(card.width / card.height).toBeGreaterThan(1.7);
        expect(source).toContain('width="1890"');
    });

    for (const [width, height] of [[360, 640], [390, 844], [768, 1024], [1024, 768], [1440, 900]] as const) {
        test(`${width}×${height}: kartu di tengah, tanpa gulir mendatar, tidak tertindih tombol chat`, async ({ page }) => {
            const { carousel, slide } = await open(page, { width, height });
            await settled(page);
            await carousel.getByRole('button', { name: 'Jeda slide' }).click();
            const heights: number[] = [];

            for (const n of [1, 2, 3]) {
                await carousel.getByRole('button', { name: `Tampilkan slide ${n}` }).click();
                await expect(slide(n)).toBeVisible();
                // Kartu meluncur 0,9 dtk dan di mesin sibuk mulainya terlambat: tunggu sampai tiba di tengah.
                await expect.poll(async () => {
                    const card = await box(slide(n));
                    return Math.abs(card.x + card.width / 2 - width / 2);
                }).toBeLessThanOrEqual(2);
                heights.push(await carousel.evaluate((el) => el.getBoundingClientRect().height));
                expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBe(0);
            }
            expect(new Set(heights).size, heights.join(', ')).toBe(1);

            const overlapped = await page.evaluate(() => {
                const fab = document.querySelector('.chat-fab')!.getBoundingClientRect();
                return Array.from(document.querySelectorAll<HTMLElement>('.slider-kaki .chip, .slider-kaca, .slider-kaki a, .slider-kaca button'))
                    .filter((el) => el.offsetParent)
                    .filter((el) => {
                        const r = el.getBoundingClientRect();
                        return r.right > fab.left && r.left < fab.right && r.bottom > fab.top && r.top < Math.min(fab.bottom, innerHeight);
                    })
                    .map((el) => el.getAttribute('aria-label') ?? el.textContent);
            });
            expect(overlapped).toEqual([]);
        });
    }
});

test.describe('T-024 — navbar portal', () => {
    test('tembus di atas hero, padat setelah digulir, tingginya tetap', async ({ page }) => {
        await open(page, { motion: 'reduce', width: 1280 });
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
        await open(page, { width: 1280 });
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

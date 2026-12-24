import { test, expect, type Page } from '@playwright/test';

/**
 * T-024 — kriteria terima (dipindah maju dari T-035 atas permintaan
 * engineer). Server situs (`*.tiara.test` via XAMPP/Apache, T-005) harus
 * sudah berjalan sebelum `npx playwright test` dijalankan.
 */

const HOSTS = [
    { name: 'portal', url: 'http://tiara.test/' },
    { name: 'tkq', url: 'http://tkq.tiara.test/' },
    { name: 'tkit', url: 'http://tkit.tiara.test/' },
    { name: 'sdit', url: 'http://sdit.tiara.test/' },
    { name: 'smpit', url: 'http://smpit.tiara.test/' },
    { name: 'smkit', url: 'http://smkit.tiara.test/' },
    { name: 'pesantren', url: 'http://pesantren.tiara.test/' },
];

/** Tema terang + lewati counter (`Counter`, durasi 1600ms, T-024 motion.tsx) agar potret stabil. */
async function openLight(page: Page, url: string) {
    await page.addInitScript(() => {
        try {
            localStorage.setItem('tiara-theme', 'light');
        } catch {
            /* mode privat — cookie di bawah cukup */
        }
        document.cookie = 'tiara_theme=light; Path=/; SameSite=Lax';
    });
    // Hero kini bergilir otomatis tiap 5 dtk (HERO_SLIDE_MS, Portal.tsx) — baku
    // `reduced-motion` di sini (hanya untuk potret baseline, bukan uji
    // perilaku reduced-motion itu sendiri, lihat describe terpisah di bawah)
    // agar potret tak kebetulan kejepret di tengah pergantian slide.
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await forceSpmbStatus(page, 'open');
    await page.goto(url, { waitUntil: 'load' });
    await page.waitForTimeout(1800);
}

/**
 * Label tombol mengikuti status SPMB; diseragamkan agar uji tidak bergantung pada
 * isi database mesin yang menjalankannya. Lewat setter, bukan `page.route`:
 * dokumen yang diganti membuat Chromium memblokir aset lokalnya.
 */
async function forceSpmbStatus(page: Page, status: 'open' | 'soon' | 'closed') {
    await page.addInitScript((forced) => {
        let data: { units?: { spmb: { status: string } }[] } | undefined;
        Object.defineProperty(window, '__PAGE_DATA__', {
            configurable: true,
            get: () => data,
            set: (value: typeof data) => {
                value?.units?.forEach((unit) => {
                    unit.spmb.status = forced;
                });
                data = value;
            },
        });
    }, status);
}

test.describe('T-024 — visual hero 7 host (tema terang)', () => {
    for (const host of HOSTS) {
        test(`hero ${host.name}`, async ({ page }) => {
            await openLight(page, host.url);
            const hero = page.locator('main > :first-child');
            await expect(hero).toHaveScreenshot(`hero-${host.name}.png`, { animations: 'disabled' });
        });
    }
});

test.describe('T-024 — font situs', () => {
    test('judul memakai Lora dan isi memakai Nunito, dimuat dari server sendiri', async ({ page }) => {
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        const heading = page.locator('h1').first();
        await expect(heading).toHaveCSS('font-family', /^"?Lora/);
        await expect(heading).toHaveCSS('font-weight', '600');
        await expect(page.locator('body')).toHaveCSS('font-family', /^"?Nunito/);
        // `font-family` saja lulus walau berkasnya gagal dimuat.
        const loaded = await page.evaluate(async () => {
            await document.fonts.ready;
            const families: string[] = [];
            document.fonts.forEach((face) => {
                if (face.status === 'loaded') families.push(face.family.replace(/"/g, ''));
            });
            return families;
        });
        expect(loaded).toContain('Lora');
        expect(loaded).toContain('Nunito');
    });
});

test.describe('T-024 — angka statistik tidak berdempetan', () => {
    for (const width of [390, 1024, 1280, 1920]) {
        test(`${width}px: antarkolom berjarak minimal 24 px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto('http://tiara.test/', { waitUntil: 'load' });
            await page.evaluate(() => document.fonts.ready);
            const list = page.locator('#tentang dl');
            await list.scrollIntoViewIfNeeded();
            await page.waitForTimeout(2200); // hitungan naik 1,6 dtk

            const cells = await list.evaluate((element) =>
                Array.from(element.children).map((cell) => {
                    const number = cell.querySelector('dd span')!;
                    const next = cell.nextElementSibling?.getBoundingClientRect();
                    const sameRow = next !== undefined && Math.abs(next.top - cell.getBoundingClientRect().top) < 2;
                    return { text: number.textContent ?? '', gap: sameRow ? next.left - number.getBoundingClientRect().right : null };
                }),
            );

            expect(cells).toHaveLength(4);
            for (const cell of cells) {
                expect(cell.text).not.toMatch(/^0/);
                if (cell.gap !== null) expect(cell.gap, `jarak setelah ${cell.text}`).toBeGreaterThanOrEqual(24);
            }
            expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBe(0);
        });
    }
});

test.describe('T-024 — judul navbar tidak menabrak tombol dan menu', () => {
    const cases = [360, 390, 1024, 1280].flatMap((width) => (['open', 'soon', 'closed'] as const).map((status) => ({ width, status })));
    for (const { width, status } of cases) {
        test(`${width}px, SPMB ${status}: tujuh situs`, async ({ page }) => {
            await page.setViewportSize({ width, height: 800 });
            await forceSpmbStatus(page, status);
            for (const { url, name } of HOSTS) {
                await page.goto(url, { waitUntil: 'load' });
                await page.evaluate(() => document.fonts.ready);
                const gap = await page.locator('header span.font-display').first().evaluate((title) => {
                    const range = document.createRange();
                    range.selectNodeContents(title);
                    const text = range.getBoundingClientRect();
                    const lefts = Array.from(title.closest('header')!.querySelectorAll('button, nav a'))
                        .map((element) => element.getBoundingClientRect())
                        .filter((box) => box.width > 0 && box.left >= text.left)
                        .map((box) => box.left);
                    return Math.min(...lefts) - text.right;
                });
                expect(gap, `${name} di ${width}px`).toBeGreaterThanOrEqual(8);
                // Isi header tidak boleh terdorong keluar layar.
                const overflow = await page.locator('header').first().evaluate((header) =>
                    Math.max(0, ...Array.from(header.querySelectorAll('button, a'))
                        .map((element) => element.getBoundingClientRect())
                        .filter((box) => box.width > 0)
                        .map((box) => box.right - document.documentElement.clientWidth)),
                );
                expect(overflow, `${name} di ${width}px: header melewati layar`).toBeLessThanOrEqual(0);
                // Menu tidak boleh menindih tombol di sebelahnya.
                const overlap = await page.locator('header').first().evaluate((header) => {
                    const links = Array.from(header.querySelectorAll('nav button'))
                        .map((element) => element.getBoundingClientRect())
                        .filter((box) => box.width > 0);
                    const controls = header.querySelector('nav + div')!.getBoundingClientRect();
                    return links.length === 0 ? 0 : Math.max(...links.map((box) => box.right)) - controls.left;
                });
                expect(overlap, `${name} di ${width}px: menu menindih tombol`).toBeLessThanOrEqual(0);
            }
        });
    }
});

test.describe('Informasi SPMB — satu tautan, halaman di tab baru', () => {
    for (const { width, height, mobile } of [
        { width: 390, height: 844, mobile: true },
        { width: 1280, height: 800, mobile: false },
    ]) {
        test(`${width}px: tautan membuka /spmb di tab baru`, async ({ page }) => {
            await page.setViewportSize({ width, height });
            await page.goto('http://tiara.test/', { waitUntil: 'load' });
            if (mobile) await page.getByRole('button', { name: 'Buka menu' }).click();

            const scope = mobile ? page.locator('#menu-ponsel') : page.locator('header nav + div');
            const link = scope.getByRole('link', { name: /Informasi SPMB/ });
            await expect(link).toHaveCount(1);
            await expect(link).toBeInViewport({ ratio: 1 });
            if (mobile) await expect(scope.locator('a')).toHaveCount(1);

            const [tab] = await Promise.all([page.context().waitForEvent('page'), link.click()]);
            await tab.waitForLoadState('load');
            expect(tab.url()).toBe('http://tiara.test/spmb');
            await expect(tab.getByRole('heading', { level: 1 })).toHaveText('Informasi SPMB');
            await expect(tab.getByRole('list', { name: 'Status per jenjang' }).getByRole('listitem')).toHaveCount(6);
            expect(await tab.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBe(0);
            // Halaman asal tetap di tempatnya.
            expect(page.url()).toBe('http://tiara.test/');
        });
    }
});

test.describe('T-024 — tombol utama teal, bukan emas', () => {
    test('tombol header portal bergradasi teal dengan tulisan putih', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.emulateMedia({ colorScheme: 'light' });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        const button = page.locator('header nav + div').getByRole('link', { name: /Informasi SPMB/ });
        await expect(button).toHaveCSS('background-image', /rgb\(14, 124, 132\).*rgb\(13, 76, 96\)/);
        await expect(button).toHaveCSS('color', 'rgb(255, 255, 255)');
    });
});

test.describe('T-024 — warna menu navbar', () => {
    for (const { url, name, color } of [
        { url: 'http://tiara.test/', name: 'header terang', color: 'rgba(20, 45, 53, 0.7)' },
        { url: 'http://pesantren.tiara.test/', name: 'header gelap', color: 'rgba(255, 255, 255, 0.8)' },
    ]) {
        test(`${name}: tautan menu memakai warnanya`, async ({ page }) => {
            await page.setViewportSize({ width: 1280, height: 800 });
            await page.emulateMedia({ colorScheme: 'light' });
            await page.goto(url, { waitUntil: 'load' });
            await expect(page.locator('header nav button').first()).toHaveCSS('color', color);
        });
    }
});

test.describe('T-024 — tema gelap tanpa kedip saat muat ulang', () => {
    test('kelas .dark sudah terpasang sebelum body dirender', async ({ page }) => {
        await page.addInitScript(() => {
            try {
                localStorage.setItem('tiara-theme', 'dark');
            } catch {
                /* noop */
            }
            document.cookie = 'tiara_theme=dark; Path=/; SameSite=Lax';
        });
        // `waitUntil: 'domcontentloaded'` cukup — skrip anti-kedip ber-nonce di
        // <head> (site.blade.php) berjalan sinkron sebelum <body> di-parse,
        // jadi kelas `.dark` wajib sudah ada di titik ini, bukan belakangan.
        await page.goto('http://tiara.test/', { waitUntil: 'domcontentloaded' });
        const hasDark = await page.evaluate(() => document.documentElement.classList.contains('dark'));
        expect(hasDark).toBe(true);
    });
});

test.describe('T-024 — logo PTN & mitra', () => {
    test('tampil dengan warna asli, tidak hitam putih atau diredupkan', async ({ page }) => {
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        const logos = page.locator('img[alt^="Logo "]:not([alt="Logo Tiara Aksara"])');
        // 6 PTN + 8 industri + 4 strategis.
        await expect(logos).toHaveCount(18);

        const muted = await logos.evaluateAll((images) =>
            images
                .map((image) => getComputedStyle(image))
                .filter((style) => style.filter !== 'none' || style.opacity !== '1')
                .map((style) => `${style.filter} / ${style.opacity}`),
        );
        expect(muted).toEqual([]);
    });
});

test.describe('T-024 — baris logo rapi', () => {
    for (const width of [390, 768, 1000, 1280, 1440]) {
        test(`tiap baris logo berisi jumlah yang sama di ${width} px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto('http://tiara.test/', { waitUntil: 'load' });

            for (const alt of ['Logo perguruan tinggi negeri', 'Logo mitra industri', 'Logo mitra kemitraan strategis']) {
                const logos = page.locator(`img[alt="${alt}"]`);
                await expect(logos.first()).toBeAttached();
                const perRow = await logos.evaluateAll((images) => {
                    const rows = new Map<number, number>();
                    for (const image of images) {
                        const box = image.getBoundingClientRect();
                        const row = Math.round((box.top + box.height / 2) / 30);
                        rows.set(row, (rows.get(row) ?? 0) + 1);
                    }
                    return Array.from(rows.values());
                });
                expect(new Set(perRow).size, `${alt}: ${perRow.join('+')}`).toBe(1);
            }
        });
    }
});

test.describe('T-024 — marquee galeri video', () => {
    test('bergerak sendiri, berhenti saat disorot', async ({ page }) => {
        await page.emulateMedia({ reducedMotion: 'no-preference' });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        const gallery = page.getByLabel('Galeri video');
        await gallery.scrollIntoViewIfNeeded();
        await page.mouse.move(0, 0);
        const position = () => gallery.evaluate((el) => el.scrollLeft);

        const start = await position();
        await expect.poll(position).toBeGreaterThan(start + 20);

        await gallery.hover();
        await page.waitForTimeout(200);
        const paused = await position();
        await page.waitForTimeout(600);
        expect(await position()).toBe(paused);
    });

    test('diam dan tanpa salinan saat gerak dikurangi', async ({ page }) => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        const gallery = page.getByLabel('Galeri video');
        await gallery.scrollIntoViewIfNeeded();
        await expect(gallery.locator('a')).toHaveCount(9);
        await page.waitForTimeout(600);
        expect(await gallery.evaluate((el) => el.scrollLeft)).toBe(0);
    });
});

test.describe('T-024 — prefers-reduced-motion', () => {
    test('chip ".enter" beralih ke keyframe fade-only (tanpa transform), konten tetap terlihat', async ({ page }) => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });
        // `.enter` (site.css §Motion) memakai keyframe `enter` (ada translateY) secara
        // normal; di bawah reduced-motion ditimpa ke `fade-only` (hanya opacity) —
        // ini bukti langsung animasi spasial dimatikan, bukan sekadar transform
        // "none" di akhir animasi (yang juga true untuk animasi normal setelah selesai).
        const chip = page.locator('.enter.chip').first();
        await expect(chip).toBeVisible();
        await expect(chip).toHaveCSS('animation-name', 'fade-only');
        await expect(chip).toHaveCSS('opacity', '1');
    });

    for (const width of [390, 1440]) {
        test(`pita keunggulan diam dan seluruh butirnya terlihat di ${width} px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.emulateMedia({ reducedMotion: 'reduce' });
            await page.goto('http://tiara.test/', { waitUntil: 'load' });

            const ribbon = page.locator('.ribbon');
            await expect(ribbon).toHaveCSS('animation-name', 'none');

            // Tanpa hitungan ini daftar kosong di bawah bisa lulus hanya karena selektornya meleset.
            await expect(ribbon.locator(':scope > :not([aria-hidden]) > span')).toHaveCount(8);

            // Pembungkusnya `overflow-hidden`: butir di luar lebar layar berarti hilang.
            const clipped = await ribbon.evaluate((el) =>
                Array.from(el.querySelectorAll(':scope > :not([aria-hidden]) > span'))
                    .filter((item) => {
                        const box = item.getBoundingClientRect();
                        return box.left < 0 || box.right > document.documentElement.clientWidth;
                    })
                    .map((item) => item.textContent),
            );
            expect(clipped).toEqual([]);
        });
    }
});

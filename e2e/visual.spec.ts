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
    await page.goto(url, { waitUntil: 'load' });
    await page.waitForTimeout(1800);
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

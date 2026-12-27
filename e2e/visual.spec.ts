import { test, expect, type Page } from '@playwright/test';

/**
 * T-024 — kriteria terima (dipindah maju dari T-035 atas permintaan
 * engineer). Server situs (`*.tiara.test` via XAMPP/Apache, T-005) harus
 * sudah berjalan sebelum `npx playwright test` dijalankan.
 */

const HOSTS = [
    { name: 'portal', url: 'http://tiara.test/' },
    { name: 'tkq', url: 'http://tiara.test/tkq' },
    { name: 'tkit', url: 'http://tiara.test/tk' },
    { name: 'sdit', url: 'http://tiara.test/sd' },
    { name: 'smpit', url: 'http://tiara.test/smp' },
    { name: 'smkit', url: 'http://tiara.test/smk' },
    { name: 'pesantren', url: 'http://tiara.test/daarel-allaamah' },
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
    await relayoutAfterFonts(page);
}

/**
 * Bila font web datang sesudah tata letak pertama, Chromium mempertahankan lipatan
 * `text-wrap: pretty` yang dihitung untuk font cadangan, sehingga potret berubah-ubah
 * menurut kecepatan font. Tata ulang sekali sesudah font siap agar potretnya tetap.
 */
async function relayoutAfterFonts(page: Page) {
    await page.evaluate(async () => {
        await document.fonts.ready;
        const main = document.querySelector('main');
        if (!main) return;
        main.style.display = 'none';
        void main.offsetHeight;
        main.style.display = '';
    });
}

/**
 * Gulir sampai header padat. React bisa belum menggambar saat `load`
 * (WebKit), sehingga halaman belum cukup tinggi dan `scrollTo` diam saja.
 */
async function scrollPastHero(page: Page) {
    await page.locator('footer').waitFor();
    await page.evaluate(() => window.scrollTo(0, 600));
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
            // Slider beranda berputar walau gerak dikurangi (07 §3.1.1): dijeda di slide pertama.
            const jeda = hero.getByRole('button', { name: 'Jeda slide' });
            if (await jeda.count() > 0) {
                await jeda.click();
                await hero.getByRole('button', { name: 'Tampilkan slide 1' }).click();
                // Klik meninggalkan fokus dan sorotan; keduanya tidak boleh ikut terpotret.
                await page.evaluate(() => (document.activeElement as HTMLElement | null)?.blur());
                await page.mouse.move(0, 0);
                await page.waitForTimeout(1500);
            }
            // Tombol melayang menumpang di atas hero; potret ini hanya menilai hero.
            await page.evaluate(() => document.querySelector('[data-testid="aksi-melayang"]')?.remove());
            await expect(hero).toHaveScreenshot(`hero-${host.name}.png`, { animations: 'disabled' });
        });
    }
});

test.describe('T-024 — font situs', () => {
    test('judul dan isi memakai Plus Jakarta Sans, dimuat dari server sendiri', async ({ page }) => {
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        // `h1` beranda hanya untuk pembaca layar; judul yang tampil di hero ada di bilah slider.
        const heading = page.locator('.slider-judul h2').first();
        await expect(heading).toHaveCSS('font-family', /^"?Plus Jakarta Sans/);
        await expect(heading).toHaveCSS('font-weight', '700');
        await expect(page.locator('body')).toHaveCSS('font-family', /^"?Plus Jakarta Sans/);
        // `font-family` saja lulus walau berkasnya gagal dimuat.
        const loaded = await page.evaluate(async () => {
            await document.fonts.ready;
            const families: string[] = [];
            document.fonts.forEach((face) => {
                if (face.status === 'loaded') families.push(face.family.replace(/"/g, ''));
            });
            return families;
        });
        expect(loaded).toContain('Plus Jakarta Sans');
    });
});

test.describe('T-024 — angka statistik tidak berdempetan', () => {
    for (const width of [390, 1024, 1280, 1920]) {
        test(`${width}px: antarkolom berjarak minimal 24 px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto('http://tiara.test/', { waitUntil: 'load' });
            await page.evaluate(() => document.fonts.ready);
            const list = page.locator('#angka dl');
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
    // 430 dan 480 px: ponsel besar. Di rentang itu nama yayasan pernah pecah dan menabrak tombol.
    const widths = [320, 360, 390, 430, 480, 540, 1024, 1280];
    const cases = widths.flatMap((width) => (['open', 'soon', 'closed'] as const).map((status) => ({ width, status })));
    for (const { width, status } of cases) {
        test(`${width}px, SPMB ${status}: tujuh situs`, async ({ page }) => {
            // Satu uji memuat tujuh situs; 30 detik tidak cukup bila banyak uji berjalan bersamaan.
            test.slow();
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
                // Nama yayasan satu baris; nama jenjang yang panjang boleh turun baris.
                if (name === 'portal') {
                    const lines = await page.locator('header span.font-display').first().evaluate((title) => {
                        const range = document.createRange();
                        range.selectNodeContents(title);
                        return range.getClientRects().length;
                    });
                    expect(lines, `nama yayasan di ${width}px`).toBe(1);
                }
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

test.describe('T-024 — header dan menu di ponsel', () => {
    test('390px: header berisi cari, tema, dan menu; SPMB baru tampil di dalam menu', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });
        const bar = page.locator('header nav + div');

        await expect(bar.getByRole('button', { name: /^Tema:/ })).toBeVisible();
        await expect(bar.getByRole('link', { name: /Informasi SPMB/ })).toHaveCount(0);

        await page.getByRole('button', { name: 'Buka menu' }).click();
        const menu = page.locator('#menu-ponsel');

        await expect(menu.getByRole('link', { name: /Informasi SPMB/ })).toBeVisible();
        await expect(menu.getByRole('button', { name: /^Tema:/ })).toHaveCount(0);
        const sizes = await menu.locator('.menu-item:not(.btn)').evaluateAll((items) => items.map((item) => parseFloat(getComputedStyle(item).fontSize)));
        expect(sizes.length).toBeGreaterThan(2);
        expect(Math.max(...sizes)).toBeLessThanOrEqual(22);
        // Tiap butir tetap cukup tinggi untuk disentuh.
        const heights = await menu.locator('.menu-item').evaluateAll((items) => items.map((item) => item.getBoundingClientRect().height));
        expect(Math.min(...heights)).toBeGreaterThanOrEqual(44);
    });

    test('768px: tombol SPMB tetap ada di header', async ({ page }) => {
        await page.setViewportSize({ width: 768, height: 900 });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        await expect(page.locator('header nav + div').getByRole('link', { name: /Informasi SPMB/ })).toBeVisible();
    });
});

test.describe('T-024 — tombol melayang', () => {
    for (const width of [320, 390, 768, 1024, 1440]) {
        test(`${width}px: chat dan panah naik tidak saling menindih maupun menutupi kaki halaman`, async ({ page }) => {
            await page.setViewportSize({ width, height: 844 });
            await page.emulateMedia({ reducedMotion: 'reduce' });
            await page.goto('http://tiara.test/', { waitUntil: 'load' });
            const chat = page.getByRole('link', { name: /chat kami/i });
            const naik = page.getByRole('button', { name: 'Kembali ke atas' });

            await expect(chat).toBeInViewport({ ratio: 1 });
            await expect(naik).toHaveCount(0);
            // Sapaan muncul sekali sesudah layar pertama, di atas tombol, lalu bisa ditutup.
            const sapaan = page.getByRole('link', { name: /ada yang bisa kami bantu/i });
            await page.evaluate(() => window.scrollTo(0, 600));
            await expect(sapaan).toBeInViewport({ ratio: 1 });
            await page.getByRole('button', { name: 'Tutup sapaan' }).click();
            await expect(sapaan).toHaveCount(0);

            await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
            await expect(naik).toBeInViewport({ ratio: 1 });

            const kotak = async (locator: typeof chat) => (await locator.boundingBox())!;
            const [c, n] = [await kotak(chat), await kotak(naik)];
            expect(n.y + n.height).toBeLessThanOrEqual(c.y);

            for (const teks of await page.locator('footer > div:last-child span').all()) {
                const t = await kotak(teks);
                for (const tombol of [c, n]) {
                    const tindih = t.x < tombol.x + tombol.width && tombol.x < t.x + t.width && t.y < tombol.y + tombol.height && tombol.y < t.y + t.height;
                    expect(tindih, await teks.innerText()).toBe(false);
                }
            }

            await naik.click();
            await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
        });
    }

    test('390px: menu ponsel menutupi tombol melayang', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });
        const box = (await page.getByRole('link', { name: /chat kami/i }).boundingBox())!;
        await page.getByRole('button', { name: 'Buka menu' }).click();

        await expect
            .poll(() => page.evaluate(([x, y]) => !!document.elementFromPoint(x!, y!)?.closest('#menu-ponsel'), [box.x + box.width - 20, box.y + box.height / 2]))
            .toBe(true);
    });
});

test.describe('T-026 — gambar halaman tampil utuh', () => {
    for (const width of [390, 1440]) {
        test(`${width}px: poster ambulans tidak terpotong`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto('http://tiara.test/ambulans', { waitUntil: 'load' });
            const image = page.locator('main article img').first();
            await expect(image).toBeVisible();

            const ratio = await image.evaluate(async (element: HTMLImageElement) => {
                await element.decode();
                const box = element.getBoundingClientRect();

                return { shown: box.width / box.height, natural: element.naturalWidth / element.naturalHeight };
            });

            expect(Math.abs(ratio.shown - ratio.natural)).toBeLessThan(0.02);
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
            // Menu juga memuat tautan halaman yang sudah terbit; jalan ke pendaftaran tetap satu.
            if (mobile) await expect(scope.locator('a[href$="/spmb"], a[href*="/daftar"]')).toHaveCount(1);
            // Menu terbuka sudah punya tombolnya; tombol yang sama di header disembunyikan.
            if (mobile) await expect(page.locator('header nav + div').getByRole('link', { name: /Informasi SPMB/ })).toHaveCount(0);

            const [tab] = await Promise.all([page.context().waitForEvent('page'), link.click()]);
            await tab.waitForLoadState('load');
            expect(tab.url()).toBe('http://tiara.test/spmb');
            await expect(tab.getByRole('heading', { level: 1 })).toHaveText('Informasi SPMB');
            await expect(tab.getByRole('list', { name: 'Status per jenjang' }).getByRole('listitem')).toHaveCount(5);
            expect(await tab.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBe(0);
            // Halaman asal tetap di tempatnya.
            expect(page.url()).toBe('http://tiara.test/');
        });
    }
});

test.describe('T-024 — tombol utama biru, bukan emas', () => {
    test('tombol header portal bergradasi biru dengan tulisan putih', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.emulateMedia({ colorScheme: 'light' });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });
        // Di puncak halaman header tembus di atas hero malam; tombol utama berlaku setelah padat.
        await scrollPastHero(page);

        const button = page.locator('header nav + div').getByRole('link', { name: /Informasi SPMB/ });
        await expect(button).toHaveCSS('background-image', /rgb\(7, 100, 176\).*rgb\(7, 75, 131\)/);
        await expect(button).toHaveCSS('color', 'rgb(255, 255, 255)');
    });
});

test.describe('T-024 — warna menu navbar', () => {
    for (const { url, name, color } of [
        { url: 'http://tiara.test/', name: 'header terang', color: 'rgba(18, 41, 64, 0.7)' },
        { url: 'http://tiara.test/daarel-allaamah', name: 'header gelap', color: 'rgba(255, 255, 255, 0.8)' },
    ]) {
        test(`${name}: tautan menu memakai warnanya`, async ({ page }) => {
            await page.setViewportSize({ width: 1280, height: 800 });
            await page.emulateMedia({ colorScheme: 'light' });
            await page.goto(url, { waitUntil: 'load' });
            // Header portal baru terang setelah digulir; header pesantren gelap di kedua keadaan.
            if (name === 'header terang') await scrollPastHero(page);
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

test.describe('T-024 — kartu alasan halaman jenjang berada di tengah', () => {
    // Jumlah kartu berasal dari admin: Pesantren punya tiga, jenjang lain empat.
    for (const host of HOSTS.filter((h) => ['sdit', 'pesantren'].includes(h.name))) {
        test(`${host.name} 1440px: jarak kiri dan kanan baris kartu sama`, async ({ page }) => {
            await page.goto(host.url, { waitUntil: 'load' });
            // `.wrap` berjarak tepi sama di kiri dan kanan; animasi muncul hanya menggeser tegak.
            const { left, right } = await page.locator('#profil .wrap').evaluate((wrap) => {
                const box = wrap.getBoundingClientRect();
                const cards = Array.from(wrap.querySelectorAll('[data-butir]'), (card) => card.getBoundingClientRect());
                return {
                    left: Math.min(...cards.map((c) => c.left)) - box.left,
                    right: box.right - Math.max(...cards.map((c) => c.right)),
                };
            });
            expect(Math.abs(left - right)).toBeLessThanOrEqual(2);
        });
    }
});

test.describe('T-025 — tanya jawab dan galeri Pesantren rapi', () => {
    // Pesantren: sembilan pertanyaan dan lima foto, jumlah yang dulu meninggalkan petak kosong.
    const { url } = HOSTS.find((h) => h.name === 'pesantren')!;

    test('1440px: kedua kolom tanya jawab berakhir sejajar', async ({ page }) => {
        await page.goto(url, { waitUntil: 'load' });
        // `evaluateAll` tidak menunggu, dan React bisa menggambar sesudah `load`.
        const columns = page.locator('#faq [data-faq-column]');
        await expect(columns).toHaveCount(2);
        const bawah = await columns.evaluateAll((kolom) => kolom.map((k) => k.lastElementChild!.getBoundingClientRect().bottom));

        expect(Math.abs(bawah[0]! - bawah[1]!)).toBeLessThanOrEqual(2);
    });

    for (const width of [390, 1440]) {
        test(`${width}px: tiap baris galeri terisi penuh`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto(url, { waitUntil: 'load' });
            // `offset*` tidak terpengaruh animasi muncul maupun zoom saat disorot.
            const sisa = await page.locator('#galeri ul').evaluate((ul: HTMLElement) => {
                const baris = new Map<number, number>();
                for (const li of Array.from(ul.children) as HTMLElement[]) {
                    baris.set(li.offsetTop, Math.max(baris.get(li.offsetTop) ?? 0, li.offsetLeft - ul.offsetLeft + li.offsetWidth));
                }
                return Array.from(baris.values(), (kanan) => ul.offsetWidth - kanan);
            });

            expect(sisa.length).toBeGreaterThan(1);
            expect(Math.max(...sisa.map(Math.abs))).toBeLessThanOrEqual(2);
        });
    }
});

test.describe('T-025 — daftar jenjang di footer', () => {
    // Ponsel: lima jenjang bersanding tiga kolom. Di layar lebar footernya sudah berkolom.
    // Di halaman Pesantren (lembaga terkait) daftar itu berjudul "Lembaga Terkait".
    for (const [width, kolom] of [[320, 3], [390, 3], [1440, 1]] as const) {
        test(`${width}px: ${kolom} kolom, nama tidak terpotong`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto(HOSTS.find((h) => h.name === 'pesantren')!.url, { waitUntil: 'load' });
            const list = page.locator('#kontak ul[aria-label="Lembaga Terkait"] > li');
            await expect(list).toHaveCount(5);
            const butir = await list.evaluateAll((items) => items.map((li) => {
                const a = li.firstElementChild!.getBoundingClientRect();
                return { x: Math.round(li.getBoundingClientRect().x), luber: a.right - li.getBoundingClientRect().right };
            }));

            expect(new Set(butir.map((b) => b.x)).size).toBe(kolom);
            expect(Math.max(...butir.map((b) => b.luber))).toBeLessThanOrEqual(1);
        });
    }

    for (const width of [320, 390]) {
        test(`${width}px: hak cipta dan pengembang di tengah`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto(HOSTS.find((h) => h.name === 'pesantren')!.url, { waitUntil: 'load' });
            const teks = page.locator('#kontak > div:last-child > div > span');
            await expect(teks).toHaveCount(2);
            const baris = await teks.evaluateAll((spans) => spans.map((span) => {
                const r = span.getBoundingClientRect();
                return { geser: r.left + r.width / 2 - document.documentElement.clientWidth / 2, rata: getComputedStyle(span).textAlign };
            }));

            for (const b of baris) {
                expect(Math.abs(b.geser)).toBeLessThanOrEqual(2);
                expect(b.rata).toBe('center');
            }
        });
    }
});

test.describe('T-025 — foto utama Pesantren', () => {
    for (const width of [390, 768]) {
        test(`${width}px: lengkung foto berada di tengah`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto(HOSTS.find((h) => h.name === 'pesantren')!.url, { waitUntil: 'load' });
            // `offset*` tidak terpengaruh animasi masuk.
            // Seksi pertama adalah hero; `.group` di dalamnya lengkung foto utama.
            const geser = await page.locator('main section').first().locator('.group').evaluate((foto: HTMLElement) =>
                foto.offsetLeft + foto.offsetWidth / 2 - (foto.offsetParent as HTMLElement).offsetWidth / 2);

            expect(Math.abs(geser)).toBeLessThanOrEqual(2);
        });
    }
});

test.describe('T-024 — logo PTN & mitra', () => {
    test('tampil dengan warna asli, tidak hitam putih atau diredupkan', async ({ page }) => {
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        // Kartu jenjang dan panel lembaga terkait boleh menampilkan logo lembaga; yang dihitung di sini logo mitra.
        const logos = page.locator('main section:not(#jenjang):not(#lembaga-terkait) img[alt^="Logo "]:not([alt="Logo Tiara Aksara"])');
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

test.describe('T-024 — foto cukup tajam', () => {
    // `object-cover` merender foto mendatar jauh lebih lebar daripada bingkai tingginya; `sizes` harus ikut.
    for (const [lebar, kepadatan] of [[1440, 1], [390, 2]] as const) {
        test.describe(`${lebar} px`, () => {
            test.use({ viewport: { width: lebar, height: 900 }, deviceScaleFactor: kepadatan });

            test('foto sambutan ketua dan cerita yayasan memuat berkas yang cukup lebar', async ({ page }) => {
                await page.goto('http://tiara.test/', { waitUntil: 'load' });

                for (const foto of await page.locator('#sambutan img, #tentang img').all()) {
                    await foto.scrollIntoViewIfNeeded();
                    const kurang = await foto.evaluate(async (el) => {
                        const img = el as HTMLImageElement;
                        await img.decode();
                        // `naturalWidth` pada `srcset` sudah dibagi kepadatan; baca berkasnya sendiri.
                        const berkas = new Image();
                        berkas.src = img.currentSrc;
                        await berkas.decode();
                        const rasio = berkas.naturalWidth / berkas.naturalHeight;
                        const butuh = Math.max(img.clientWidth, img.clientHeight * rasio) * window.devicePixelRatio;

                        // Toleransi pembulatan satu-dua piksel.
                        return Math.floor(butuh - berkas.naturalWidth - 2);
                    });

                    expect(kurang, (await foto.getAttribute('alt')) ?? '').toBeLessThanOrEqual(0);
                }
            });
        });
    }
});

test.describe('T-024 — susunan rapat dan sejajar', () => {
    test('dari kartu jenjang ke judul seksi berikutnya paling jauh 180 px', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        const bottom = await page.locator('#jenjang ul').evaluate((el) => el.getBoundingClientRect().bottom);
        const top = await page.locator('#jenjang + section h2').evaluate((el) => el.getBoundingClientRect().top);

        expect(top - bottom).toBeLessThanOrEqual(180);
    });

    test('pita keunggulan tersusun dua baris di layar lebar', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        const items = page.locator('.ribbon > li');
        await expect(items).toHaveCount(8);
        const tops = await items.evaluateAll((list) => list.map((li) => Math.round(li.getBoundingClientRect().top)));

        expect(new Set(tops).size, tops.join(', ')).toBe(2);
    });

    // Keputusan engineer (26 Des 2026): pita diam untuk semua orang, jadi tidak butuh tombol jeda (WCAG 2.2.2).
    for (const width of [390, 1440]) {
        test(`pita keunggulan diam dan seluruh butirnya terlihat di ${width} px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.emulateMedia({ reducedMotion: 'no-preference' });
            await page.goto('http://tiara.test/', { waitUntil: 'load' });

            const ribbon = page.locator('.ribbon');
            await expect(ribbon).toHaveCSS('animation-name', 'none');
            // Tanpa hitungan ini daftar kosong di bawah bisa lulus hanya karena selektornya meleset.
            await expect(ribbon.locator('li')).toHaveCount(8);

            const clipped = await ribbon.evaluate((el) =>
                Array.from(el.querySelectorAll('li'))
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

test.describe('T-024 — jarak tepi kiri dan kanan seragam', () => {
    // Isi melebar mengikuti layar sampai 1240 px; tidak pernah menyusut di layar yang lebih lebar.
    for (const { width, tepi } of [
        { width: 390, tepi: 20 },
        { width: 1280, tepi: 60 },
        { width: 1440, tepi: 100 },
        { width: 1920, tepi: 340 },
    ]) {
        test(`beranda ${width}px: jarak tepi ${tepi} px di kiri dan kanan`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto('http://tiara.test/', { waitUntil: 'load' });
            await page.locator('footer').waitFor();

            const jarak = await page.locator('#jenjang .wrap').evaluate((wrap) => {
                const box = wrap.getBoundingClientRect();
                const style = getComputedStyle(wrap);
                return [
                    Math.round(box.left + parseFloat(style.paddingLeft)),
                    Math.round(document.documentElement.clientWidth - box.right + parseFloat(style.paddingRight)),
                ];
            });

            expect(jarak).toEqual([tepi, tepi]);
        });
    }

    for (const width of [390, 1440]) {
        test(`beranda ${width}px: galeri dan pita tidak melewati tepi isi`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto('http://tiara.test/', { waitUntil: 'load' });
            await page.locator('footer').waitFor();

            const { left, right, clips, firstCards } = await page.evaluate(() => {
                const wrap = document.querySelector('#jenjang .wrap')!;
                const box = wrap.getBoundingClientRect();
                const style = getComputedStyle(wrap);
                return {
                    left: box.left + parseFloat(style.paddingLeft),
                    right: box.right - parseFloat(style.paddingRight),
                    // Area gulir memotong di tepi luar kotaknya, bukan di tepi padding.
                    clips: Array.from(document.querySelectorAll('.snap-x-row, .ribbon'), (el) => el.getBoundingClientRect()).map((r) => ({ left: r.left, right: r.right })),
                    // Ditambah `scrollLeft`: posisi kartu sebelum galeri bergerak sendiri.
                    firstCards: Array.from(document.querySelectorAll('.snap-x-row'), (el) => el.firstElementChild!.getBoundingClientRect().left + el.scrollLeft),
                };
            });

            // Pita, galeri fasilitas, slider berita, galeri video.
            expect(clips).toHaveLength(4);
            // Galeri diberi 6 px untuk garis fokus keyboard.
            for (const clip of clips) {
                expect(clip.left).toBeGreaterThanOrEqual(left - 6.5);
                expect(clip.right).toBeLessThanOrEqual(right + 6.5);
            }
            expect(firstCards).toHaveLength(3);
            for (const card of firstCards) expect(Math.abs(card - left)).toBeLessThanOrEqual(1);
        });
    }
});

test.describe('T-024 — lima pintu jenjang sama besar', () => {
    for (const { width, perRow } of [
        { width: 768, perRow: 3 },
        { width: 1024, perRow: 5 },
        { width: 1440, perRow: 5 },
    ]) {
        test(`${width}px: ${perRow} pintu per baris, selebar kontainer`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.emulateMedia({ reducedMotion: 'reduce' });
            await page.goto('http://tiara.test/', { waitUntil: 'load' });

            const list = page.locator('#jenjang ul');
            const { doors, right } = await list.evaluate((ul) => ({
                doors: Array.from(ul.children, (li) => {
                    const box = li.getBoundingClientRect();
                    return { top: Math.round(box.top), width: Math.round(box.width), right: box.right };
                }),
                right: ul.getBoundingClientRect().right,
            }));

            expect(doors).toHaveLength(5);
            expect(new Set(doors.map((door) => door.width)).size).toBe(1);
            expect(new Set(doors.map((door) => door.top)).size).toBe(Math.ceil(5 / perRow));
            expect(Math.abs(right - doors[perRow - 1]!.right)).toBeLessThanOrEqual(2);
        });
    }
});

test.describe('T-024 — tanya jawab', () => {
    async function measure(page: Page, url: string, width: number) {
        await page.setViewportSize({ width, height: 900 });
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goto(url, { waitUntil: 'load' });
        await page.evaluate(() => document.fonts.ready);
        await expect(page.locator('#faq h3').first()).toBeAttached();
        const cards = await page.locator('#faq h3').evaluateAll((headers) =>
            headers.map((header) => {
                const card = header.parentElement!;
                const box = card.getBoundingClientRect();
                const button = header.querySelector('button')!;
                return {
                    left: Math.round(box.left),
                    top: Math.round(box.top),
                    height: Math.round(box.height),
                    open: button.getAttribute('aria-expanded') === 'true',
                    color: getComputedStyle(card).backgroundColor,
                    border: getComputedStyle(card).borderBottomWidth,
                    size: parseFloat(getComputedStyle(button).fontSize),
                };
            }),
        );
        const footer = await page.locator('footer#kontak').evaluate((el) => getComputedStyle(el).backgroundColor);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(cards.length).toBeGreaterThan(1);
        expect(new Set(cards.map((card) => card.color))).toEqual(new Set([footer]));
        // Garis bawaan shadcn tampak sebagai garis terang di bawah kartu pada tema gelap.
        expect(new Set(cards.map((card) => card.border))).toEqual(new Set(['0px']));
        expect(overflow).toBe(0);
        return cards;
    }

    for (const url of ['http://tiara.test/', 'http://tiara.test/spmb']) {
        test(`${url} 1440px: dua kolom rata, kartu sewarna footer, teks besar`, async ({ page }) => {
            const cards = await measure(page, url, 1440);
            const lefts = [...new Set(cards.map((card) => card.left))];

            expect(lefts).toHaveLength(2);
            const [first, second] = lefts.map((left) => cards.filter((card) => card.left === left));
            expect(first![0]!.top).toBe(second![0]!.top);
            expect(Math.abs(first!.length - second!.length)).toBeLessThanOrEqual(1);
            expect(new Set(cards.filter((card) => !card.open).map((card) => card.height)).size).toBe(1);
            expect(Math.min(...cards.map((card) => card.size))).toBeGreaterThanOrEqual(20);
        });
    }

    test('beranda 390px: satu kolom', async ({ page }) => {
        const cards = await measure(page, 'http://tiara.test/', 390);

        expect(new Set(cards.map((card) => card.left)).size).toBe(1);
        expect(Math.min(...cards.map((card) => card.size))).toBeGreaterThanOrEqual(18);
    });

    test('situs jenjang: kartu sewarna footernya, teks besar', async ({ page }) => {
        const cards = await measure(page, 'http://tiara.test/sd', 1440);

        expect(Math.min(...cards.map((card) => card.size))).toBeGreaterThanOrEqual(20);
    });
});

test.describe('T-024 — prefers-reduced-motion', () => {
    test('elemen ".enter" beralih ke keyframe fade-only (tanpa transform), konten tetap terlihat', async ({ page }) => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        // Halaman jenjang: slider beranda punya aturannya sendiri (07 §3.1.1).
        await page.goto('http://tiara.test/sd', { waitUntil: 'load' });
        // `.enter` (site.css §Motion) memakai keyframe `enter` (ada translateY) secara
        // normal; di bawah reduced-motion ditimpa ke `fade-only` (hanya opacity) —
        // ini bukti langsung animasi spasial dimatikan, bukan sekadar transform
        // "none" di akhir animasi (yang juga true untuk animasi normal setelah selesai).
        const masuk = page.locator('main .enter').first();
        await expect(masuk).toBeVisible();
        await expect(masuk).toHaveCSS('animation-name', 'fade-only');
        await expect(masuk).toHaveCSS('opacity', '1');
    });

    test('bintang hias kartu angka tidak berputar', async ({ page }) => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        const card = page.locator('.kartu-angka').first();
        await expect(card).toBeVisible();
        // Sudut "daun" berasal dari kelas Tailwind; salah eja kelas membuatnya jadi kotak siku.
        await expect(card).not.toHaveCSS('border-radius', '0px');
        // Digambar di `::after`, jadi tidak ikut aturan `.spin-slow`.
        expect(await card.evaluate((el) => getComputedStyle(el, '::after').animationName)).toBe('none');
    });

    test('kartu alasan dan kurikulum: sudut daun, teks di tengah, bintang hias diam', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        for (const id of ['alasan', 'kurikulum']) {
            const card = page.locator(`#${id} li`).first();
            await expect(card).toHaveCSS('text-align', 'center');
            // Dua sudut bersebelahan berbeda jari-jarinya; kelas yang salah eja membuatnya siku.
            await expect(card).toHaveCSS('border-top-left-radius', '44px');
            await expect(card).toHaveCSS('border-top-right-radius', '16px');
            const bintang = await card.evaluate((el) => {
                const s = getComputedStyle(el, '::after');
                return { isi: s.content, gerak: s.animationName };
            });
            expect(bintang).toEqual({ isi: '""', gerak: 'none' });
        }
    });

    test('denyut di tombol chat mati', async ({ page }) => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        await expect(page.locator('.chat-halo')).toHaveCSS('animation-name', 'none');
    });

    // Permintaan engineer (26 Des 2026): teks berjalan tetap bergerak; tombol jedanya wajib ada (WCAG 2.2.2).
    test('teks berjalan tetap bergerak saat efek animasi dimatikan, dan bisa dijeda', async ({ page }) => {
        // Data disuntikkan agar tidak bergantung pada isi database (lihat `forceSpmbStatus`).
        await page.addInitScript(() => {
            let data: { site?: { popups: unknown[]; ticker: unknown[] } } | undefined;
            Object.defineProperty(window, '__PAGE_DATA__', {
                configurable: true,
                get: () => data,
                set: (value: typeof data) => {
                    if (value?.site) {
                        value.site.popups = [];
                        value.site.ticker = [{ text: 'Uji teks berjalan', href: null, startsOn: null, endsOn: null }];
                    }
                    data = value;
                },
            });
        });
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goto('http://tiara.test/', { waitUntil: 'load' });

        const track = page.locator('.ticker-track');
        await expect(track).toContainText('Uji teks berjalan');
        await expect(track).toHaveCSS('animation-name', 'ticker');
        await expect(track).toHaveCSS('animation-play-state', 'running');

        await page.getByRole('button', { name: 'Jeda teks berjalan' }).click();
        await page.mouse.move(0, 0);
        await expect(track).toHaveCSS('animation-play-state', 'paused');
    });
});

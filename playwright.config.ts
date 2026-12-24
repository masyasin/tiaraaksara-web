import { defineConfig, devices } from '@playwright/test';

/**
 * T-024 (kriteria terima, dipindah maju dari T-035 atas permintaan langsung
 * engineer): baseline visual hero 7 host, tema gelap tanpa kedip, dan
 * reduced-motion. Server situs (XAMPP/Apache vhost `*.tiara.test`) harus
 * sudah berjalan — tidak ada `webServer` di sini, sama seperti alur
 * verifikasi manual sepanjang sesi ini.
 */
export default defineConfig({
    testDir: './e2e',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: 'list',
    expect: {
        toHaveScreenshot: { maxDiffPixelRatio: 0.002 },
    },
    use: {
        trace: 'retain-on-failure',
    },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } } },
        // pwa.spec butuh flag Chromium agar host http lokal dianggap aman (ADR-008);
        // WebKit tak punya padanannya, jadi Safari diuji manual di staging ber-HTTPS.
        { name: 'webkit', use: { ...devices['Desktop Safari'], viewport: { width: 1440, height: 900 } }, testIgnore: /pwa\.spec/ },
    ],
});

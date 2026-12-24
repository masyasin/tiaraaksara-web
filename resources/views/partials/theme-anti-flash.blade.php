{{--
    Tema gelap tanpa kedip (FR-008, 07 §5): halaman di-cache penuh per
    BR-010, jadi kelas `.dark` tidak bisa ditentukan server — skrip inline
    kecil ini membacanya dari localStorage/cookie dan memasangnya SEBELUM CSS
    dimuat. Kunci penyimpanan harus sama dengan
    `resources/js/site/lib/theme.ts` (THEME_STORAGE_KEY/THEME_COOKIE_NAME).
    Dipakai `site.blade.php` dan `layouts/error.blade.php` (halaman statis
    tanpa React, T-026) — satu sumber supaya kedua salinan tidak melenceng.
--}}
<script nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var mode = null;
        try { mode = localStorage.getItem('tiara-theme'); } catch (e) {}
        if (!mode) {
            var m = document.cookie.match(/(?:^|; )tiara_theme=([^;]+)/);
            mode = m ? decodeURIComponent(m[1]) : 'system';
        }
        var dark = mode === 'dark' || (mode === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        if (dark) document.documentElement.classList.add('dark');
    })();
</script>

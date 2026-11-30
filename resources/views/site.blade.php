<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'Yayasan Sekolah Islam Tiara Aksara')</title>
        {{--
            Tema gelap tanpa kedip (FR-008, 07 §5): halaman di-cache penuh per
            BR-010, jadi kelas `.dark` tidak bisa ditentukan server — skrip
            inline kecil ini membacanya dari localStorage/cookie dan
            memasangnya SEBELUM CSS dimuat. Kunci penyimpanan harus sama
            dengan `resources/js/site/lib/theme.ts` (THEME_STORAGE_KEY/
            THEME_COOKIE_NAME).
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
        @vite('resources/js/site/main.tsx')
    </head>
    <body>
        <div id="site-root"></div>
    </body>
</html>

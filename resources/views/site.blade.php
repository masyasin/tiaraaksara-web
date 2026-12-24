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
        @isset($pageData)
            {{--
                Data halaman (ADR-002, 05 §2.1, T-025): React membacanya
                lewat `window.__PAGE_DATA__` (resources/js/site/types/
                page-data.ts). JSON mentah (bukan `Js::from`, yang
                menghasilkan pernyataan `JSON.parse('...')`, bukan dokumen
                JSON murni) dengan flag HEX agar aman di dalam <script>
                (T-026 menambah SEO meta/JSON-LD/noscript; bukan task ini).
            --}}
            <script type="application/json" id="page-data" nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}">{!! json_encode($pageData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
            <script nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}">
                window.__PAGE_DATA__ = JSON.parse(document.getElementById('page-data').textContent);
            </script>
        @endisset
        @vite('resources/js/site/main.tsx')
    </head>
    <body>
        <div id="site-root"></div>
    </body>
</html>

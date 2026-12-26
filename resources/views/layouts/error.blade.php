<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? 'Yayasan Sekolah Islam Tiara Aksara' }}</title>
        @include('partials.favicon')
        @isset($description)
            <meta name="description" content="{{ $description }}">
        @endisset
        @isset($canonical)
            <link rel="canonical" href="{{ $canonical }}">
        @endisset
        @isset($robotsNoindex)
            <meta name="robots" content="noindex">
        @endisset
        @include('partials.theme-anti-flash')
        {{--
            SENGAJA tanpa @vite() (beda dari site.blade.php): halaman ini
            harus tetap tampil bermerek walau build aset rusak/manifest
            hilang — justru kondisi yang paling mungkin terjadi saat error
            500 sungguhan (dibuktikan ProductionConfigTest yang memicu
            exception nyata tanpa disableVite()). Nilai warna di bawah
            SENGAJA duplikat literal dari :root/.dark pada site.css
            (bukan rujukan var CSS dari situ), supaya halaman ini berdiri
            sendiri tanpa bergantung pada stylesheet manapun.
        --}}
        <style nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}">
            :root { --paper: 255 255 255; --ink: 18 41 64; --muted: 83 102 123; }
            .dark { --paper: 11 21 33; --ink: 230 238 247; --muted: 158 174 194; }
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 4rem 1.5rem;
                background: rgb(var(--paper));
                color: rgb(var(--ink));
                font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            }
            .error-shell { max-width: 36rem; text-align: center; }
            .error-shell img { height: 3rem; margin: 0 auto 1.5rem; display: block; }
            .error-shell h1 { font-size: 1.5rem; font-weight: 600; margin: 0 0 1rem; }
            .error-shell p { color: rgb(var(--muted)); line-height: 1.6; margin: 0 0 1.5rem; }
            .error-links { display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem 1rem; font-size: .875rem; padding: 0; margin: 0; list-style: none; }
            .error-shell a, .error-article a { color: inherit; text-decoration: underline; text-underline-offset: 2px; }
            .error-article { max-width: 42rem; text-align: left; }
            .error-article header { text-align: center; margin-bottom: 1.5rem; }
            .error-article img { height: 3rem; margin: 0 auto .5rem; display: block; }
            .error-article p { line-height: 1.7; margin: 0 0 1rem; }
            .error-article .error-back { text-align: center; }
        </style>
    </head>
    <body>
        @yield('content')
    </body>
</html>

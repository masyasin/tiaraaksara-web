<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        {{-- Pemasangan sebagai aplikasi (ADR-008); nilai dari WebAppIdentity. --}}
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/images/pwa/apple-touch-180.png">
        <meta name="theme-color" content="{{ $webApp['color'] }}">
        <meta name="apple-mobile-web-app-title" content="{{ $webApp['shortName'] }}">
        @isset($meta)
            {{-- Meta SEO dirender server (FR-005, T-026) — lihat MetaBuilder. --}}
            <title>{{ $meta['title'] }}</title>
            <meta name="description" content="{{ $meta['description'] }}">
            <link rel="canonical" href="{{ $meta['canonical'] }}">
            <meta property="og:title" content="{{ $meta['og']['title'] }}">
            <meta property="og:description" content="{{ $meta['og']['description'] }}">
            <meta property="og:type" content="{{ $meta['og']['type'] }}">
            <meta property="og:url" content="{{ $meta['og']['url'] }}">
            <meta property="og:site_name" content="{{ $meta['og']['site_name'] }}">
            <meta property="og:locale" content="{{ $meta['og']['locale'] }}">
            <meta property="og:image" content="{{ $meta['og']['image'] }}">
            <meta name="twitter:card" content="{{ $meta['twitter']['card'] }}">
            <meta name="twitter:title" content="{{ $meta['twitter']['title'] }}">
            <meta name="twitter:description" content="{{ $meta['twitter']['description'] }}">
            <meta name="twitter:image" content="{{ $meta['twitter']['image'] }}">
            @foreach ($meta['jsonLd'] as $schema)
                <script type="application/ld+json" nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
            @endforeach
        @else
            <title>@yield('title', 'Yayasan Sekolah Islam Tiara Aksara')</title>
        @endisset
        @include('partials.theme-anti-flash')
        @isset($pageData)
            {{--
                Data halaman (ADR-002, 05 §2.1, T-025): React membacanya
                lewat `window.__PAGE_DATA__` (resources/js/site/types/
                page-data.ts). JSON mentah (bukan `Js::from`, yang
                menghasilkan pernyataan `JSON.parse('...')`, bukan dokumen
                JSON murni) dengan flag HEX agar aman di dalam <script>.
            --}}
            <script type="application/json" id="page-data" nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}">{!! json_encode($pageData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
            <script nonce="{{ Illuminate\Support\Facades\Vite::cspNonce() }}">
                window.__PAGE_DATA__ = JSON.parse(document.getElementById('page-data').textContent);
            </script>
        @endisset
        @vite('resources/js/site/main.tsx')
    </head>
    <body>
        @isset($meta)
            {{-- Ringkasan untuk pengunjung tanpa JS (FR-005 "<noscript> ringkasan"). --}}
            <noscript>
                <h1>{{ $meta['title'] }}</h1>
                <p>{{ $meta['description'] }}</p>
            </noscript>
        @endisset
        <div id="site-root"></div>
    </body>
</html>

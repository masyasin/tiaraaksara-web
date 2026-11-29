<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'Yayasan Sekolah Islam Tiara Aksara')</title>
        @vite('resources/js/site/main.tsx')
    </head>
    <body>
        <div id="site-root"></div>
    </body>
</html>

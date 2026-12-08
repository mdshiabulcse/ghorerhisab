<!DOCTYPE html>
<html lang="bn">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0B6E4F">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="ঘরের হিসাব">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="application-name" content="ঘরের হিসাব">

        <title inertia>{{ config('app.name', 'ঘরের হিসাব') }}</title>

        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/icons/icon-32.png" sizes="32x32" type="image/png">
        <link rel="apple-touch-icon" href="/icons/icon-180.png" sizes="180x180">

        <link rel="preload" href="/fonts/hind-siliguri-bengali-400-normal.woff2" as="font" type="font/woff2" crossorigin>

        <!-- Scripts -->
        @routes
        {{-- Pages load via import.meta.glob in app.js — do not list each page here (breaks when a chunk is renamed). --}}
        @vite(['resources/js/app.js'])

        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-surface-bg text-ink">
        @inertia
    </body>
</html>

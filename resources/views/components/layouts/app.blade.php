@php
    $pageTitle = $title ?? 'BASOKU — Asisten Racikan & Belanja Bakso Pasar';
    $pageDescription = $description ?? 'Platform pintar kalkulator racikan bakso pasar dan pemesanan instan via WhatsApp. Hitung komposisi daging, tepung, dan bumbu secara presisi.';
    $canonicalUrl = url()->current();
    $ogImageUrl = asset('images/og-basoku.jpg');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ $pageDescription }}">
        <meta name="theme-color" content="#2D4235">
        <link rel="canonical" href="{{ $canonicalUrl }}">

        <!-- Open Graph & Twitter Card (Preview WhatsApp & Media Sosial) -->
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="BASOKU">
        <meta property="og:locale" content="id_ID">
        <meta property="og:title" content="{{ $pageTitle }}">
        <meta property="og:description" content="{{ $pageDescription }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:image" content="{{ $ogImageUrl }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $pageTitle }}">
        <meta name="twitter:description" content="{{ $pageDescription }}">
        <meta name="twitter:image" content="{{ $ogImageUrl }}">

        <title>{{ $pageTitle }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/icon-192.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon.png') }}">
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        @if (!empty($preloadHeroPoster))
            <link rel="preload" as="image" href="{{ asset('videos/basoku-hero-poster.webp') }}" fetchpriority="high">
        @endif

        <!-- Fonts (100% Self-Hosted via Vite @fonts: Instrument Sans + Playfair Display) -->
        @fonts

        <!-- Styles / Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-motif-kawung text-[#26221E] font-sans antialiased selection:bg-[#D96B43] selection:text-white overflow-x-clip">
        <div
            x-data="{ offline: typeof navigator !== 'undefined' && !navigator.onLine }"
            x-on:offline.window="offline = true"
            x-on:online.window="offline = false"
            x-show="offline"
            x-cloak
            role="status"
            aria-live="polite"
            class="fixed top-0 inset-x-0 z-50 bg-[#8B231A] text-white text-center text-xs font-semibold py-2 px-4 shadow-md"
        >
            Koneksi internet terputus. Periksa sinyal HP Anda sebelum menyimpan atau mengirim pesanan.
        </div>
        
        {{ $slot }}

        @livewire('ai-consultant')

        @livewireScripts
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js').catch(() => {});
                });
            }
        </script>
    </body>
</html>

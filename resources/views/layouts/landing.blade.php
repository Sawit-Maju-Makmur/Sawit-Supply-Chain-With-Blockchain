<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="/images/brand/favicon-32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    <title>@yield('title', 'SIPS Sawit - Sistem Evaluasi Pemasok Kelapa Sawit Berkelanjutan')</title>
    <meta name="description" content="Platform evaluasi kepatuhan pemasok kelapa sawit, ketertelusuran TBS terpadu, dan verifikasi NDPE selaras standar ISPO, RSPO, dan EUDR.">

    <!-- Open Graph Basic -->
    <meta property="og:title" content="SIPS Sawit - Sistem Evaluasi Pemasok Kelapa Sawit Berkelanjutan">
    <meta property="og:description" content="Evaluasi kepatuhan pemasok, telusuri rantai pasok TBS, dan verifikasi keberlanjutan sawit Indonesia.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('images/landing/hero-sawit.jpg') }}">

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    <!-- Vite Styles & Scripts -->
    <x-app-loader part="head" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>
<body class="bg-surface font-sans text-on-surface antialiased selection:bg-primary-container selection:text-white"
      x-data="{ mobileMenuOpen: false, scrolled: false }"
      @scroll.window="scrolled = (window.pageYOffset > 20)">
    <x-app-loader />

    <!-- Navbar Publik -->
    @include('components.landing.navbar')

    <!-- Main Content Sections -->
    <main class="w-full pt-20 bg-surface min-h-[calc(100vh-20rem)] overflow-x-hidden">
        {{ $slot }}
    </main>

    <!-- Footer Publik -->
    @include('components.landing.footer')

    <!-- Mobile Sticky Action Bar -->
    <div class="fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#DFE7E2] p-3 flex items-center justify-between gap-3 sm:hidden shadow-lg">
        <a href="{{ route('login') }}"
           dusk="mobile-bottom-login"
           class="flex-1 text-center py-2.5 px-4 text-xs font-bold text-on-surface bg-surface-container rounded-xl hover:bg-surface-container-high transition-colors">
            Masuk
        </a>
        <a href="{{ route('register') }}"
           dusk="mobile-bottom-register"
           class="flex-1 text-center py-2.5 px-4 text-xs font-bold text-white bg-primary-container rounded-xl shadow-sm hover:bg-primary transition-colors">
            Daftar Pemasok
        </a>
    </div>

</body>
</html>

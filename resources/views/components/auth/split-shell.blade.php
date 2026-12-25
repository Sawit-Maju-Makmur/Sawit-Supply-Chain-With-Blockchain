@props([
    'pageTitle' => 'SIPS Sawit',
    'heroTitle' => 'Bergabung sebagai pemasok sawit berkelanjutan',
    'heroSubtitle' => 'Kelola profil usaha, pemetaan kebun, dokumen legalitas, dan pencatatan panen TBS secara terintegrasi.',
    'topLinkHref' => null,
    'topLinkText' => 'Masuk',
    'topLinkIcon' => 'login',
    'topLinkDusk' => 'auth-top-link',
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="/images/brand/favicon-32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>{{ $pageTitle }}</title>

    <!-- Google Fonts dengan fallback system-ui di konfigurasi Tailwind -->
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>

    <!-- Build Tailwind & JS melalui Vite (tanpa CDN) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            display: inline-block;
            vertical-align: middle;
            line-height: 1;
        }
    </style>
</head>
<body class="bg-surface-container-low text-on-surface antialiased min-h-screen flex flex-col justify-between selection:bg-primary-fixed selection:text-on-primary-fixed font-sans overflow-x-hidden">

<main class="w-full flex-grow flex items-center justify-center p-3 sm:p-6 md:p-8 lg:p-10">
    <div class="w-full max-w-[1400px] min-h-[750px] bg-surface-container-lowest rounded-2xl shadow-lg border border-outline-variant overflow-hidden flex flex-col lg:flex-row">

        <!-- PANEL KIRI: Latar Hijau Hutan & Manfaat Jujur Sesuai Fitur Sistem -->
        <section class="lg:w-1/2 relative bg-inverse-surface text-on-primary p-8 md:p-12 lg:p-16 flex flex-col justify-between overflow-hidden" dusk="auth-left-panel">
            <!-- Pola Geometris Daun Sawit -->
            <div class="absolute inset-0 opacity-10 pointer-events-none" aria-hidden="true">
                <svg class="w-full h-full object-cover" height="100%" width="100%" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <pattern height="64" id="palm-pattern-auth" patternUnits="userSpaceOnUse" width="64">
                            <path d="M32 0 C20 18 20 46 32 64 C44 46 44 18 32 0 Z" fill="none" stroke="#FFFFFF" stroke-width="1.2"></path>
                            <path d="M0 32 C18 20 46 20 64 32 C46 44 18 44 0 32 Z" fill="none" stroke="#FFFFFF" stroke-width="1.2"></path>
                            <circle cx="32" cy="32" fill="#FFFFFF" r="3"></circle>
                        </pattern>
                    </defs>
                    <rect fill="url(#palm-pattern-auth)" height="100%" width="100%"></rect>
                </svg>
            </div>

            <!-- Lapisan Gradien Hijau Tua -->
            <div class="absolute inset-0 bg-gradient-to-br from-inverse-surface via-[#12382A] to-[#0A241A] opacity-95 pointer-events-none" aria-hidden="true"></div>

            <!-- Konten Atas Panel Kiri -->
            <div class="relative z-10 space-y-8">
                <!-- Identitas Merek -->
                <div class="space-y-2">
                    <a href="{{ url('/') }}" class="inline-flex items-center">
                        <x-brand.logo variant="white" class="h-12" />
                    </a>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold text-outline-variant">SIPS Sawit — Sistem Evaluasi Pemasok Kelapa Sawit</span>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-fixed font-semibold">NDPE v2.4</span>
                    </div>
                </div>

                <!-- Judul Utama & Subjudul -->
                <div class="space-y-3 pt-2">
                    <h1 class="text-3xl lg:text-4xl text-white font-bold leading-tight tracking-tight">
                        {{ $heroTitle }}
                    </h1>
                    <p class="text-base text-surface-variant font-normal leading-relaxed max-w-xl">
                        {{ $heroSubtitle }}
                    </p>
                </div>

                <!-- 3 Kartu Manfaat Jujur Sesuai Fitur Sistem -->
                <div class="space-y-4 pt-2">
                    <div class="flex items-start gap-4 p-4 rounded-xl bg-white/5 border border-white/10 backdrop-blur-sm transition-all duration-200 hover:bg-white/10">
                        <div class="w-10 h-10 rounded-lg bg-primary-container/30 border border-primary-fixed-dim/40 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-primary-fixed" aria-hidden="true">location_on</span>
                        </div>
                        <div class="space-y-0.5">
                            <h2 class="text-sm font-semibold text-white">Kelola data lahan dan batas kebun</h2>
                            <p class="text-xs text-outline-variant leading-relaxed">
                                Catat identitas kebun, luas hektare, dan peta poligon koordinat lahan pemasok secara terstruktur.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 p-4 rounded-xl bg-white/5 border border-white/10 backdrop-blur-sm transition-all duration-200 hover:bg-white/10">
                        <div class="w-10 h-10 rounded-lg bg-primary-container/30 border border-primary-fixed-dim/40 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-primary-fixed" aria-hidden="true">fact_check</span>
                        </div>
                        <div class="space-y-0.5">
                            <h2 class="text-sm font-semibold text-white">Unggah dan pantau dokumen legalitas</h2>
                            <p class="text-xs text-outline-variant leading-relaxed">
                                Unggah dokumen legalitas kebun serta pantau status verifikasi dan masa berlakunya dari tim penilai.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 p-4 rounded-xl bg-white/5 border border-white/10 backdrop-blur-sm transition-all duration-200 hover:bg-white/10">
                        <div class="w-10 h-10 rounded-lg bg-primary-container/30 border border-primary-fixed-dim/40 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-primary-fixed" aria-hidden="true">qr_code_2</span>
                        </div>
                        <div class="space-y-0.5">
                            <h2 class="text-sm font-semibold text-white">Terbitkan QR Code ketertelusuran TBS</h2>
                            <p class="text-xs text-outline-variant leading-relaxed">
                                Rekam data hasil panen TBS dan terbitkan QR Code muatan untuk pelacakan pengiriman hingga mill.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Baris Bawah Panel Kiri -->
            <div class="relative z-10 pt-8 border-t border-white/10 mt-8 flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-secondary-container/20 flex items-center justify-center shrink-0 text-primary-fixed">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">verified</span>
                </div>
                <p class="text-xs text-surface-variant font-medium">
                    Platform evaluasi pemasok dan ketertelusuran rantai pasok kelapa sawit berkelanjutan.
                </p>
            </div>
        </section>

        <!-- PANEL KANAN: Formulir Utama -->
        <section class="lg:w-1/2 bg-surface-container-lowest p-6 sm:p-10 md:p-12 lg:p-16 flex flex-col justify-between">
            <!-- Header Utilitas Atas -->
            <div class="w-full flex justify-between items-center pb-4 gap-3">
                <span class="text-xs uppercase tracking-wider text-tertiary font-semibold">Portal Sistem SIPS Sawit</span>
                @if ($topLinkHref)
                    <a class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary-container hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary-container/40 rounded-md px-1.5 py-1"
                       href="{{ $topLinkHref }}"
                       dusk="{{ $topLinkDusk }}">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">{{ $topLinkIcon }}</span>
                        <span>{{ $topLinkText }}</span>
                    </a>
                @endif
            </div>

            <!-- Konten Utama -->
            <div class="max-w-md w-full mx-auto my-auto py-6 space-y-6">
                {{ $slot }}
            </div>

            <!-- Footer Panel Kanan (tanpa tautan mati) -->
            <div class="w-full text-center lg:text-left pt-6 border-t border-outline-variant/40 flex flex-col sm:flex-row justify-between items-center text-xs text-tertiary gap-2">
                <span>&copy; {{ date('Y') }} SIPS Sawit. Hak Cipta Dilindungi.</span>
                <div class="flex items-center gap-3 text-tertiary/80">
                    <span>Kebijakan Privasi</span>
                    <span aria-hidden="true">&bull;</span>
                    <span>Syarat &amp; Ketentuan</span>
                </div>
            </div>
        </section>
    </div>
</main>

@stack('scripts')
</body>
</html>

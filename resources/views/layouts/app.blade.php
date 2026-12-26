<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="/images/brand/favicon-32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>@yield('title', 'SIPS Sawit') - SIPS Sawit</title>
    <x-app-loader part="head" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-canvas text-ink font-sans antialiased">
<x-app-loader />
@auth
    @php
        $authUser = auth()->user();
        $resolvedRole = \App\Http\Middleware\EnsureUserHasRole::roleOf($authUser) ?? ($authUser->role ?? 'user');
        $role = $resolvedRole instanceof \BackedEnum ? $resolvedRole->value : (string) $resolvedRole;
        $unreadCount = method_exists($authUser, 'unreadNotifications') ? $authUser->unreadNotifications()->count() : 0;

        $roleLabel = match ($role) {
            'management' => 'Management',
            'sustainability_officer' => 'Sustainability Officer',
            'pemasok' => 'Pemasok',
            'eksportir_importir' => 'Eksportir / Importir',
            default => ucfirst(str_replace('_', ' ', $role)),
        };

        $nameParts = preg_split('/\s+/', trim((string) $authUser->name));
        $initials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1) . substr($nameParts[1] ?? ($nameParts[0] ?? 'S'), isset($nameParts[1]) ? 0 : 1, 1));

        $navItems = [
            [
                'label' => 'Dashboard',
                'href' => route('dashboard'),
                'icon' => 'dashboard',
                'active' => request()->routeIs('dashboard', 'management.dashboard', 'pemasok.dashboard', 'officer.dashboard', 'sustainability.dashboard', 'eksportir.dashboard'),
                'dusk' => 'nav-dashboard',
            ],
        ];

        if ($role === 'pemasok') {
            $navItems[] = ['label' => 'Profil usaha', 'href' => route('pemasok.profile.edit'), 'icon' => 'storefront', 'active' => request()->routeIs('pemasok.profile.*')];
            $navItems[] = ['label' => 'Data lahan', 'href' => route('lahan.index'), 'icon' => 'landscape', 'active' => request()->routeIs('lahan.*')];
            $navItems[] = ['label' => 'Dokumen legalitas', 'href' => route('pemasok.documents.index'), 'icon' => 'description', 'active' => request()->routeIs('pemasok.documents.*')];
            $navItems[] = ['label' => 'Self-assessment', 'href' => route('assessments.index'), 'icon' => 'checklist', 'active' => request()->routeIs('assessments.*')];
            $navItems[] = ['label' => 'Hasil panen & QR', 'href' => route('pemasok.harvests.index'), 'icon' => 'agriculture', 'active' => request()->routeIs('pemasok.harvests.*')];
        } elseif ($role === 'management') {
            $navItems[] = ['label' => 'Data pemasok', 'href' => route('management.suppliers.index'), 'icon' => 'inventory_2', 'active' => request()->routeIs('management.suppliers.*'), 'dusk' => 'nav-data-pemasok'];
            $navItems[] = [
                'label' => 'Laporan audit',
                'href' => Route::has('management.reports.selector') ? route('management.reports.selector') : route('management.reports.index'),
                'icon' => 'assignment',
                'active' => request()->routeIs('management.reports.*', 'management.reports-mine.*'),
                'dusk' => 'nav-laporan-audit',
            ];
        } elseif ($role === 'sustainability_officer') {
            $navItems[] = ['label' => 'Data pemasok', 'href' => route('management.suppliers.index'), 'icon' => 'inventory_2', 'active' => request()->routeIs('management.suppliers.*')];
            $navItems[] = ['label' => 'Review dokumen', 'href' => route('officer.documents.index'), 'icon' => 'fact_check', 'active' => request()->routeIs('officer.documents.*')];
            $navItems[] = ['label' => 'Self-assessment', 'href' => route('officer.self-assessments.index'), 'icon' => 'grading', 'active' => request()->routeIs('officer.self-assessments.*')];
            $navItems[] = ['label' => 'Kriteria asesmen', 'href' => route('officer.criteria.index'), 'icon' => 'tune', 'active' => request()->routeIs('officer.criteria.*')];
            $navItems[] = ['label' => 'Traceability TBS', 'href' => route('officer.traceability.index'), 'icon' => 'qr_code_scanner', 'active' => request()->routeIs('officer.traceability.*')];
            $navItems[] = ['label' => 'Laporan audit', 'href' => route('management.reports.index'), 'icon' => 'assignment', 'active' => request()->routeIs('management.reports.*')];
        } elseif ($role === 'eksportir_importir') {
            $navItems[] = ['label' => 'Traceability TBS', 'href' => route('eksportir.traceability.index'), 'icon' => 'local_shipping', 'active' => request()->routeIs('eksportir.traceability.*')];
            $navItems[] = ['label' => 'Pindai QR', 'href' => route('eksportir.scan.form'), 'icon' => 'qr_code_scanner', 'active' => request()->routeIs('eksportir.scan.*')];
        }

        $navItems[] = ['label' => 'Notifikasi', 'href' => route('notifications.index'), 'icon' => 'notifications', 'active' => request()->routeIs('notifications.*'), 'badge' => $unreadCount];
        $navItems[] = ['label' => 'Profil akun', 'href' => route('profile.edit'), 'icon' => 'person', 'active' => request()->routeIs('profile.*')];
    @endphp

    <div x-data="{ sidebarOpen: false }" x-on:keydown.escape.window="sidebarOpen = false" class="min-h-screen flex bg-canvas">
        {{-- Mobile / Tablet Backdrop --}}
        <div
            x-show="sidebarOpen"
            x-transition.opacity
            x-cloak
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 lg:hidden"
            style="background-color: rgba(18, 38, 28, 0.45);"
            aria-hidden="true"
        ></div>

        {{-- Persistent Sidebar (260px Desktop, Drawer Tablet/Mobile) --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 w-[260px] bg-deep text-white flex flex-col justify-between transition-transform duration-200 ease-out"
            aria-label="Navigasi utama"
        >
            <div class="flex flex-col min-h-0 flex-1">
                {{-- Brand --}}
                <div class="px-5 pt-6 pb-5 flex items-start justify-between gap-2">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 text-white hover:opacity-95 transition-opacity min-w-0">
                        <x-brand.logo variant="mark" class="h-9" />
                        <div class="min-w-0">
                            <span class="block text-headline-sm text-white leading-tight">SIPS Sawit</span>
                            <span class="block text-label-md text-white/65 font-normal truncate">oleh Sawit Maju Makmur</span>
                        </div>
                    </a>
                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        class="lg:hidden p-1.5 rounded-control text-white/75 hover:bg-white/10 hover:text-white"
                        aria-label="Tutup menu"
                    >
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                {{-- Navigation Links --}}
                <nav class="flex-1 overflow-y-auto px-3 pb-4 space-y-1">
                    @foreach ($navItems as $item)
                        <a
                            href="{{ $item['href'] }}"
                            @if (! empty($item['dusk'])) dusk="{{ $item['dusk'] }}" @endif
                            @if ($item['active']) aria-current="page" @endif
                            class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-control text-label-lg transition-colors {{ $item['active'] ? 'bg-primary text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">{{ $item['icon'] }}</span>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </span>
                            @if (! empty($item['badge']) && $item['badge'] > 0)
                                <span class="px-2 py-0.5 rounded-full bg-status-danger text-white text-label-sm tabular-nums">
                                    {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            </div>

            {{-- User Footer & Logout --}}
            <div class="p-4 border-t border-white/10 space-y-2.5">
                <div class="flex items-center gap-3 p-2.5 rounded-control bg-white/10">
                    <div class="w-9 h-9 rounded-full bg-primary flex items-center justify-center text-label-md text-white shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-label-lg text-white truncate m-0">{{ $authUser->name }}</p>
                        <p class="text-label-md text-white/70 font-normal truncate m-0">{{ $roleLabel }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button
                        type="submit"
                        dusk="sidebar-logout"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-control text-label-md text-white/85 hover:bg-white/10 hover:text-white transition-colors"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Right Shell (Header + Main + Footer) --}}
        <div class="flex-1 flex flex-col min-w-0 lg:pl-[260px]">
            <header class="sticky top-0 z-30 h-16 bg-surface/95 backdrop-blur border-b border-border">
                <div class="h-full max-w-content mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-control border border-border bg-surface text-deep hover:bg-canvas shrink-0"
                            aria-label="Buka menu navigasi"
                        >
                            <span class="material-symbols-outlined text-[20px]">menu</span>
                        </button>
                        <a href="{{ route('dashboard') }}" class="lg:hidden inline-flex items-center shrink-0" aria-label="SIPS Sawit">
                            <x-brand.logo variant="mark" class="h-8" alt="SIPS Sawit" />
                        </a>
                        <p class="text-body-sm text-ink-muted truncate m-0">
                            @yield('topbar_subtitle', 'Portal Sistem Evaluasi Pemasok Kelapa Sawit Berkelanjutan')
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a
                            href="{{ route('notifications.index') }}"
                            title="Notifikasi"
                            aria-label="Notifikasi"
                            class="relative inline-flex items-center justify-center w-9 h-9 rounded-control text-ink-muted hover:bg-canvas hover:text-deep transition-colors"
                        >
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">notifications</span>
                            @if ($unreadCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-status-danger text-white text-label-sm tabular-nums flex items-center justify-center">
                                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                </span>
                            @endif
                        </a>
                        <a
                            href="{{ route('profile.edit') }}"
                            title="Profil akun"
                            aria-label="Profil akun"
                            class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-primary text-white text-label-md hover:bg-primary-hover transition-colors"
                        >
                            {{ $initials }}
                        </a>
                    </div>
                </div>
            </header>

            <main class="flex-1 w-full max-w-content mx-auto px-4 sm:px-6 lg:px-8 py-6">
                @if (session('success'))
                    <x-ui.alert tone="success" class="mb-5" dusk="flash-success">
                        {{ session('success') }}
                    </x-ui.alert>
                @endif

                @if (session('error'))
                    <x-ui.alert tone="danger" class="mb-5" dusk="flash-error">
                        {{ session('error') }}
                    </x-ui.alert>
                @endif

                @if (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated', 'verification-link-sent'], true))
                    <x-ui.alert tone="neutral" class="mb-5">
                        {{ session('status') }}
                    </x-ui.alert>
                @endif

                @yield('content')
                {{ $slot ?? '' }}
            </main>

            <footer class="border-t border-border bg-surface/60">
                <div class="max-w-content mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-2 text-body-sm text-ink-muted">
                    <span>&copy; {{ date('Y') }} SIPS Sawit</span>
                    <span>Sistem Evaluasi Pemasok Kelapa Sawit Berkelanjutan</span>
                </div>
            </footer>
        </div>
    </div>
@else
    {{-- Public Shell (e.g. /verifikasi-panen/{token} accessed without login) --}}
    <div class="min-h-screen flex flex-col bg-canvas">
        <header class="sticky top-0 z-30 h-16 bg-surface border-b border-border">
            <div class="h-full max-w-content mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="inline-flex items-center shrink-0">
                    <x-brand.logo variant="full" class="h-12" />
                </a>
                <div class="flex items-center gap-2">
                    <x-ui.button variant="secondary" size="sm" :href="route('login')">Masuk</x-ui.button>
                </div>
            </div>
        </header>

        <main class="flex-1 w-full max-w-content mx-auto px-4 sm:px-6 lg:px-8 py-6">
            @if (session('success'))
                <x-ui.alert tone="success" class="mb-5">{{ session('success') }}</x-ui.alert>
            @endif
            @if (session('error'))
                <x-ui.alert tone="danger" class="mb-5">{{ session('error') }}</x-ui.alert>
            @endif

            @yield('content')
            {{ $slot ?? '' }}
        </main>

        <footer class="border-t border-border bg-surface/60">
            <div class="max-w-content mx-auto px-4 sm:px-6 lg:px-8 py-4 text-body-sm text-ink-muted">
                &copy; {{ date('Y') }} SIPS Sawit · Sistem Evaluasi Pemasok Kelapa Sawit Berkelanjutan
            </div>
        </footer>
    </div>
@endauth

@stack('scripts')
</body>
</html>

<header class="fixed top-0 left-0 w-full z-50 transition-all duration-200"
        :class="scrolled ? 'bg-white/95 backdrop-blur-md shadow-sm border-b border-[#DFE7E2]' : 'bg-surface-container-lowest/90 backdrop-blur-md shadow-[0_1px_8px_rgba(0,0,0,0.04)]'">
    <div class="h-20 w-full max-w-[1600px] mx-auto px-4 sm:px-8 flex items-center justify-between gap-6">
        <!-- Logo -->
        <a class="flex items-center gap-2.5 flex-shrink-0" href="{{ url('/') }}" dusk="brand-logo">
            <div class="w-10 h-10 rounded-xl bg-primary flex items-center justify-center text-on-primary shadow-sm">
                <span class="material-symbols-outlined text-[24px]">eco</span>
            </div>
            <div class="flex flex-col">
                <span class="text-lg text-primary leading-tight font-bold tracking-tight">SIPS Sawit</span>
                <span class="text-[11px] text-on-surface-variant font-semibold tracking-wider uppercase">Evaluasi Pemasok</span>
            </div>
        </a>

        <!-- Desktop Navigation -->
        <nav class="hidden xl:flex items-center gap-6 text-sm font-semibold">
            <a class="text-on-surface-variant hover:text-primary transition-colors py-1" href="#tentang-kami">Tentang Kami</a>
            <a class="text-on-surface-variant hover:text-primary transition-colors py-1" href="#fitur">Fitur</a>
            <a class="text-on-surface-variant hover:text-primary transition-colors py-1" href="#cara-kerja">Cara Kerja</a>
            <a class="text-on-surface-variant hover:text-primary transition-colors py-1" href="#keberlanjutan">Keberlanjutan</a>
            <a class="text-on-surface-variant hover:text-primary transition-colors py-1" href="#target-pengguna">Pengguna</a>
            <a class="text-on-surface-variant hover:text-primary transition-colors py-1" href="#faq">FAQ</a>
            <a class="text-on-surface-variant hover:text-primary transition-colors py-1" href="#kontak">Kontak</a>
        </nav>

        <!-- Action Buttons (Masuk & Daftar) -->
        <div class="flex items-center gap-3 flex-shrink-0">
            @auth
                <a href="{{ route('dashboard') }}"
                   dusk="nav-dashboard-btn"
                   class="inline-flex items-center gap-2 bg-primary text-on-primary px-5 py-2.5 rounded-xl font-semibold text-xs sm:text-sm hover:bg-primary-container transition-all shadow-sm">
                    <span class="material-symbols-outlined text-lg">dashboard</span>
                    <span>Dashboard Saya</span>
                </a>
            @else
                <a class="text-xs sm:text-sm font-semibold text-on-surface px-3.5 py-2 rounded-xl hover:bg-surface-container transition-all"
                   dusk="nav-login-btn"
                   href="{{ route('login') }}">
                    Masuk
                </a>
                <a class="text-xs sm:text-sm font-semibold bg-primary text-on-primary px-4 sm:px-5 py-2.5 rounded-xl hover:bg-primary-container transition-all flex items-center justify-center shadow-[0_2px_8px_rgba(0,96,58,0.2)]"
                   dusk="nav-register-btn"
                   href="{{ route('register') }}">
                    Daftar
                </a>
            @endauth

            <!-- Mobile Hamburger Toggle -->
            <button type="button"
                    class="xl:hidden p-2 rounded-lg text-on-surface hover:bg-surface-container focus:outline-none focus:ring-2 focus:ring-primary"
                    dusk="nav-mobile-toggle"
                    aria-label="Buka menu navigasi"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-controls="mobile-nav"
                    @click="mobileMenuOpen = !mobileMenuOpen">
                <span class="material-symbols-outlined text-2xl" x-text="mobileMenuOpen ? 'close' : 'menu'">menu</span>
            </button>
        </div>
    </div>

    <!-- Mobile Drawer Menu -->
    <div id="mobile-nav"
         x-cloak
         x-show="mobileMenuOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         @click.away="mobileMenuOpen = false"
         class="xl:hidden bg-white border-b border-[#DFE7E2] px-6 py-5 shadow-lg">
        <div class="flex flex-col gap-3 font-semibold text-sm text-on-surface">
            <a @click="mobileMenuOpen = false" class="py-2 hover:text-primary transition-colors" href="#tentang-kami">Tentang Kami</a>
            <a @click="mobileMenuOpen = false" class="py-2 hover:text-primary transition-colors" href="#fitur">Fitur</a>
            <a @click="mobileMenuOpen = false" class="py-2 hover:text-primary transition-colors" href="#cara-kerja">Cara Kerja</a>
            <a @click="mobileMenuOpen = false" class="py-2 hover:text-primary transition-colors" href="#keberlanjutan">Keberlanjutan</a>
            <a @click="mobileMenuOpen = false" class="py-2 hover:text-primary transition-colors" href="#target-pengguna">Pengguna</a>
            <a @click="mobileMenuOpen = false" class="py-2 hover:text-primary transition-colors" href="#faq">FAQ</a>
            <a @click="mobileMenuOpen = false" class="py-2 hover:text-primary transition-colors" href="#kontak">Kontak</a>
            <div class="pt-4 border-t border-gray-100 flex flex-col gap-2 sm:hidden">
                @guest
                    <a href="{{ route('login') }}" class="w-full text-center py-2.5 rounded-xl border border-gray-200 font-semibold text-xs text-on-surface">Masuk</a>
                    <a href="{{ route('register') }}" class="w-full text-center py-2.5 rounded-xl bg-primary text-white font-semibold text-xs">Daftar Pemasok</a>
                @endguest
            </div>
        </div>
    </div>
</header>

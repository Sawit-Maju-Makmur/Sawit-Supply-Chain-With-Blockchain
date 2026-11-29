<!-- HERO SECTION DENGAN AERIAL SAWIT BG -->
<section class="relative w-full overflow-hidden min-h-[640px] lg:min-h-[720px] flex items-center py-16 lg:py-24">
    <!-- Background Image Layer -->
    <div class="absolute inset-0 z-0">
        <img alt="Pemandangan Udara Perkebunan Kelapa Sawit Berkelanjutan Indonesia"
             class="w-full h-full object-cover object-center scale-105 transform motion-safe:transition-transform duration-1000"
             src="{{ asset('images/landing/hero-sawit.jpg') }}"
             width="1920"
             height="1080" />
        <div class="absolute inset-0 bg-gradient-to-r from-surface/95 via-surface/85 to-surface/40 backdrop-blur-[2px]"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-surface via-transparent to-transparent"></div>
    </div>

    <div class="relative z-10 w-full max-w-[1440px] mx-auto px-4 sm:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <!-- Left Hero Content -->
            <div class="lg:col-span-7 flex flex-col gap-6 max-w-2xl">
                <!-- Tagline Badge -->
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-surface-container-highest/80 backdrop-blur-sm border border-outline-variant/60 w-fit">
                    <span class="w-2.5 h-2.5 rounded-full bg-primary animate-pulse"></span>
                    <span class="text-xs font-bold text-on-surface-variant uppercase tracking-widest">
                        Rantai Pasok Sawit Berkelanjutan
                    </span>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-on-surface tracking-tight leading-[1.15]">
                    Evaluasi Kepatuhan &amp; Ketertelusuran Pemasok Kelapa Sawit
                </h1>

                <p class="text-base sm:text-lg text-on-surface-variant leading-relaxed font-medium">
                    Nilai kepatuhan pemasok, telusuri asal TBS dari lahan sampai pabrik, dan amankan catatannya dengan verifikasi kepatuhan NDPE yang transparan serta tepercaya.
                </p>

                <!-- Action Buttons -->
                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <a class="bg-primary text-on-primary px-7 py-3.5 rounded-xl font-bold text-sm hover:bg-primary-container transition-all shadow-[0_4px_16px_rgba(0,96,58,0.25)] flex items-center gap-2 group"
                       dusk="hero-register-btn"
                       href="{{ route('register') }}">
                        <span>Mulai Registrasi Pemasok</span>
                        <span class="material-symbols-outlined text-[20px] group-hover:translate-x-0.5 transition-transform">arrow_forward</span>
                    </a>
                    <a class="bg-surface-container-lowest/90 backdrop-blur-sm text-on-surface border border-outline-variant/80 px-6 py-3.5 rounded-xl font-bold text-sm hover:bg-surface-container transition-all flex items-center gap-2"
                       dusk="hero-login-btn"
                       href="{{ route('login') }}">
                        <span class="material-symbols-outlined text-[20px] text-primary">login</span>
                        <span>Masuk ke Akun</span>
                    </a>
                </div>

                <!-- Trust Points -->
                <div class="pt-6 border-t border-outline-variant/40 flex flex-wrap items-center gap-6 text-xs text-on-surface-variant font-medium">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[18px]">verified</span>
                        <span>Selaras Regulasi ISPO &amp; RSPO</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[18px]">lock</span>
                        <span>Audit Data Kepatuhan NDPE</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[18px]">map</span>
                        <span>Pemetaan Poligon Koordinat Lahan</span>
                    </div>
                </div>
            </div>

            <!-- Right Hero Card / Floating Visual -->
            <div class="lg:col-span-5 flex justify-center">
                <div class="w-full max-w-md bg-white/95 backdrop-blur-md p-6 rounded-3xl border border-[#DFE7E2] shadow-xl">
                    <div class="flex items-center justify-between pb-4 border-b border-[#DFE7E2]">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[#E2F2E9] text-[#1F7A4F] flex items-center justify-center font-bold">
                                <span class="material-symbols-outlined">analytics</span>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-on-surface">Ringkasan Sistem Evaluasi</h2>
                                <p class="text-[11px] text-on-surface-variant">Status Kepatuhan Rantai Pasok</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#E2F2E9] text-[#1F7A4F]">Aktif</span>
                    </div>

                    <div class="space-y-4 pt-4">
                        <div class="p-3.5 rounded-xl bg-surface-container-low/70 flex items-center justify-between">
                            <span class="text-xs font-semibold text-on-surface">Verifikasi Batas Deforestasi</span>
                            <span class="text-xs font-bold text-primary flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">check_circle</span> Sesuai
                            </span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-low/70 flex items-center justify-between">
                            <span class="text-xs font-semibold text-on-surface">Validasi Legalitas STDB/SHM</span>
                            <span class="text-xs font-bold text-primary flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">check_circle</span> Terverifikasi
                            </span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface-container-low/70 flex items-center justify-between">
                            <span class="text-xs font-semibold text-on-surface">Kesiapan Audit EUDR</span>
                            <span class="text-xs font-bold text-primary flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">check_circle</span> Siap Uji
                            </span>
                        </div>
                    </div>

                    <div class="mt-5 p-4 rounded-2xl bg-[#12382A] text-white">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-[#A8CFBB] font-semibold">Self-Assessment Mandiri</span>
                            <a href="{{ route('assessments.create') }}" class="text-xs text-[#9EF5C0] font-bold hover:underline">Isi Form &rarr;</a>
                        </div>
                        <p class="text-xs text-[#E1F9E9] mt-1 leading-relaxed">
                            Pemasok dapat mengevaluasi kepatuhan kebun sawit secara berkala sebelum pengiriman TBS.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

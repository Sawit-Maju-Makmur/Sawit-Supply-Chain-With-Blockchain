<!-- KONTAK & SEKRETARIAT SECTION -->
<section class="w-full bg-[#F6F7F2] pb-24 pt-8" id="kontak">
    <div class="w-full max-w-[1440px] mx-auto px-4 sm:px-8">
        <div class="bg-white rounded-3xl border border-[#DFE7E2] p-8 sm:p-12 shadow-sm">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 flex flex-col gap-4">
                    <span class="text-xs font-bold uppercase tracking-widest text-primary bg-[#E2F2E9] px-3 py-1 rounded-md w-fit">
                        HUBUNGI KAMI
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-bold text-on-surface leading-tight">
                        Pusat Bantuan &amp; Konsultasi Kemitraan
                    </h2>
                    <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                        Ingin mengintegrasikan pabrik sawit Anda atau mendaftarkan kelompok tani ke dalam ekosistem SIPS Sawit? Tim kami siap mendampingi proses implementasi.
                    </p>

                    <!-- Kontak Demo Disclaimers -->
                    {{-- Catatan: Data kontak berikut merupakan data percontohan prototipe demonstrasi. --}}
                    <div class="space-y-3 pt-2 text-xs sm:text-sm text-on-surface">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-primary text-xl">location_on</span>
                            <span>Gedung Karsa Agraria Lt. 8, Jl. H.R. Rasuna Said Kav. 22, Jakarta Selatan 12920 (Contoh Demonstrasi)</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-primary text-xl">mail</span>
                            <span>sekretariat@sipssawit.test (Contoh Demonstrasi)</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-primary text-xl">call</span>
                            <span>+62 21 5289 4400 (Contoh Demonstrasi)</span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 flex flex-col gap-3 justify-center items-center lg:items-end">
                    <a href="{{ route('register') }}"
                       dusk="contact-register-btn"
                       class="w-full sm:w-auto text-center px-8 py-3.5 bg-primary text-white font-bold text-sm rounded-xl hover:bg-primary-container transition-all shadow-md">
                        Daftar Sebagai Pemasok
                    </a>
                    <a href="{{ route('login') }}"
                       dusk="contact-login-btn"
                       class="w-full sm:w-auto text-center px-8 py-3.5 bg-surface-container text-on-surface font-bold text-sm rounded-xl hover:bg-surface-container-high transition-all">
                        Masuk ke Akun
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER PUBLIK -->
<footer class="w-full bg-[#12261C] text-white py-14">
    <div class="w-full max-w-[1440px] mx-auto px-4 sm:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 pb-12 border-b border-white/10">
            <!-- Brand Column -->
            <div class="lg:col-span-2 flex flex-col gap-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-primary-container flex items-center justify-center text-white shadow-xs">
                        <span class="material-symbols-outlined text-[22px]">eco</span>
                    </div>
                    <span class="text-xl font-bold tracking-tight text-white">SIPS Sawit</span>
                </div>
                <p class="text-xs sm:text-sm text-[#A7CFBB] max-w-sm leading-relaxed">
                    Sistem Informasi Evaluasi Pemasok Kelapa Sawit Berkelanjutan. Memperkuat transparansi dan ketertelusuran TBS melalui validasi terintegrasi.
                </p>
            </div>

            <!-- Navigasi -->
            <div class="flex flex-col gap-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#9EF5C0]">Navigasi</h4>
                <div class="flex flex-col gap-2 text-xs text-[#D0E8D8]">
                    <a class="hover:text-white transition-colors" href="{{ url('/') }}">Beranda</a>
                    <a class="hover:text-white transition-colors" href="#tentang-kami">Tentang Kami</a>
                    <a class="hover:text-white transition-colors" href="#fitur">Fitur Utama</a>
                    <a class="hover:text-white transition-colors" href="#cara-kerja">Cara Kerja</a>
                    <a class="hover:text-white transition-colors" href="#keberlanjutan">Keberlanjutan</a>
                </div>
            </div>

            <!-- Akses Akun -->
            <div class="flex flex-col gap-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#9EF5C0]">Portal Pengguna</h4>
                <div class="flex flex-col gap-2 text-xs text-[#D0E8D8]">
                    <a class="hover:text-white transition-colors" href="{{ route('login') }}">Masuk Sistem</a>
                    <a class="hover:text-white transition-colors" href="{{ route('register') }}">Registrasi Pemasok</a>
                    <a class="hover:text-white transition-colors" href="{{ route('assessments.index') }}">Self-Assessment Publik</a>
                    <a class="hover:text-white transition-colors" href="#faq">Pusat Bantuan &amp; FAQ</a>
                </div>
            </div>

            <!-- Kontak Singkat -->
            <div class="flex flex-col gap-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#9EF5C0]">Sekretariat</h4>
                <div class="flex flex-col gap-2 text-xs text-[#A7CFBB]">
                    <span>Jakarta Selatan 12920, Indonesia</span>
                    <span>sekretariat@sipssawit.test</span>
                    <span>+62 21 5289 4400</span>
                </div>
            </div>
        </div>

        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-[#A7CFBB]">
            <p>&copy; {{ date('Y') }} SIPS Sawit. Seluruh hak cipta dilindungi.</p>
            <div class="flex items-center gap-6">
                <a class="hover:text-white transition-colors" href="#tentang-kami">Tentang</a>
                <a class="hover:text-white transition-colors" href="#keberlanjutan">Standar Kepatuhan</a>
                <a class="hover:text-white transition-colors" href="#kontak">Kontak</a>
            </div>
        </div>
    </div>
</footer>

<!-- TARGET PENGGUNA SECTION (AC5) -->
<section class="w-full bg-[#F6F7F2] py-20" id="target-pengguna">
    <div class="w-full max-w-[1440px] mx-auto px-4 sm:px-8">
        <div class="text-center max-w-2xl mx-auto pb-12">
            <span class="text-xs font-bold uppercase tracking-widest text-primary bg-[#E2F2E9] px-3 py-1 rounded-md">
                EKOSISTEM PENGGUNA
            </span>
            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-on-surface mt-2 leading-tight">
                Solusi Terintegrasi untuk Setiap Peran
            </h2>
            <p class="text-sm sm:text-base text-on-surface-variant pt-2">
                Akses sistem yang disesuaikan dengan wewenang masing-masing pemangku kepentingan.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Role 1: Pemasok Sawit (Form Pendaftaran Aktif) -->
            <div class="bg-white p-6 rounded-3xl border border-[#DFE7E2] shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-[#E2F2E9] text-[#1F7A4F] flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-2xl">agriculture</span>
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-primary">Hulu / Kebun</span>
                    <h3 class="text-lg font-bold text-on-surface mt-1 mb-2">Pemasok &amp; Petani Sawit</h3>
                    <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed mb-4">
                        Kelola batas poligon kebun, unggah sertifikat lahan, dan lakukan penilaian mandiri (self-assessment).
                    </p>
                    <ul class="space-y-2 text-xs text-on-surface mb-6">
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-base">check</span>
                            <span>Pendaftaran lahan &amp; unggah dokumen</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-base">check</span>
                            <span>Kuesioner evaluasi kepatuhan mandiri</span>
                        </li>
                    </ul>
                </div>
                <div class="flex flex-col gap-2 pt-4 border-t border-[#DFE7E2]">
                    <a class="text-center bg-[#1F7A4F] text-white py-2.5 rounded-xl hover:bg-primary transition-colors font-semibold text-xs shadow-xs"
                       dusk="card-pemasok-register"
                       href="{{ route('register') }}">
                        Daftar sebagai Pemasok
                    </a>
                    <a class="text-center text-on-surface-variant hover:text-primary py-1.5 transition-colors font-medium text-xs"
                       dusk="card-pemasok-login"
                       href="{{ route('login') }}">
                        Masuk ke Portal Petani &rarr;
                    </a>
                </div>
            </div>

            <!-- Role 2: Sustainability Officer (Hanya Tautan Masuk - Dibuat via Admin/Seeder) -->
            <div class="bg-white p-6 rounded-3xl border border-[#DFE7E2] shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-[#E2F2E9] text-[#1F7A4F] flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-2xl">nature_people</span>
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#416656]">Verifikasi &amp; Audit</span>
                    <h3 class="text-lg font-bold text-on-surface mt-1 mb-2">Sustainability Officer</h3>
                    <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed mb-4">
                        Verifikasi kepatuhan dokumen, validasi batas kawasan konservasi, dan tinjau audit NDPE. Akun disediakan oleh administrator.
                    </p>
                    <ul class="space-y-2 text-xs text-on-surface mb-6">
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[#416656] text-base">check</span>
                            <span>Pemeriksaan berkas kepatuhan lingkungan</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[#416656] text-base">check</span>
                            <span>Audit read-only rantai pasok</span>
                        </li>
                    </ul>
                </div>
                <div class="flex flex-col gap-2 pt-4 border-t border-[#DFE7E2]">
                    <a class="text-center border border-[#1F7A4F] text-[#1F7A4F] bg-white py-2.5 rounded-xl hover:bg-[#E8F5ED] transition-colors font-semibold text-xs"
                       dusk="card-officer-contact"
                       href="#kontak">
                        Hubungi Administrator
                    </a>
                    <a class="text-center text-on-surface-variant hover:text-primary py-1.5 transition-colors font-medium text-xs"
                       dusk="card-officer-login"
                       href="{{ route('login') }}">
                        Masuk ke Ruang Audit &rarr;
                    </a>
                </div>
            </div>

            <!-- Role 3: Mill / Company Management (Form Pendaftaran / Masuk) -->
            <div class="bg-white p-6 rounded-3xl border border-[#DFE7E2] shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-[#E2F2E9] text-[#1F7A4F] flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-2xl">apartment</span>
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#C8531A]">Hilir / Industri</span>
                    <h3 class="text-lg font-bold text-on-surface mt-1 mb-2">Corporate &amp; Mill Management</h3>
                    <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed mb-4">
                        Kelola data seluruh pemasok pabrik (PBI 9), ubah status aktif/nonaktif dengan alasan, dan ekspor data audit.
                    </p>
                    <ul class="space-y-2 text-xs text-on-surface mb-6">
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[#C8531A] text-base">check</span>
                            <span>Manajemen status keaktifan pemasok</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[#C8531A] text-base">check</span>
                            <span>Ekspor laporan kepatuhan ke CSV</span>
                        </li>
                    </ul>
                </div>
                <div class="flex flex-col gap-2 pt-4 border-t border-[#DFE7E2]">
                    <a class="text-center bg-[#1F7A4F] text-white py-2.5 rounded-xl hover:bg-primary transition-colors font-semibold text-xs shadow-xs"
                       dusk="card-management-register"
                       href="{{ route('register') }}">
                        Daftar Akun Management
                    </a>
                    <a class="text-center text-on-surface-variant hover:text-primary py-1.5 transition-colors font-medium text-xs"
                       dusk="card-management-login"
                       href="{{ route('login') }}">
                        Masuk Dashboard Management &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

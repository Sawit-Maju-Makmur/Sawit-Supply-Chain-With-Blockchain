<!-- TENTANG KAMI SECTION -->
<section class="w-full bg-[#F6F7F2] py-20 relative overflow-hidden" id="tentang-kami">
    <div class="w-full max-w-[1440px] mx-auto px-4 sm:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <!-- Left Image & Badge -->
            <div class="lg:col-span-5 relative group">
                <div class="relative w-full h-[380px] sm:h-[460px] rounded-3xl overflow-hidden border border-[#DFE7E2] shadow-md">
                    <img alt="Tandan Buah Segar (TBS) Kelapa Sawit Indonesia Siap Panen Berkelanjutan"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                         src="{{ asset('images/landing/tbs-panen.jpg') }}"
                         loading="lazy"
                         width="800"
                         height="600" />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
                    <div class="absolute bottom-6 left-6 right-6 text-white">
                        <span class="text-xs uppercase tracking-wider font-bold text-[#A8CFBB]">Ketertelusuran Dari Kebun</span>
                        <h4 class="text-lg font-bold">Standardisasi Kualitas &amp; Legalitas Sawit</h4>
                    </div>
                </div>
            </div>

            <!-- Right Content -->
            <div class="lg:col-span-7 flex flex-col gap-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-primary bg-[#E2F2E9] px-3 py-1 rounded-md">
                        Tentang SIPS Sawit
                    </span>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-on-surface mt-2 leading-tight">
                        Transformasi Digital Rantai Pasok Sawit Indonesia Menuju Nol Deforestasi
                    </h2>
                </div>

                <p class="text-sm sm:text-base text-on-surface-variant leading-relaxed">
                    SIPS Sawit hadir sebagai platform evaluasi pemasok terintegrasi untuk mendukung industri kelapa sawit nasional dalam membuktikan kepatuhan terhadap prinsip NDPE (No Deforestation, No Peat, No Exploitation).
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div class="p-4 rounded-2xl bg-white border border-[#DFE7E2]">
                        <div class="w-8 h-8 rounded-lg bg-[#E2F2E9] text-[#1F7A4F] flex items-center justify-center font-bold mb-2">
                            <span class="material-symbols-outlined text-lg">fact_check</span>
                        </div>
                        <h4 class="text-sm font-bold text-on-surface">Validasi Dokumen</h4>
                        <p class="text-xs text-on-surface-variant mt-1 leading-relaxed">
                            Pemeriksaan surat tanda daftar budidaya (STDB), SHM, dan sertifikat legalitas lahan pekebun.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-white border border-[#DFE7E2]">
                        <div class="w-8 h-8 rounded-lg bg-[#E2F2E9] text-[#1F7A4F] flex items-center justify-center font-bold mb-2">
                            <span class="material-symbols-outlined text-lg">public</span>
                        </div>
                        <h4 class="text-sm font-bold text-on-surface">Selaras Standar Global</h4>
                        <p class="text-xs text-on-surface-variant mt-1 leading-relaxed">
                            Membantu memenuhi ketentuan ISPO, RSPO, dan uji tuntas EUDR bagi pabrik maupun eksportir.
                        </p>
                    </div>
                </div>

                <div class="pt-2">
                    <a href="#fitur" class="inline-flex items-center gap-2 text-primary font-bold text-sm hover:underline">
                        <span>Pelajari Fitur Utama Sistem</span>
                        <span class="material-symbols-outlined text-lg">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

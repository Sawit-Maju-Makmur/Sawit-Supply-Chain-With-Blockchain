<!-- FAQ SECTION WITH ACCESSIBLE ALPINE ACCORDION -->
<section class="w-full bg-white py-20" id="faq" x-data="{ activeFaq: null }">
    <div class="w-full max-w-[960px] mx-auto px-4 sm:px-8">
        <div class="text-center pb-12">
            <span class="text-xs font-bold uppercase tracking-widest text-primary bg-[#E2F2E9] px-3 py-1 rounded-md">
                PERTANYAAN UMUM
            </span>
            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-on-surface mt-2 leading-tight">
                Pertanyaan yang Sering Diajukan
            </h2>
            <p class="text-sm sm:text-base text-on-surface-variant pt-2">
                Informasi seputar cara kerja platform evaluasi pemasok SIPS Sawit.
            </p>
        </div>

        <div class="space-y-4">
            <!-- FAQ Item 1 -->
            <div class="rounded-2xl border border-[#DFE7E2] overflow-hidden transition-colors"
                 :class="activeFaq === 1 ? 'bg-surface-container-low/40 border-primary' : 'bg-white'">
                <button type="button"
                        dusk="faq-toggle-1"
                        class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm sm:text-base text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"
                        :aria-expanded="activeFaq === 1 ? 'true' : 'false'"
                        aria-controls="faq-content-1"
                        @click="activeFaq = (activeFaq === 1 ? null : 1)">
                    <span>Apa tujuan utama implementasi SIPS Sawit?</span>
                    <span class="material-symbols-outlined text-primary text-xl transition-transform duration-200"
                          :class="activeFaq === 1 ? 'rotate-180' : ''">expand_more</span>
                </button>
                <div id="faq-content-1"
                     x-cloak
                     x-show="activeFaq === 1"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="px-6 pb-5 pt-1 text-xs sm:text-sm text-on-surface-variant leading-relaxed border-t border-[#DFE7E2]/50">
                    SIPS Sawit mempermudah evaluasi kepatuhan pemasok kelapa sawit terhadap kriteria NDPE (No Deforestation, No Peat, No Exploitation), memvalidasi batas poligon lahan kebun, dan mendukung kesiapan audit sertifikasi ISPO, RSPO, dan EUDR.
                </div>
            </div>

            <!-- FAQ Item 2 -->
            <div class="rounded-2xl border border-[#DFE7E2] overflow-hidden transition-colors"
                 :class="activeFaq === 2 ? 'bg-surface-container-low/40 border-primary' : 'bg-white'">
                <button type="button"
                        dusk="faq-toggle-2"
                        class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm sm:text-base text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"
                        :aria-expanded="activeFaq === 2 ? 'true' : 'false'"
                        aria-controls="faq-content-2"
                        @click="activeFaq = (activeFaq === 2 ? null : 2)">
                    <span>Bagaimana cara petani atau pemasok mandiri mendaftar?</span>
                    <span class="material-symbols-outlined text-primary text-xl transition-transform duration-200"
                          :class="activeFaq === 2 ? 'rotate-180' : ''">expand_more</span>
                </button>
                <div id="faq-content-2"
                     x-cloak
                     x-show="activeFaq === 2"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="px-6 pb-5 pt-1 text-xs sm:text-sm text-on-surface-variant leading-relaxed border-t border-[#DFE7E2]/50">
                    Pemasok dapat menekan tombol "Daftar", melengkapi informasi nama dan email, lalu masuk ke dashboard pemasok untuk mengisi data kebun, menggambar batas poligon lahan, dan mengunggah dokumen legalitas (STDB/SHM).
                </div>
            </div>

            <!-- FAQ Item 3 -->
            <div class="rounded-2xl border border-[#DFE7E2] overflow-hidden transition-colors"
                 :class="activeFaq === 3 ? 'bg-surface-container-low/40 border-primary' : 'bg-white'">
                <button type="button"
                        dusk="faq-toggle-3"
                        class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm sm:text-base text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"
                        :aria-expanded="activeFaq === 3 ? 'true' : 'false'"
                        aria-controls="faq-content-3"
                        @click="activeFaq = (activeFaq === 3 ? null : 3)">
                    <span>Apakah Management dapat langsung menonaktifkan pemasok yang melanggar?</span>
                    <span class="material-symbols-outlined text-primary text-xl transition-transform duration-200"
                          :class="activeFaq === 3 ? 'rotate-180' : ''">expand_more</span>
                </button>
                <div id="faq-content-3"
                     x-cloak
                     x-show="activeFaq === 3"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="px-6 pb-5 pt-1 text-xs sm:text-sm text-on-surface-variant leading-relaxed border-t border-[#DFE7E2]/50">
                    Ya, melalui modul PBI 9 (Kelola Data Pemasok), tim Management dapat mengubah status pemasok menjadi nonaktif dengan mengisi alasan penonaktifan secara wajib. Tindakan tersebut otomatis tercatat ke dalam log audit sistem.
                </div>
            </div>

            <!-- FAQ Item 4 -->
            <div class="rounded-2xl border border-[#DFE7E2] overflow-hidden transition-colors"
                 :class="activeFaq === 4 ? 'bg-surface-container-low/40 border-primary' : 'bg-white'">
                <button type="button"
                        dusk="faq-toggle-4"
                        class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm sm:text-base text-on-surface focus:outline-none focus:ring-2 focus:ring-primary"
                        :aria-expanded="activeFaq === 4 ? 'true' : 'false'"
                        aria-controls="faq-content-4"
                        @click="activeFaq = (activeFaq === 4 ? null : 4)">
                    <span>Apakah data yang ditampilkan di halaman ini nyata?</span>
                    <span class="material-symbols-outlined text-primary text-xl transition-transform duration-200"
                          :class="activeFaq === 4 ? 'rotate-180' : ''">expand_more</span>
                </button>
                <div id="faq-content-4"
                     x-cloak
                     x-show="activeFaq === 4"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="px-6 pb-5 pt-1 text-xs sm:text-sm text-on-surface-variant leading-relaxed border-t border-[#DFE7E2]/50">
                    Angka statistik di halaman landing merupakan data contoh untuk keperluan demonstrasi sistem. Data pemasok dan penilaian asli dapat diakses melalui portal setelah pengguna melakukan proses masuk (login).
                </div>
            </div>
        </div>
    </div>
</section>

<x-app-layout>
    <div class="mb-4">
        <h1 class="text-2xl font-bold text-gray-900 tracking-tight" dusk="reports-title">
            Laporan Audit &amp; Sustainability
        </h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">
            Generate dan unduh dokumen laporan resmi kepatuhan pemasok kelapa sawit siap audit dalam format PDF dan Excel.
        </p>
    </div>

    <div class="py-4 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            <!-- Alert Notifikasi / Validasi Error -->
            @if ($errors->any())
                <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs flex items-start gap-3" dusk="report-errors">
                    <span class="material-symbols-outlined text-red-600 text-lg shrink-0">error</span>
                    <div>
                        <strong class="font-bold">Gagal membuat laporan:</strong>
                        <ul class="list-disc pl-4 mt-1 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <!-- 1. Generator Panel: Pilihan Laporan & Filter -->
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-xs">
                <h2 class="text-base font-bold text-gray-900 mb-2 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary-container text-xl">description</span>
                    Pusat Pembuatan Laporan Audit
                </h2>
                <p class="text-xs text-gray-500 mb-6">
                    Pilih tipe laporan, terapkan parameter filter, lalu pilih format berkas (PDF resmi berstempel digital atau lembar kerja Excel).
                </p>

                <form method="POST" action="{{ route('management.reports.generate') }}" dusk="report-generate-form">
                    @csrf

                    <!-- Kartu Pemilihan Jenis Laporan -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <!-- Tipe 1: Laporan Pemasok -->
                        <label class="cursor-pointer relative p-4 rounded-xl border-2 transition-all hover:border-primary-container flex flex-col justify-between"
                               :class="selectedType === 'supplier_report' ? 'border-primary-container bg-green-50/40' : 'border-gray-200 bg-white'"
                               x-data="{ selectedType: 'supplier_report' }">
                            <div class="flex items-start justify-between">
                                <div class="w-10 h-10 rounded-lg bg-green-100 text-green-800 flex items-center justify-center font-bold mb-3">
                                    <span class="material-symbols-outlined">badge</span>
                                </div>
                                <input type="radio" name="report_type" value="supplier_report" class="text-primary-container focus:ring-primary-container" checked dusk="radio-supplier-report">
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">Laporan Profil Pemasok</h3>
                                <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">
                                    Data lengkap identitas pemasok, kepemilikan lahan kebun, koordinat GPS, dan status kelengkapan berkas legalitas.
                                </p>
                            </div>
                        </label>

                        <!-- Tipe 2: Laporan Sustainability -->
                        <label class="cursor-pointer relative p-4 rounded-xl border-2 border-gray-200 bg-white transition-all hover:border-primary-container flex flex-col justify-between">
                            <div class="flex items-start justify-between">
                                <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold mb-3">
                                    <span class="material-symbols-outlined">nature_people</span>
                                </div>
                                <input type="radio" name="report_type" value="sustainability_report" class="text-primary-container focus:ring-primary-container" dusk="radio-sustainability-report">
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">Laporan Kepatuhan NDPE</h3>
                                <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">
                                    Skor self-assessment, kategori kepatuhan (Tinggi/Sedang/Rendah), dan kesiapan sertifikasi ISPO &amp; RSPO.
                                </p>
                            </div>
                        </label>

                        <!-- Tipe 3: Laporan Dokumen Kedaluwarsa -->
                        <label class="cursor-pointer relative p-4 rounded-xl border-2 border-gray-200 bg-white transition-all hover:border-primary-container flex flex-col justify-between">
                            <div class="flex items-start justify-between">
                                <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center font-bold mb-3">
                                    <span class="material-symbols-outlined">warning</span>
                                </div>
                                <input type="radio" name="report_type" value="compliance_report" class="text-primary-container focus:ring-primary-container" dusk="radio-compliance-report">
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">Laporan Kedaluwarsa Dokumen</h3>
                                <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">
                                    Pemantauan masa berlaku berkas STDB/SHM dalam 90 hari mendatang untuk mitigasi risiko audit rantai pasok.
                                </p>
                            </div>
                        </label>
                    </div>

                    <!-- Filter Parameter Laporan -->
                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                        <!-- Tipe Pemasok -->
                        <div>
                            <label for="type" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Tipe Pemasok:</label>
                            <select id="type" name="type" dusk="report-filter-type" class="w-full text-xs rounded-xl border-gray-300 focus:border-primary-container focus:ring-primary-container/20">
                                <option value="all">Semua Tipe</option>
                                <option value="mandiri">Mandiri</option>
                                <option value="plasma">Plasma</option>
                                <option value="perusahaan">Perusahaan</option>
                            </select>
                        </div>

                        <!-- Status Pemasok -->
                        <div>
                            <label for="status" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Status Keaktifan:</label>
                            <select id="status" name="status" dusk="report-filter-status" class="w-full text-xs rounded-xl border-gray-300 focus:border-primary-container focus:ring-primary-container/20">
                                <option value="all">Semua Status</option>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>

                        <!-- Tanggal Mulai -->
                        <div>
                            <label for="start_date" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Tanggal Mulai:</label>
                            <input type="date" id="start_date" name="start_date" dusk="report-filter-start" max="{{ date('Y-m-d') }}"
                                   class="w-full text-xs rounded-xl border-gray-300 focus:border-primary-container focus:ring-primary-container/20">
                        </div>

                        <!-- Tanggal Selesai -->
                        <div>
                            <label for="end_date" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">Tanggal Selesai:</label>
                            <input type="date" id="end_date" name="end_date" dusk="report-filter-end" max="{{ date('Y-m-d') }}"
                                   class="w-full text-xs rounded-xl border-gray-300 focus:border-primary-container focus:ring-primary-container/20">
                        </div>
                    </div>

                    <!-- Tombol Aksi Unduh Format -->
                    <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                        <span class="text-xs text-gray-400 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">lock</span>
                            Data sensitif NIK &amp; NPWP disamarkan demi kepatuhan privasi audit.
                        </span>

                        <div class="flex items-center gap-3">
                            <button type="submit" name="format" value="pdf" dusk="btn-generate-pdf"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-red-700 hover:bg-red-800 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                                <span class="material-symbols-outlined text-lg">picture_as_pdf</span>
                                <span>Unduh PDF Resmi</span>
                            </button>

                            <button type="submit" name="format" value="xlsx" dusk="btn-generate-excel"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-green-700 hover:bg-green-800 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                                <span class="material-symbols-outlined text-lg">table_view</span>
                                <span>Unduh Lembar Kerja Excel (.xlsx)</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- 2. Tabel Riwayat Pembuatan Laporan (Audit Trail Log) -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden" dusk="table-report-logs">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Riwayat Pembuatan Laporan (Audit Trail)</h3>
                        <p class="text-xs text-gray-500">Catatan waktu, jenis dokumen, dan parameter filter yang pernah digenerate oleh tim Management.</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-700">Tercatat</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 text-gray-600 uppercase font-semibold border-b border-gray-100">
                            <tr>
                                <th class="px-5 py-3">Nomor Laporan</th>
                                <th class="px-5 py-3">Jenis Laporan</th>
                                <th class="px-5 py-3">Format</th>
                                <th class="px-5 py-3">Pemasok Masuk</th>
                                <th class="px-5 py-3">Dibuat Oleh</th>
                                <th class="px-5 py-3">Waktu Pembuatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($logs as $log)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-5 py-3 font-bold text-gray-900">{{ $log->report_number }}</td>
                                    <td class="px-5 py-3 font-medium text-gray-800 capitalize">
                                        {{ str_replace('_', ' ', $log->report_type) }}
                                    </td>
                                    <td class="px-5 py-3">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase {{ $log->format === 'pdf' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                                            {{ $log->format }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-gray-700">{{ $log->record_count }} Data</td>
                                    <td class="px-5 py-3 text-gray-600">{{ $log->user->name ?? 'Management' }}</td>
                                    <td class="px-5 py-3 text-gray-500">{{ $log->created_at->translatedFormat('d/m/Y H:i') }} WIB</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-gray-400">
                                        Belum ada riwayat pembuatan laporan audit. Silakan pilih jenis laporan di atas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($logs->hasPages())
                    <div class="px-6 py-4 border-t border-gray-100">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>

<x-app-layout title="Dashboard Sustainability Officer">
    {{-- Header Halaman --}}
    <div class="dashboard-header mb-6">
        <div>
            <p class="text-xs uppercase tracking-wider font-semibold text-emerald-700 bg-emerald-100 px-2.5 py-1 rounded-full inline-block mb-1">
                Portal Sustainability Officer
            </p>
            <h1 class="text-2xl lg:text-3xl font-extrabold text-emerald-950 tracking-tight" dusk="dashboard-heading">
                Dashboard Sustainability Officer
            </h1>
            <p class="text-sm text-emerald-800/80 mt-1">
                Monitoring evaluasi keberlanjutan, kepatuhan dokumen legalitas, dan pemetaan kelayakan pemasok kelapa sawit secara real-time.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300">
                <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                Sistem Aktif
            </span>
        </div>
    </div>

    {{-- Kartu Ringkasan KPI (Summary Cards) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        {{-- Total Pemasok --}}
        <div class="bg-white rounded-xl p-5 border border-emerald-100 shadow-sm flex flex-col justify-between hover:shadow-md transition" dusk="card-total-pemasok">
            <div>
                <div class="flex items-center justify-between text-emerald-700 mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider">Total Pemasok</span>
                    <span class="w-9 h-9 rounded-inner bg-primary-soft text-primary inline-flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">domain</span></span>
                </div>
                <div class="text-3xl font-extrabold text-emerald-950" dusk="kpi-total-suppliers">
                    {{ $metrics['total_suppliers'] }}
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-emerald-50 text-xs text-emerald-800/70 flex items-center justify-between">
                <span>Pemasok Aktif: <strong>{{ $metrics['active_suppliers'] }}</strong></span>
                <span>Lahan: <strong>{{ $metrics['lahan_count'] }}</strong></span>
            </div>
        </div>

        {{-- Dokumen Menunggu Verifikasi --}}
        <div class="bg-white rounded-xl p-5 border border-amber-200/80 shadow-sm flex flex-col justify-between hover:shadow-md transition" dusk="card-doc-pending">
            <div>
                <div class="flex items-center justify-between text-amber-700 mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider">Menunggu Review</span>
                    <span class="w-9 h-9 rounded-inner bg-status-warning-bg text-status-warning inline-flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">hourglass_top</span></span>
                </div>
                <div class="text-3xl font-extrabold text-amber-900" dusk="kpi-pending-documents">
                    {{ $metrics['documents']['pending'] }}
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-amber-50 text-xs text-amber-800/80 flex items-center justify-between">
                <span>Proporsi: <strong>{{ $metrics['documents']['pending_percent'] }}%</strong></span>
                <a href="{{ route('officer.documents.index') }}" class="font-bold underline hover:text-amber-950">Review &rarr;</a>
            </div>
        </div>

        {{-- Dokumen Disetujui --}}
        <div class="bg-white rounded-xl p-5 border border-emerald-200 shadow-sm flex flex-col justify-between hover:shadow-md transition" dusk="card-doc-approved">
            <div>
                <div class="flex items-center justify-between text-emerald-700 mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider">Dokumen Disetujui</span>
                    <span class="w-9 h-9 rounded-inner bg-primary-soft text-primary inline-flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span></span>
                </div>
                <div class="text-3xl font-extrabold text-emerald-900" dusk="kpi-approved-documents">
                    {{ $metrics['documents']['approved'] }}
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-emerald-50 text-xs text-emerald-800/70">
                <span>Proporsi: <strong>{{ $metrics['documents']['approved_percent'] }}%</strong> dari total</span>
            </div>
        </div>

        {{-- Dokumen Ditolak --}}
        <div class="bg-white rounded-xl p-5 border border-red-200 shadow-sm flex flex-col justify-between hover:shadow-md transition" dusk="card-doc-rejected">
            <div>
                <div class="flex items-center justify-between text-red-700 mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider">Dokumen Ditolak</span>
                    <span class="w-9 h-9 rounded-inner bg-status-danger-bg text-status-danger inline-flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">cancel</span></span>
                </div>
                <div class="text-3xl font-extrabold text-red-900" dusk="kpi-rejected-documents">
                    {{ $metrics['documents']['rejected'] }}
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-red-50 text-xs text-red-800/80">
                <span>Perlu perbaikan pemasok</span>
            </div>
        </div>

        {{-- Rata-Rata Skor Sustainability --}}
        <div class="bg-white rounded-xl p-5 border border-emerald-100 shadow-sm flex flex-col justify-between hover:shadow-md transition" dusk="card-avg-score">
            <div>
                <div class="flex items-center justify-between text-emerald-700 mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider">Rata-rata Skor</span>
                    <span class="w-9 h-9 rounded-inner bg-primary-soft text-primary inline-flex items-center justify-center"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">analytics</span></span>
                </div>
                <div class="text-3xl font-extrabold text-emerald-950" dusk="kpi-average-score">
                    {{ $metrics['sustainability']['average_score'] }}%
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-emerald-50 text-xs text-emerald-800/70 flex items-center justify-between">
                <span>Pemasok Layak: <strong>{{ $metrics['sustainability']['compliant_count'] }}</strong></span>
                <span>Dinilai: <strong>{{ $metrics['sustainability']['assessed_count'] }}</strong></span>
            </div>
        </div>
    </div>

    {{-- Visualisasi Ringkasan Evaluasi & Akses Cepat --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        {{-- Distribusi Status Dokumen Legalitas --}}
        <div class="bg-white rounded-xl p-5 border border-emerald-100 shadow-sm">
            <h2 class="text-base font-bold text-emerald-950 mb-3 flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">description</span> Proporsi Status Dokumen
            </h2>
            <div class="space-y-3">
                {{-- Approved --}}
                <div>
                    <div class="flex justify-between text-xs font-medium text-emerald-900 mb-1">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Disetujui
                        </span>
                        <span>{{ $metrics['documents']['approved'] }} ({{ $metrics['documents']['approved_percent'] }}%)</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-emerald-600 h-2 rounded-full transition-all" style="width: {{ $metrics['documents']['approved_percent'] }}%"></div>
                    </div>
                </div>

                {{-- Pending --}}
                <div>
                    <div class="flex justify-between text-xs font-medium text-amber-900 mb-1">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Menunggu Verifikasi
                        </span>
                        <span>{{ $metrics['documents']['pending'] }} ({{ $metrics['documents']['pending_percent'] }}%)</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-amber-500 h-2 rounded-full transition-all" style="width: {{ $metrics['documents']['pending_percent'] }}%"></div>
                    </div>
                </div>

                {{-- Rejected --}}
                <div>
                    <div class="flex justify-between text-xs font-medium text-red-900 mb-1">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-red-600"></span> Ditolak
                        </span>
                        <span>{{ $metrics['documents']['rejected'] }} ({{ $metrics['documents']['rejected_percent'] }}%)</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-red-600 h-2 rounded-full transition-all" style="width: {{ $metrics['documents']['rejected_percent'] }}%"></div>
                    </div>
                </div>

                {{-- Expired --}}
                @if ($metrics['documents']['expired'] > 0)
                    <div>
                        <div class="flex justify-between text-xs font-medium text-gray-700 mb-1">
                            <span class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-gray-500"></span> Kedaluwarsa
                            </span>
                            <span>{{ $metrics['documents']['expired'] }} ({{ $metrics['documents']['expired_percent'] }}%)</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                            <div class="bg-gray-500 h-2 rounded-full transition-all" style="width: {{ $metrics['documents']['expired_percent'] }}%"></div>
                        </div>
                    </div>
                @endif
            </div>
            <div class="mt-4 pt-3 border-t border-gray-100 text-xs text-gray-500 flex justify-between">
                <span>Total Dokumen: <strong>{{ $metrics['documents']['total'] }}</strong></span>
                <a href="{{ route('officer.documents.index') }}" class="text-emerald-700 font-semibold hover:underline">Kelola &rarr;</a>
            </div>
        </div>

        {{-- Distribusi Kategori Skor Sustainability --}}
        <div class="bg-white rounded-xl p-5 border border-emerald-100 shadow-sm">
            <h2 class="text-base font-bold text-emerald-950 mb-3 flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">eco</span> Distribusi Kelayakan Pemasok
            </h2>
            <div class="space-y-3">
                @php
                    $cats = $metrics['sustainability']['categories'];
                @endphp
                {{-- Layak --}}
                <div>
                    <div class="flex justify-between text-xs font-medium text-emerald-900 mb-1">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Layak / Tersertifikasi (≥ 80%)
                        </span>
                        <span>{{ $cats['layak']['count'] }} ({{ $cats['layak']['percent'] }}%)</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-emerald-600 h-2 rounded-full transition-all" style="width: {{ $cats['layak']['percent'] }}%"></div>
                    </div>
                </div>

                {{-- Perlu Perbaikan --}}
                <div>
                    <div class="flex justify-between text-xs font-medium text-amber-900 mb-1">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Perlu Perbaikan (60% - 79%)
                        </span>
                        <span>{{ $cats['perlu_perbaikan']['count'] }} ({{ $cats['perlu_perbaikan']['percent'] }}%)</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-amber-500 h-2 rounded-full transition-all" style="width: {{ $cats['perlu_perbaikan']['percent'] }}%"></div>
                    </div>
                </div>

                {{-- Belum Memenuhi --}}
                <div>
                    <div class="flex justify-between text-xs font-medium text-red-900 mb-1">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-red-600"></span> Belum Memenuhi (< 60%)
                        </span>
                        <span>{{ $cats['belum_memenuhi']['count'] }} ({{ $cats['belum_memenuhi']['percent'] }}%)</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-red-600 h-2 rounded-full transition-all" style="width: {{ $cats['belum_memenuhi']['percent'] }}%"></div>
                    </div>
                </div>

                {{-- Belum Dinilai --}}
                <div>
                    <div class="flex justify-between text-xs font-medium text-gray-700 mb-1">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-gray-400"></span> Belum Dinilai
                        </span>
                        <span>{{ $cats['belum_dinilai']['count'] }} ({{ $cats['belum_dinilai']['percent'] }}%)</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-gray-400 h-2 rounded-full transition-all" style="width: {{ $cats['belum_dinilai']['percent'] }}%"></div>
                    </div>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-gray-100 text-xs text-gray-500 flex justify-between">
                <span>Rata-Rata Skor: <strong>{{ $metrics['sustainability']['average_score'] }}%</strong></span>
                <span class="text-emerald-700 font-semibold">Standar ISPO/RSPO</span>
            </div>
        </div>

        {{-- Akses Cepat / Pintasan Tugas --}}
        <div class="bg-white rounded-xl p-5 border border-emerald-100 shadow-sm flex flex-col justify-between">
            <div>
                <h2 class="text-base font-bold text-emerald-950 mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">bolt</span> Akses Cepat & Tugas
                </h2>
                <div class="space-y-2.5">
                    <a href="{{ route('officer.documents.index') }}" class="flex items-center justify-between p-2.5 rounded-lg bg-emerald-50/60 hover:bg-emerald-100/70 border border-emerald-200/60 transition group">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-control bg-surface border border-border text-primary inline-flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">fact_check</span></span>
                            <div>
                                <p class="text-xs font-bold text-emerald-950 group-hover:text-emerald-800">Verifikasi Dokumen</p>
                                <p class="text-[11px] text-emerald-700">{{ $metrics['documents']['pending'] }} menunggu tindakan</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-emerald-800 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>

                    <a href="{{ route('officer.criteria.index') }}" class="flex items-center justify-between p-2.5 rounded-lg bg-emerald-50/60 hover:bg-emerald-100/70 border border-emerald-200/60 transition group">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-control bg-surface border border-border text-primary inline-flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">tune</span></span>
                            <div>
                                <p class="text-xs font-bold text-emerald-950 group-hover:text-emerald-800">Bobot & Kriteria Asesmen</p>
                                <p class="text-[11px] text-emerald-700">Atur parameter keberlanjutan</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-emerald-800 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>

                    <a href="{{ route('management.suppliers.index') }}" class="flex items-center justify-between p-2.5 rounded-lg bg-emerald-50/60 hover:bg-emerald-100/70 border border-emerald-200/60 transition group">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-control bg-surface border border-border text-primary inline-flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">inventory_2</span></span>
                            <div>
                                <p class="text-xs font-bold text-emerald-950 group-hover:text-emerald-800">Direktori Pemasok</p>
                                <p class="text-[11px] text-emerald-700">Lihat seluruh profil & legalitas</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-emerald-800 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>

                    <a href="{{ route('officer.self-assessments.index') }}" class="flex items-center justify-between p-2.5 rounded-lg bg-emerald-50/60 hover:bg-emerald-100/70 border border-emerald-200/60 transition group">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-control bg-surface border border-border text-primary inline-flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">grading</span></span>
                            <div>
                                <p class="text-xs font-bold text-emerald-950 group-hover:text-emerald-800">Self-Assessment Pemasok</p>
                                <p class="text-[11px] text-emerald-700">Lihat seluruh jawaban formulir sustainability &amp; traceability</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-emerald-800 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>

                    <a href="{{ route('officer.traceability.index') }}" class="flex items-center justify-between p-2.5 rounded-lg bg-emerald-50/60 hover:bg-emerald-100/70 border border-emerald-200/60 transition group">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-control bg-surface border border-border text-primary inline-flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">qr_code_scanner</span></span>
                            <div>
                                <p class="text-xs font-bold text-emerald-950 group-hover:text-emerald-800">Traceability TBS</p>
                                <p class="text-[11px] text-emerald-700">Lacak asal, pengiriman, dan verifikasi batch TBS</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-emerald-800 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-emerald-50 flex items-center justify-between text-xs text-emerald-800/80">
                <span>Akun: <strong>{{ auth()->user()->name }}</strong></span>
                <a href="{{ route('profile.edit') }}" class="underline font-semibold">Pengaturan</a>
            </div>
        </div>
    </div>

    {{-- Ringkasan Tambahan: Status Operasional Pemasok & Dokumen Versi Terbaru --}}
    @php
        $extraSuppliers = $officerExtras['suppliers'] ?? ['total' => 0, 'active_status' => 0, 'operable' => 0];
        $extraDocs = $officerExtras['documents'] ?? ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0, 'expired' => 0];
    @endphp
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8" dusk="section-officer-extras">
        {{-- Pemasok Aktif vs Pemasok Beroperasi --}}
        <div class="bg-white rounded-xl p-5 border border-emerald-100 shadow-sm" dusk="card-supplier-operational-status">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-emerald-950 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">factory</span> Status Operasional Pemasok
                </h2>
                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Total: {{ $extraSuppliers['total'] }}
                </span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="p-3.5 rounded-lg bg-emerald-50/50 border border-emerald-100" dusk="metric-pemasok-aktif">
                    <div class="text-xs font-semibold text-emerald-800 uppercase tracking-wider">Pemasok Aktif</div>
                    <div class="text-2xl font-extrabold text-emerald-950 mt-1">{{ $extraSuppliers['active_status'] }}</div>
                    <p class="text-[11px] text-emerald-800/75 mt-1">
                        Memiliki status akun aktif (<code>status = active</code>).
                    </p>
                </div>
                <div class="p-3.5 rounded-lg bg-teal-50/60 border border-teal-200/80" dusk="metric-pemasok-beroperasi">
                    <div class="text-xs font-semibold text-teal-800 uppercase tracking-wider">Pemasok Beroperasi</div>
                    <div class="text-2xl font-extrabold text-teal-950 mt-1">{{ $extraSuppliers['operable'] }}</div>
                    <p class="text-[11px] text-teal-800/75 mt-1">
                        Aktif serta seluruh dokumen legalitas disetujui &amp; berlaku.
                    </p>
                </div>
            </div>
            @if ($extraSuppliers['total'] === 0)
                <p class="mt-3 text-xs text-gray-500 italic" dusk="empty-supplier-operational-status">
                    Belum ada data pemasok terdaftar.
                </p>
            @endif
        </div>

        {{-- Hitungan Status Dokumen Versi Terbaru per (lahan_id, type) --}}
        <div class="bg-white rounded-xl p-5 border border-emerald-100 shadow-sm" dusk="card-current-documents-summary">
            <div class="flex items-center justify-between mb-1">
                <h2 class="text-base font-bold text-emerald-950 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">folder_copy</span> Status Dokumen Terkini (Versi Terbaru)
                </h2>
                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200" dusk="current-docs-total">
                    Total Terkini: {{ $extraDocs['total'] }}
                </span>
            </div>
            <p class="text-[11px] text-gray-500 mb-3">
                Hanya menghitung dokumen terbaru per lahan dan jenis dokumen; versi lama yang sudah tergantikan diabaikan.
            </p>
            @if ($extraDocs['total'] > 0)
                <div class="grid grid-cols-3 gap-3">
                    <div class="p-3 rounded-lg bg-emerald-50/60 border border-emerald-200/70 text-center" dusk="current-docs-approved">
                        <div class="text-xl font-extrabold text-emerald-900">{{ $extraDocs['approved'] }}</div>
                        <div class="text-[11px] font-semibold text-emerald-800 mt-0.5">Disetujui</div>
                    </div>
                    <div class="p-3 rounded-lg bg-amber-50/70 border border-amber-200/70 text-center" dusk="current-docs-pending">
                        <div class="text-xl font-extrabold text-amber-900">{{ $extraDocs['pending'] }}</div>
                        <div class="text-[11px] font-semibold text-amber-800 mt-0.5">Menunggu</div>
                    </div>
                    <div class="p-3 rounded-lg bg-red-50/70 border border-red-200/70 text-center" dusk="current-docs-rejected">
                        <div class="text-xl font-extrabold text-red-900">{{ $extraDocs['rejected'] }}</div>
                        <div class="text-[11px] font-semibold text-red-800 mt-0.5">Ditolak</div>
                    </div>
                </div>
                @if ($extraDocs['expired'] > 0)
                    <div class="mt-3 text-xs text-gray-600" dusk="current-docs-expired">
                        Dokumen versi terbaru kedaluwarsa: <strong>{{ $extraDocs['expired'] }}</strong>
                    </div>
                @endif
            @else
                <div class="p-4 rounded-lg bg-gray-50 border border-gray-100 text-center text-xs text-gray-500 italic" dusk="empty-current-documents">
                    Belum ada dokumen legalitas yang diunggah.
                </div>
            @endif
        </div>
    </div>

    {{-- Tabel Monitoring Pemasok --}}
    <div class="bg-white rounded-xl border border-emerald-100 shadow-sm overflow-hidden mb-8" dusk="section-monitoring-pemasok">
        <div class="p-5 border-b border-gray-100 bg-linear-to-r from-emerald-50/50 to-white">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-emerald-950" dusk="table-title">Monitoring & Evaluasi Pemasok</h2>
                    <p class="text-xs text-emerald-800/80 mt-0.5">
                        Daftar pemasok terintegrasi dengan status dokumen legalitas dan skor kepatuhan keberlanjutan.
                    </p>
                </div>
                <div class="text-xs text-emerald-800 font-semibold bg-emerald-100/80 px-3 py-1.5 rounded-lg border border-emerald-200 self-start md:self-auto">
                    Menampilkan {{ $suppliers->total() }} Pemasok
                </div>
            </div>

            {{-- Form Filter & Pencarian --}}
            <form method="GET" action="{{ route('officer.dashboard') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3" dusk="form-filter">
                {{-- Input Pencarian Nama Pemasok --}}
                <div class="lg:col-span-5">
                    <label for="search" class="sr-only">Cari Pemasok</label>
                    <div class="relative">
                        <input type="text"
                               name="search"
                               id="search"
                               value="{{ $filters['search'] ?? '' }}"
                               placeholder="Cari nama pemasok, kabupaten, email..."
                               dusk="input-search"
                               class="w-full text-xs rounded-lg border-gray-300 pl-8 pr-3 py-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <span class="material-symbols-outlined absolute left-2.5 top-2 text-ink-muted text-[18px]" aria-hidden="true">search</span>
                    </div>
                </div>

                {{-- Filter Status Dokumen --}}
                <div class="lg:col-span-3">
                    <label for="document_status" class="sr-only">Status Dokumen</label>
                    <select name="document_status"
                            id="document_status"
                            dusk="select-document-status"
                            class="w-full text-xs rounded-lg border-gray-300 py-2 px-2.5 focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="">Semua Status Dokumen</option>
                        <option value="pending" @selected(($filters['document_status'] ?? '') === 'pending')>⏳ Menunggu Verifikasi</option>
                        <option value="approved" @selected(($filters['document_status'] ?? '') === 'approved')>✅ Disetujui</option>
                        <option value="rejected" @selected(($filters['document_status'] ?? '') === 'rejected')>❌ Ditolak</option>
                        <option value="expired" @selected(($filters['document_status'] ?? '') === 'expired')>⚠️ Kedaluwarsa</option>
                        <option value="no_document" @selected(($filters['document_status'] ?? '') === 'no_document')>Belum Unggah Dokumen</option>
                    </select>
                </div>

                {{-- Filter Kategori Skor Sustainability --}}
                <div class="lg:col-span-3">
                    <label for="score_category" class="sr-only">Kategori Skor</label>
                    <select name="score_category"
                            id="score_category"
                            dusk="select-score-category"
                            class="w-full text-xs rounded-lg border-gray-300 py-2 px-2.5 focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="">Semua Kategori Skor</option>
                        <option value="layak" @selected(($filters['score_category'] ?? '') === 'layak')>🟢 Layak / Tersertifikasi (≥ 80%)</option>
                        <option value="perlu_perbaikan" @selected(($filters['score_category'] ?? '') === 'perlu_perbaikan')>🟡 Perlu Perbaikan (60% - 79%)</option>
                        <option value="belum_memenuhi" @selected(($filters['score_category'] ?? '') === 'belum_memenuhi')>🔴 Belum Memenuhi (< 60%)</option>
                        <option value="belum_dinilai" @selected(($filters['score_category'] ?? '') === 'belum_dinilai')>⚪ Belum Dinilai</option>
                    </select>
                </div>

                {{-- Tombol Filter & Reset --}}
                <div class="lg:col-span-1 flex items-center gap-1.5">
                    <button type="submit"
                            dusk="btn-filter"
                            class="w-full py-2 px-3 text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 rounded-lg transition text-center shadow-xs">
                        Filter
                    </button>
                    @if (!empty($filters['search']) || !empty($filters['document_status']) || !empty($filters['score_category']))
                        <a href="{{ route('officer.dashboard') }}"
                           dusk="btn-reset"
                           class="py-2 px-2.5 text-xs font-semibold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition"
                           title="Reset filter">
                            ✕
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tabel Data Pemasok --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-emerald-900/5 text-emerald-950 font-bold border-b border-emerald-100">
                        <th class="py-3 px-4">Nama Pemasok / Usaha</th>
                        <th class="py-3 px-4">Info Lahan</th>
                        <th class="py-3 px-4">Dokumen Legalitas</th>
                        <th class="py-3 px-4">Skor Sustainability</th>
                        <th class="py-3 px-4">Status Kelayakan</th>
                        <th class="py-3 px-4 text-center">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100" dusk="suppliers-table-body">
                    @forelse ($suppliers as $supplier)
                        <tr class="hover:bg-emerald-50/40 transition" dusk="row-supplier-{{ $supplier->id }}">
                            {{-- Nama Pemasok --}}
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-gray-900 text-sm" dusk="supplier-name-{{ $supplier->id }}">
                                    {{ $supplier->name }}
                                </div>
                                <div class="text-[11px] text-gray-500 mt-0.5 flex items-center gap-2">
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-gray-100 text-gray-700 font-semibold">
                                        {{ $supplier->type_label }}
                                    </span>
                                    <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[14px] text-ink-muted" aria-hidden="true">location_on</span> {{ $supplier->regency ?: 'Lokasi belum diisi' }}</span>
                                </div>
                            </td>

                            {{-- Info Lahan --}}
                            <td class="py-3.5 px-4 text-gray-700">
                                <div class="font-semibold text-gray-900">
                                    {{ $supplier->calculated_lahan_count }} Lahan Terdaftar
                                </div>
                                <div class="text-[11px] text-gray-500">
                                    Luas: <strong>{{ $supplier->calculated_total_area }} Ha</strong>
                                </div>
                            </td>

                            {{-- Status Dokumen Legalitas --}}
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $supplier->calculated_doc_status_badge }}" dusk="doc-status-{{ $supplier->id }}">
                                    {{ $supplier->calculated_doc_status_label }}
                                </span>
                                @php $dc = $supplier->calculated_doc_counts; @endphp
                                <div class="text-[10px] text-gray-500 mt-1 space-x-1.5">
                                    @if ($dc['total'] > 0)
                                        <span>Total: {{ $dc['total'] }}</span>
                                        @if ($dc['approved'] > 0) <span class="text-emerald-700 font-bold">✓ {{ $dc['approved'] }}</span> @endif
                                        @if ($dc['pending'] > 0) <span class="text-amber-700 font-bold">⏳ {{ $dc['pending'] }}</span> @endif
                                        @if ($dc['rejected'] > 0) <span class="text-red-700 font-bold">✕ {{ $dc['rejected'] }}</span> @endif
                                    @else
                                        <span class="text-gray-400 italic">Belum ada unggahan</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Skor Sustainability --}}
                            <td class="py-3.5 px-4">
                                @if ($supplier->latestSelfAssessment)
                                    <div class="font-extrabold text-sm text-gray-900" dusk="score-{{ $supplier->id }}">
                                        {{ $supplier->calculated_score_formatted }}
                                    </div>
                                    <div class="text-[11px] text-gray-500">
                                        Level: <strong>{{ $supplier->latestSelfAssessment->level }}</strong>
                                    </div>
                                @else
                                    <span class="text-gray-400 italic" dusk="score-empty-{{ $supplier->id }}">Belum Dinilai</span>
                                @endif
                            </td>

                            {{-- Status Kelayakan --}}
                            <td class="py-3.5 px-4">
                                <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $supplier->calculated_compliance_badge }}" dusk="compliance-{{ $supplier->id }}">
                                    {{ $supplier->calculated_compliance_label }}
                                </span>
                            </td>

                            {{-- Aksi Cepat --}}
                            <td class="py-3.5 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('management.suppliers.show', $supplier) }}"
                                       class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-semibold text-[11px] transition border border-emerald-200"
                                       dusk="btn-detail-{{ $supplier->id }}"
                                       title="Lihat detail data pemasok">
                                        Detail
                                    </a>
                                    <a href="{{ route('officer.documents.index') }}"
                                       class="px-2.5 py-1 rounded-md bg-amber-50 text-amber-900 hover:bg-amber-100 font-semibold text-[11px] transition border border-amber-200"
                                       dusk="btn-review-{{ $supplier->id }}"
                                       title="Review dokumen legalitas">
                                        Review
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-gray-500" dusk="table-empty-state">
                                <div class="w-12 h-12 mx-auto rounded-card bg-canvas border border-border flex items-center justify-center text-ink-muted mb-2"><span class="material-symbols-outlined text-[24px]" aria-hidden="true">search_off</span></div>
                                <p class="font-bold text-gray-700 text-sm">Tidak ada pemasok yang cocok dengan kriteria filter.</p>
                                <p class="text-xs text-gray-400 mt-1">Silakan ubah kata kunci pencarian atau reset filter di atas.</p>
                                <a href="{{ route('officer.dashboard') }}" class="inline-block mt-3 px-3 py-1.5 bg-emerald-100 text-emerald-800 rounded-lg text-xs font-semibold hover:bg-emerald-200 transition">
                                    Reset Semua Filter
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($suppliers->hasPages())
            <div class="p-4 border-t border-gray-100 bg-gray-50/50 flex items-center justify-between" dusk="pagination-links">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>

    {{-- Widget Kompatibilitas Riwayat Dokumen Terbaru (Hanya tampil saat tidak ada filter aktif) --}}
    @if ($recentDocuments->isNotEmpty() && empty($filters['search']) && empty($filters['document_status']) && empty($filters['score_category']))
        <div class="bg-white rounded-xl p-5 border border-emerald-100 shadow-sm mb-6" dusk="recent-documents-widget">
            <h2 class="text-sm font-bold text-emerald-950 mb-3 flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">schedule</span> Dokumen Terbaru Diperbarui
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach ($recentDocuments as $doc)
                    <div class="p-3 rounded-lg border border-gray-100 bg-gray-50/60 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-bold text-xs text-emerald-900">{{ $doc->type }}</span>
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded {{ $doc->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($doc->status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ \App\Models\Document::STATUSES[$doc->status] ?? ucfirst($doc->status) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-600 truncate">
                                {{ ($doc->lahan?->supplier ?? $doc->plot?->supplier)?->name ?? 'Pemasok #' . ($doc->lahan?->supplier_id ?? '-') }}
                            </p>
                        </div>
                        <div class="text-[10px] text-gray-400 mt-2">
                            {{ $doc->updated_at?->diffForHumans() ?? '-' }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-app-layout>

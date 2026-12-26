<x-app-layout title="Dokumen Audit Tercatat" subtitle="Generate dan unduh dokumen laporan resmi kepatuhan pemasok siap audit.">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between pb-5 mb-6 border-b border-border">
        <div class="min-w-0">
            <p class="inline-flex items-center px-2.5 py-1 rounded-full bg-primary-soft text-primary text-label-sm uppercase mb-2 m-0">
                Portal Management
            </p>
            <h1 class="text-headline-lg text-deep m-0" dusk="reports-title">
                Dokumen Audit Tercatat
            </h1>
            <p class="text-body-md text-ink-muted mt-1 mb-0">
                Generate dan unduh dokumen laporan resmi kepatuhan pemasok kelapa sawit siap audit dalam format PDF dan Excel.
            </p>
        </div>
    </header>

    <div class="space-y-6">
        {{-- Alert Notifikasi / Validasi Error --}}
        @if ($errors->any())
            <x-ui.alert tone="danger" title="Gagal membuat laporan:" dusk="report-errors">
                <ul class="list-disc pl-5 m-0 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- 1. Generator Panel: Pilihan Laporan & Filter --}}
        <x-ui.card
            title="Pusat Pembuatan Laporan Audit"
            subtitle="Pilih tipe laporan, terapkan parameter filter, lalu pilih format berkas (PDF resmi berstempel digital atau lembar kerja Excel)."
        >
            <form method="POST" action="{{ route('management.reports-mine.generate') }}" dusk="report-generate-form">
                @csrf

                {{-- Kartu Pemilihan Jenis Laporan --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    {{-- Tipe 1: Laporan Pemasok --}}
                    <label class="cursor-pointer relative p-4 rounded-card border transition-colors hover:border-primary flex flex-col justify-between gap-3"
                           :class="selectedType === 'supplier_report' ? 'border-primary bg-primary-soft/40' : 'border-border bg-surface'"
                           x-data="{ selectedType: 'supplier_report' }">
                        <div class="flex items-start justify-between gap-2">
                            <span class="w-10 h-10 rounded-control bg-primary-soft text-primary inline-flex items-center justify-center" aria-hidden="true">
                                <span class="material-symbols-outlined text-[20px]">badge</span>
                            </span>
                            <input type="radio" name="report_type" value="supplier_report" class="sips-radio" checked dusk="radio-supplier-report">
                        </div>
                        <div>
                            <h3 class="text-label-lg text-deep m-0">Laporan Profil Pemasok</h3>
                            <p class="text-body-sm text-ink-muted mt-1 mb-0">
                                Data lengkap identitas pemasok, kepemilikan lahan kebun, koordinat GPS, dan status kelengkapan berkas legalitas.
                            </p>
                        </div>
                    </label>

                    {{-- Tipe 2: Laporan Sustainability --}}
                    <label class="cursor-pointer relative p-4 rounded-card border border-border bg-surface transition-colors hover:border-primary flex flex-col justify-between gap-3">
                        <div class="flex items-start justify-between gap-2">
                            <span class="w-10 h-10 rounded-control bg-primary-soft text-primary inline-flex items-center justify-center" aria-hidden="true">
                                <span class="material-symbols-outlined text-[20px]">nature_people</span>
                            </span>
                            <input type="radio" name="report_type" value="sustainability_report" class="sips-radio" dusk="radio-sustainability-report">
                        </div>
                        <div>
                            <h3 class="text-label-lg text-deep m-0">Laporan Kepatuhan NDPE</h3>
                            <p class="text-body-sm text-ink-muted mt-1 mb-0">
                                Skor self-assessment, kategori kepatuhan (Tinggi/Sedang/Rendah), dan kesiapan sertifikasi ISPO &amp; RSPO.
                            </p>
                        </div>
                    </label>

                    {{-- Tipe 3: Laporan Dokumen Kedaluwarsa --}}
                    <label class="cursor-pointer relative p-4 rounded-card border border-border bg-surface transition-colors hover:border-primary flex flex-col justify-between gap-3">
                        <div class="flex items-start justify-between gap-2">
                            <span class="w-10 h-10 rounded-control bg-status-warning-bg text-status-warning inline-flex items-center justify-center" aria-hidden="true">
                                <span class="material-symbols-outlined text-[20px]">warning</span>
                            </span>
                            <input type="radio" name="report_type" value="compliance_report" class="sips-radio" dusk="radio-compliance-report">
                        </div>
                        <div>
                            <h3 class="text-label-lg text-deep m-0">Laporan Kedaluwarsa Dokumen</h3>
                            <p class="text-body-sm text-ink-muted mt-1 mb-0">
                                Pemantauan masa berlaku berkas STDB/SHM dalam 90 hari mendatang untuk mitigasi risiko audit rantai pasok.
                            </p>
                        </div>
                    </label>
                </div>

                {{-- Filter Parameter Laporan --}}
                <div class="bg-canvas p-4 rounded-inner border border-border grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div>
                        <label for="type" class="block text-label-md uppercase text-ink-muted mb-1.5">Tipe Pemasok</label>
                        <x-ui.select id="type" name="type" dusk="report-filter-type">
                            <option value="all">Semua Tipe</option>
                            <option value="mandiri">Mandiri</option>
                            <option value="plasma">Plasma</option>
                            <option value="perusahaan">Perusahaan</option>
                        </x-ui.select>
                    </div>

                    <div>
                        <label for="status" class="block text-label-md uppercase text-ink-muted mb-1.5">Status Keaktifan</label>
                        <x-ui.select id="status" name="status" dusk="report-filter-status">
                            <option value="all">Semua Status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                            <option value="draft">Draft</option>
                        </x-ui.select>
                    </div>

                    <div>
                        <label for="start_date" class="block text-label-md uppercase text-ink-muted mb-1.5">Tanggal Mulai</label>
                        <x-ui.input type="date" id="start_date" name="start_date" dusk="report-filter-start" max="{{ date('Y-m-d') }}" />
                    </div>

                    <div>
                        <label for="end_date" class="block text-label-md uppercase text-ink-muted mb-1.5">Tanggal Selesai</label>
                        <x-ui.input type="date" id="end_date" name="end_date" dusk="report-filter-end" max="{{ date('Y-m-d') }}" />
                    </div>
                </div>

                {{-- Tombol Aksi Unduh Format --}}
                <div class="flex flex-wrap items-center justify-between gap-4 pt-2 border-t border-border">
                    <span class="text-body-sm text-ink-muted inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">lock</span>
                        Data sensitif NIK &amp; NPWP disamarkan demi kepatuhan privasi audit.
                    </span>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-ui.button type="submit" variant="danger" name="format" value="pdf" dusk="btn-generate-pdf" icon="picture_as_pdf">
                            Unduh PDF Resmi
                        </x-ui.button>

                        <x-ui.button type="submit" variant="primary" name="format" value="xlsx" dusk="btn-generate-excel" icon="table_view">
                            Unduh Lembar Kerja Excel (.xlsx)
                        </x-ui.button>
                    </div>
                </div>
            </form>
        </x-ui.card>

        {{-- 2. Tabel Riwayat Pembuatan Laporan (Audit Trail Log) --}}
        <x-ui.table dusk="table-report-logs">
            <x-slot:toolbar>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-headline-sm text-deep m-0">Riwayat Pembuatan Laporan (Audit Trail)</h3>
                        <p class="text-body-sm text-ink-muted mt-0.5 mb-0">Catatan waktu, jenis dokumen, dan parameter filter yang pernah digenerate oleh tim Management.</p>
                    </div>
                    <x-ui.status-chip tone="neutral">Tercatat</x-ui.status-chip>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Nomor Laporan</th>
                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Jenis Laporan</th>
                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Format</th>
                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Pemasok Masuk</th>
                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Dibuat Oleh</th>
                    <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Waktu Pembuatan</th>
                </tr>
            </x-slot:head>

            @forelse($logs as $log)
                <tr class="hover:bg-row-hover transition-colors">
                    <td class="px-5 py-3.5 min-h-[48px] text-label-lg text-deep tabular-nums">{{ $log->report_number }}</td>
                    <td class="px-4 py-3.5 text-body-md text-ink capitalize">
                        {{ str_replace('_', ' ', $log->report_type) }}
                    </td>
                    <td class="px-4 py-3.5">
                        <x-ui.status-chip :tone="$log->format === 'pdf' ? 'danger' : 'success'">
                            {{ $log->format }}
                        </x-ui.status-chip>
                    </td>
                    <td class="px-4 py-3.5 text-body-md text-ink tabular-nums">{{ $log->record_count }} Data</td>
                    <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $log->user->name ?? 'Management' }}</td>
                    <td class="px-5 py-3.5 text-body-md text-ink-muted tabular-nums">{{ $log->created_at->translatedFormat('d/m/Y H:i') }} WIB</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-5 py-10 text-center text-body-md text-ink-muted">
                        Belum ada riwayat pembuatan laporan audit. Silakan pilih jenis laporan di atas.
                    </td>
                </tr>
            @endforelse

            @if($logs->hasPages())
                <x-slot:footer>
                    {{ $logs->links() }}
                </x-slot:footer>
            @endif
        </x-ui.table>
    </div>
</x-app-layout>

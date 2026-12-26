<x-app-layout title="Dashboard Management" subtitle="Pantau performa dan status pemasok untuk mendukung keputusan bisnis.">
    {{-- Page Header --}}
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between pb-5 mb-6 border-b border-border">
        <div class="min-w-0">
            <p class="text-label-md uppercase text-primary mb-1">Portal Management</p>
            <h1 class="text-headline-lg text-deep m-0" dusk="dashboard-title">Dashboard Management</h1>
            <p class="text-body-md text-ink-muted mt-1 mb-0">
                Pantau performa pemasok, kepatuhan legalitas, ketertelusuran TBS, dan risiko rantai pasok.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <x-ui.status-chip tone="success" icon="verified_user">Role: Management</x-ui.status-chip>
            <x-ui.status-chip tone="success">Online</x-ui.status-chip>
        </div>
    </header>

    {{-- 1. Filter Row & Quick Links --}}
    <section class="bg-surface border border-border rounded-card p-4 sm:px-5 mb-5 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('management.dashboard') }}" class="flex flex-wrap items-center gap-3" id="dashboard-filter-form" dusk="filter-form">
            @php
                $currentPeriod = $filters['period'] ?? 'all';
                $currentType = $filters['type'] ?? 'all';
            @endphp
            <div class="inline-flex flex-wrap items-center gap-1 bg-canvas border border-border p-1 rounded-control" id="period-selector">
                @foreach (['all' => 'Semua', '7d' => '7 hari', '30d' => '30 hari', '90d' => '90 hari', 'this_year' => 'Tahun ini'] as $periodKey => $periodLabel)
                    <button type="button"
                            dusk="period-{{ $periodKey }}"
                            onclick="setPeriod('{{ $periodKey }}')"
                            class="px-3 py-1.5 rounded-inner text-label-md transition-colors cursor-pointer {{ $currentPeriod === $periodKey ? 'bg-primary text-white' : 'text-ink-muted hover:text-ink hover:bg-surface' }}">
                        {{ $periodLabel }}
                    </button>
                @endforeach
                <input type="hidden" name="period" id="filter-period-input" value="{{ $currentPeriod }}">
            </div>

            <select name="type" id="supplier-type-filter" aria-label="Tipe pemasok" dusk="filter-type"
                    onchange="document.getElementById('dashboard-filter-form').submit()"
                    class="sips-select w-auto min-w-[230px] pr-10">
                <option value="all" @selected($currentType === 'all')>Tipe pemasok: Semua tipe</option>
                <option value="mandiri" @selected($currentType === 'mandiri')>Tipe pemasok: Mandiri</option>
                <option value="plasma" @selected($currentType === 'plasma')>Tipe pemasok: Plasma</option>
                <option value="perusahaan" @selected($currentType === 'perusahaan')>Tipe pemasok: Perusahaan</option>
            </select>

            @if ($currentPeriod !== 'all' || $currentType !== 'all')
                <a href="{{ route('management.dashboard') }}" dusk="filter-reset"
                   class="text-label-md text-primary hover:text-primary-hover hover:underline px-2 py-1">
                    Reset filter
                </a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button variant="secondary" size="sm" :href="route('management.suppliers.index')" icon="inventory_2">
                Data Pemasok
            </x-ui.button>
            <x-ui.button variant="secondary" size="sm" :href="route('management.suppliers.export')" icon="download">
                Ekspor CSV
            </x-ui.button>
            @if (Route::has('management.reports.selector'))
                <x-ui.button variant="primary" size="sm" :href="route('management.reports.selector')" dusk="btn-laporan-audit" icon="assignment">
                    Buka Laporan audit
                </x-ui.button>
            @elseif (Route::has('management.reports.index'))
                <x-ui.button variant="primary" size="sm" :href="route('management.reports.index')" dusk="btn-laporan-audit" icon="assignment">
                    Buka Laporan audit
                </x-ui.button>
            @endif
        </div>
    </section>

    {{-- 2. Integrity Strip (Blockchain Ledger from Harvest) --}}
    <section class="bg-surface border border-border rounded-card px-5 py-3.5 mb-6 flex flex-wrap items-center justify-between gap-3" dusk="integrity-strip">
        <div class="flex flex-wrap items-center gap-3">
            <span class="w-9 h-9 rounded-inner bg-primary-soft text-primary inline-flex items-center justify-center shrink-0" aria-hidden="true">
                <span class="material-symbols-outlined text-[20px]">verified_user</span>
            </span>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <span class="text-label-lg text-deep">Integritas Pencatatan Panen (Ledger Blockchain)</span>
                <span class="text-body-sm text-ink-muted tabular-nums">
                    Terkonfirmasi: <strong class="text-ink">{{ $kpi['blockchain_confirmed'] }}</strong> ·
                    Menunggu: <strong class="text-ink">{{ $kpi['blockchain_pending'] }}</strong> ·
                    Gagal: <strong class="text-ink">{{ $kpi['blockchain_failed'] }}</strong>
                    (Total {{ $kpi['blockchain_total'] }} panen)
                </span>
            </div>
        </div>
        <x-ui.status-chip
            :tone="$kpi['blockchain_failed'] > 0 ? 'warning' : ($kpi['blockchain_total'] === 0 ? 'neutral' : 'success')"
            :icon="$kpi['blockchain_failed'] > 0 ? 'warning' : 'check_circle'"
        >
            {{ $kpi['blockchain_total'] === 0 ? 'Belum ada transaksi' : ($kpi['blockchain_failed'] > 0 ? 'Perlu pengecekan' : 'Terjaga') }}
        </x-ui.status-chip>
    </section>

    {{-- 3. KPI Cards (6-column responsive grid matching Stitch layout) --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        <article class="bg-surface border border-border rounded-card p-5 flex flex-col justify-between gap-3" dusk="card-total-pemasok">
            <div class="flex items-center justify-between gap-2">
                <span class="w-9 h-9 rounded-inner bg-primary-soft text-primary inline-flex items-center justify-center" aria-hidden="true">
                    <span class="material-symbols-outlined text-[20px]">groups</span>
                </span>
                <x-ui.status-chip tone="neutral">Draft {{ $kpi['draft_suppliers'] }}</x-ui.status-chip>
            </div>
            <div>
                <p class="text-headline-lg text-deep tabular-nums m-0" dusk="kpi-total-suppliers">{{ $kpi['total_suppliers'] }}</p>
                <p class="text-body-sm text-ink-muted mt-1 mb-0">Total pemasok</p>
            </div>
        </article>

        <article class="bg-surface border border-border rounded-card p-5 flex flex-col justify-between gap-3" dusk="card-pemasok-aktif">
            <div class="flex items-center justify-between gap-2">
                <span class="w-9 h-9 rounded-inner bg-primary-soft text-primary inline-flex items-center justify-center" aria-hidden="true">
                    <span class="material-symbols-outlined text-[20px]">check_circle</span>
                </span>
                <x-ui.status-chip tone="success">Aktif</x-ui.status-chip>
            </div>
            <div>
                <p class="text-headline-lg text-deep tabular-nums m-0" dusk="kpi-active-suppliers">{{ $kpi['active_suppliers'] }}</p>
                <p class="text-body-sm text-ink-muted mt-1 mb-0">Pemasok aktif</p>
                <p class="text-label-md text-ink-muted font-normal mt-0.5 mb-0 tabular-nums">Beroperasi penuh: {{ $kpi['operable_suppliers'] }}</p>
            </div>
        </article>

        <article class="bg-surface border border-border rounded-card p-5 flex flex-col justify-between gap-3" dusk="card-pemasok-nonaktif">
            <div class="flex items-center justify-between gap-2">
                <span class="w-9 h-9 rounded-inner bg-status-danger-bg text-status-danger inline-flex items-center justify-center" aria-hidden="true">
                    <span class="material-symbols-outlined text-[20px]">pause_circle</span>
                </span>
                <x-ui.status-chip tone="danger">Nonaktif</x-ui.status-chip>
            </div>
            <div>
                <p class="text-headline-lg text-deep tabular-nums m-0" dusk="kpi-inactive-suppliers">{{ $kpi['inactive_suppliers'] }}</p>
                <p class="text-body-sm text-ink-muted mt-1 mb-0">Pemasok nonaktif</p>
                <p class="text-label-md text-ink-muted font-normal mt-0.5 mb-0">Perlu tindak lanjut</p>
            </div>
        </article>

        <article class="bg-surface border border-border rounded-card p-5 flex flex-col justify-between gap-3" dusk="card-total-lahan">
            <div class="flex items-center justify-between gap-2">
                <span class="w-9 h-9 rounded-inner bg-primary-soft text-primary inline-flex items-center justify-center" aria-hidden="true">
                    <span class="material-symbols-outlined text-[20px]">landscape</span>
                </span>
                <x-ui.status-chip tone="success">{{ $kpi['mapped_percentage'] }}% Peta</x-ui.status-chip>
            </div>
            <div>
                @php $luasId = rtrim(rtrim(number_format((float) $kpi['total_luas_ha'], 2, ',', '.'), '0'), ','); @endphp
                <p class="text-headline-lg text-deep tabular-nums m-0" dusk="kpi-total-luas">{{ $luasId }} ha</p>
                <p class="text-body-sm text-ink-muted mt-1 mb-0">Total lahan</p>
                <p class="text-label-md text-ink-muted font-normal mt-0.5 mb-0 tabular-nums">{{ $kpi['total_lahan'] }} lahan terdaftar</p>
            </div>
        </article>

        <article class="bg-surface border border-border rounded-card p-5 flex flex-col justify-between gap-3" dusk="card-dokumen-menunggu">
            <div class="flex items-center justify-between gap-2">
                <span class="w-9 h-9 rounded-inner bg-status-warning-bg text-status-warning inline-flex items-center justify-center" aria-hidden="true">
                    <span class="material-symbols-outlined text-[20px]">pending_actions</span>
                </span>
                <x-ui.status-chip tone="warning">Menunggu</x-ui.status-chip>
            </div>
            <div>
                <p class="text-headline-lg text-deep tabular-nums m-0" dusk="kpi-pending-docs">{{ $kpi['pending_docs'] }}</p>
                <p class="text-body-sm text-ink-muted mt-1 mb-0">Dokumen menunggu</p>
                <p class="text-label-md text-ink-muted font-normal mt-0.5 mb-0 tabular-nums">Total {{ $kpi['total_docs'] }} dokumen</p>
            </div>
        </article>

        <article class="bg-surface border border-border rounded-card p-5 flex flex-col justify-between gap-3" dusk="card-dokumen-expired">
            <div class="flex items-center justify-between gap-2">
                <span class="w-9 h-9 rounded-inner bg-status-danger-bg text-status-danger inline-flex items-center justify-center" aria-hidden="true">
                    <span class="material-symbols-outlined text-[20px]">event_busy</span>
                </span>
                <x-ui.status-chip :tone="$kpi['expiring_soon_docs'] > 0 ? 'danger' : 'success'">Segera</x-ui.status-chip>
            </div>
            <div>
                <p class="text-headline-lg text-deep tabular-nums m-0" dusk="kpi-expiring-docs">{{ $kpi['expiring_soon_docs'] }}</p>
                <p class="text-body-sm text-ink-muted mt-1 mb-0">Kedaluwarsa (90 hari)</p>
                <p class="text-label-md text-ink-muted font-normal mt-0.5 mb-0">Dokumen disetujui segera habis</p>
            </div>
        </article>
    </section>

    {{-- 4. Charts Grid (Chart.js using shared SIPS_CHART_THEME) --}}
    <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 mb-6">
        {{-- Chart 1: Kategori Skor Sustainability --}}
        <article class="bg-surface border border-border rounded-card p-5 sm:p-6 flex flex-col justify-between gap-4" dusk="chart-sustainability">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-headline-sm text-deep m-0">Kategori skor sustainability</h2>
                <x-ui.status-chip tone="neutral">{{ $kpi['total_assessments'] }} penilaian</x-ui.status-chip>
            </div>
            <div class="relative h-[200px] w-full">
                <canvas id="sustainabilityScoreChart" aria-label="Kategori skor sustainability"></canvas>
            </div>
            <div class="flex items-center justify-between text-label-md tabular-nums pt-3 border-t border-border">
                <span class="inline-flex items-center gap-1.5 text-status-success">
                    <span class="w-2.5 h-2.5 rounded-full bg-status-success"></span>
                    Hijau {{ $charts['assessment_levels']['data'][0] ?? 0 }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-status-warning">
                    <span class="w-2.5 h-2.5 rounded-full bg-status-warning"></span>
                    Kuning {{ $charts['assessment_levels']['data'][1] ?? 0 }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-status-danger">
                    <span class="w-2.5 h-2.5 rounded-full bg-status-danger"></span>
                    Merah {{ $charts['assessment_levels']['data'][2] ?? 0 }}
                </span>
            </div>
        </article>

        {{-- Chart 2: Status Dokumen Legalitas --}}
        @php
            $totDocs = $kpi['total_docs'];
            $appDocs = $kpi['approved_docs'];
            $penDocs = $kpi['pending_docs'];
            $rejDocs = $kpi['rejected_docs'];
            $verifiedPct = $totDocs > 0 ? round(($appDocs / $totDocs) * 100, 1) : 0;
        @endphp
        <article class="bg-surface border border-border rounded-card p-5 sm:p-6 flex flex-col justify-between gap-4" dusk="chart-documents">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-headline-sm text-deep m-0">Status dokumen legalitas</h2>
                <x-ui.status-chip tone="success">{{ rtrim(rtrim(number_format((float) $verifiedPct, 1, ',', '.'), '0'), ',') }}% terverifikasi</x-ui.status-chip>
            </div>
            <div class="relative h-[200px] w-full">
                <canvas id="documentStatusChart" aria-label="Status dokumen legalitas"></canvas>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-1 text-body-sm text-ink-muted tabular-nums pt-3 border-t border-border">
                <span>Total {{ $totDocs }} dokumen</span>
                <span>Disetujui {{ $appDocs }} · Menunggu {{ $penDocs }} · Ditolak {{ $rejDocs }}</span>
            </div>
        </article>

        {{-- Chart 3: Volume TBS 6 Bulan Terakhir --}}
        <article class="bg-surface border border-border rounded-card p-5 sm:p-6 flex flex-col justify-between gap-4" dusk="chart-volume-tbs">
            @php $harvestTonId = rtrim(rtrim(number_format((float) $kpi['total_harvest_ton'], 2, ',', '.'), '0'), ','); @endphp
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-headline-sm text-deep m-0">Volume TBS 6 bulan terakhir</h2>
                <x-ui.status-chip tone="success">{{ $harvestTonId }} ton</x-ui.status-chip>
            </div>
            <div class="relative h-[200px] w-full">
                <canvas id="harvestVolumeChart" aria-label="Volume TBS 6 bulan terakhir"></canvas>
            </div>
            <div class="flex items-center justify-between text-body-sm text-ink-muted tabular-nums pt-3 border-t border-border">
                <span>Sumber: pencatatan hasil panen</span>
                <span class="font-semibold text-ink">{{ $harvestTonId }} ton total</span>
            </div>
        </article>

        {{-- Chart 4: Sebaran Pemasok per Kabupaten --}}
        <article class="bg-surface border border-border rounded-card p-5 sm:p-6 flex flex-col justify-between gap-4" dusk="chart-regency">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-headline-sm text-deep m-0">Sebaran pemasok per kabupaten</h2>
                <x-ui.status-chip tone="neutral">Top 7 wilayah</x-ui.status-chip>
            </div>
            @if (empty($charts['suppliers_by_regency']['labels']))
                <div class="flex items-center justify-center h-[200px] text-body-sm text-ink-muted">
                    Belum ada data kabupaten
                </div>
            @else
                <div class="relative h-[200px] w-full">
                    <canvas id="regencyDistributionChart" aria-label="Sebaran pemasok per kabupaten"></canvas>
                </div>
            @endif
            <div class="text-body-sm text-ink-muted pt-3 border-t border-border">
                Sebaran berdasarkan wilayah administratif pemasok
            </div>
        </article>

        {{-- Chart 5: Lahan Terpetakan --}}
        <article class="bg-surface border border-border rounded-card p-5 sm:p-6 flex flex-col justify-between gap-4" dusk="chart-mapped-lahan">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-headline-sm text-deep m-0">Lahan terpetakan</h2>
                <x-ui.status-chip tone="success">{{ $kpi['mapped_percentage'] }}%</x-ui.status-chip>
            </div>
            <div class="relative h-[200px] w-full">
                <canvas id="mappedLahanChart" aria-label="Lahan terpetakan"></canvas>
            </div>
            <div class="text-body-sm text-ink-muted text-center tabular-nums pt-3 border-t border-border">
                {{ $kpi['mapped_lahan'] }} dari {{ $kpi['total_lahan'] }} lahan memiliki batas terverifikasi
            </div>
        </article>

        {{-- Chart 6: Ketertelusuran TBS --}}
        <article class="bg-surface border border-border rounded-card p-5 sm:p-6 flex flex-col justify-between gap-4" dusk="chart-traceability">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-headline-sm text-deep m-0">Ketertelusuran TBS</h2>
                <x-ui.status-chip tone="success">{{ $kpi['traceability_percentage'] }}%</x-ui.status-chip>
            </div>
            <div class="relative h-[200px] w-full">
                <canvas id="traceabilityStagesChart" aria-label="Ketertelusuran TBS"></canvas>
            </div>
            <div class="text-body-sm text-ink-muted tabular-nums pt-3 border-t border-border">
                {{ $kpi['verified_batches'] }} dari {{ $kpi['total_batches'] }} batch terlacak penuh sampai mill
            </div>
        </article>
    </section>

    {{-- 5. Dokumen Akan Kedaluwarsa --}}
    <x-ui.card title="Dokumen akan kedaluwarsa (90 hari ke depan)" class="mb-6" dusk="card-expiring-documents">
        <x-slot:actions>
            <x-ui.status-chip :tone="$kpi['expiring_soon_docs'] > 0 ? 'warning' : 'success'">
                {{ $kpi['expiring_soon_docs'] }} dokumen
            </x-ui.status-chip>
        </x-slot:actions>

        @if ($tables['expiring_documents']->isEmpty())
            <p class="text-body-md text-ink-muted m-0">Tidak ada dokumen disetujui yang akan kedaluwarsa dalam 90 hari ke depan.</p>
        @else
            <div class="divide-y divide-border">
                @foreach ($tables['expiring_documents'] as $doc)
                    @php
                        $docSupplier = $doc->lahan?->supplier ?? $doc->plot?->supplier;
                        $landName = $doc->lahan?->nama_kebun ?? $doc->plot?->name ?? 'Lahan tidak tersedia';
                    @endphp
                    <div class="py-3 first:pt-0 last:pb-0 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-label-lg text-ink m-0">{{ strtoupper($doc->type) }} — {{ $docSupplier?->name ?? 'Pemasok tidak tersedia' }}</p>
                            <p class="text-body-sm text-ink-muted mt-0.5 mb-0">{{ $landName }} · Berlaku hingga {{ $doc->expires_at?->format('d/m/Y') }}</p>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <x-ui.status-chip tone="warning">
                                {{ max(0, (int) today()->diffInDays($doc->expires_at, false)) }} hari
                            </x-ui.status-chip>
                            @if ($docSupplier)
                                <a href="{{ route('management.suppliers.show', $docSupplier) }}" class="text-label-md text-primary hover:text-primary-hover hover:underline">
                                    Lihat detail
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    {{-- 6. Ranking & Daftar Pemasok Berisiko --}}
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Pemasok Terbaik --}}
        <x-ui.card title="Pemasok terbaik" class="flex flex-col justify-between" dusk="card-top-suppliers">
            <x-slot:actions>
                <x-ui.status-chip tone="success">Skor tertinggi</x-ui.status-chip>
            </x-slot:actions>

            <div class="divide-y divide-border">
                @forelse ($tables['top_suppliers'] as $supplier)
                    @php
                        $assessment = $supplier->latestSelfAssessment;
                        $scoreText = $assessment
                            ? rtrim(rtrim(number_format((float) $assessment->percentage, 2, ',', '.'), '0'), ',') . '%'
                            : null;
                    @endphp
                    <div class="py-3 first:pt-0 last:pb-0 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-label-lg text-ink m-0 truncate">{{ $supplier->name }}</p>
                            <p class="text-body-sm text-ink-muted mt-0.5 mb-0">{{ $supplier->regency ?: 'Wilayah belum diisi' }}</p>
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0">
                            @if ($scoreText !== null)
                                <span class="text-label-lg text-deep tabular-nums">{{ $scoreText }}</span>
                                <x-ui.status-chip :status="$assessment->level" />
                            @else
                                <x-ui.status-chip status="belum_dinilai" />
                            @endif
                            <a href="{{ route('management.suppliers.show', $supplier) }}" dusk="detail-top-{{ $supplier->id }}"
                               class="text-label-md text-primary hover:text-primary-hover hover:underline">
                                Lihat detail
                            </a>
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state icon="groups" title="Belum ada data pemasok aktif" />
                @endforelse
            </div>

            <div class="pt-4 mt-4 border-t border-border">
                <a href="{{ route('management.suppliers.index') }}" class="inline-flex items-center gap-1 text-label-md text-primary hover:text-primary-hover hover:underline">
                    <span>Lihat semua pemasok</span>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                </a>
            </div>
        </x-ui.card>

        {{-- Pemasok Perlu Perhatian --}}
        <x-ui.card title="Pemasok perlu perhatian" class="flex flex-col justify-between" dusk="card-attention-suppliers">
            <x-slot:actions>
                <x-ui.status-chip tone="danger">Prioritas</x-ui.status-chip>
            </x-slot:actions>

            <div class="divide-y divide-border">
                @forelse ($tables['attention_suppliers'] as $supplier)
                    <div class="py-3 first:pt-0 last:pb-0 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-label-lg text-ink m-0 truncate">{{ $supplier->name }}</p>
                            <p class="text-body-sm text-ink-muted mt-0.5 mb-0">
                                {{ $supplier->regency ?: 'Wilayah belum diisi' }} · {{ $supplier->attention_reason ?? 'Perlu peninjauan' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0">
                            @if ($supplier->status === \App\Models\Supplier::STATUS_INACTIVE)
                                <x-ui.status-chip tone="danger">Merah</x-ui.status-chip>
                            @else
                                <x-ui.status-chip tone="warning">Kuning</x-ui.status-chip>
                            @endif
                            <a href="{{ route('management.suppliers.show', $supplier) }}" dusk="detail-attention-{{ $supplier->id }}"
                               class="text-label-md text-primary hover:text-primary-hover hover:underline">
                                Lihat detail
                            </a>
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state icon="verified" title="Semua pemasok memenuhi syarat dan aktif" />
                @endforelse
            </div>

            <div class="pt-4 mt-4 border-t border-border">
                <a href="{{ route('management.suppliers.index', ['status' => 'inactive']) }}" class="inline-flex items-center gap-1 text-label-md text-primary hover:text-primary-hover hover:underline">
                    <span>Lihat semua pemasok</span>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
                </a>
            </div>
        </x-ui.card>
    </section>

    @push('scripts')
    <script>
        function setPeriod(period) {
            document.getElementById('filter-period-input').value = period;
            document.getElementById('dashboard-filter-form').submit();
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.Chart === 'undefined') {
                return;
            }

            const theme = window.SIPS_CHART_THEME || {
                palette: ['#1F7A4F', '#5DB07A', '#12382A', '#A8670A', '#B83232', '#5D7066'],
                status: { success: '#1F7A4F', warning: '#A8670A', danger: '#B83232', neutral: '#5D7066', track: '#DFE7E2' },
                colors: { primary: '#1F7A4F', primarySoft: 'rgba(31, 122, 79, 0.12)', deep: '#12382A', leaf: '#5DB07A', border: '#DFE7E2', muted: '#5D7066' }
            };

            const chartData = @json($charts);
            const kpiData = @json($kpi);

            const commonOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, color: theme.colors.muted, font: { size: 12 } }
                    }
                }
            };

            const sustainabilityEl = document.getElementById('sustainabilityScoreChart');
            if (sustainabilityEl) {
                new window.Chart(sustainabilityEl, {
                    type: 'doughnut',
                    data: {
                        labels: chartData.assessment_levels.labels,
                        datasets: [{
                            data: chartData.assessment_levels.data,
                            backgroundColor: [theme.status.success, theme.status.warning, theme.status.danger],
                            borderWidth: 0
                        }]
                    },
                    options: { ...commonOptions, cutout: '65%' }
                });
            }

            const docEl = document.getElementById('documentStatusChart');
            if (docEl) {
                new window.Chart(docEl, {
                    type: 'bar',
                    data: {
                        labels: chartData.document_status.labels,
                        datasets: [{
                            label: 'Dokumen',
                            data: chartData.document_status.data,
                            backgroundColor: [theme.status.success, theme.status.warning, theme.status.danger],
                            borderRadius: 6
                        }]
                    },
                    options: {
                        ...commonOptions,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: theme.colors.border } }
                        }
                    }
                });
            }

            const harvestEl = document.getElementById('harvestVolumeChart');
            if (harvestEl) {
                new window.Chart(harvestEl, {
                    type: 'line',
                    data: {
                        labels: chartData.harvest_volume.labels,
                        datasets: [{
                            label: 'Volume (ton)',
                            data: chartData.harvest_volume.data,
                            borderColor: theme.colors.primary,
                            backgroundColor: theme.colors.primarySoft,
                            pointBackgroundColor: theme.colors.primary,
                            fill: true,
                            tension: 0.35
                        }]
                    },
                    options: {
                        ...commonOptions,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, grid: { color: theme.colors.border } }
                        }
                    }
                });
            }

            const regencyEl = document.getElementById('regencyDistributionChart');
            if (regencyEl) {
                new window.Chart(regencyEl, {
                    type: 'bar',
                    data: {
                        labels: chartData.suppliers_by_regency.labels,
                        datasets: [{
                            label: 'Pemasok',
                            data: chartData.suppliers_by_regency.data,
                            backgroundColor: theme.colors.primary,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        ...commonOptions,
                        indexAxis: 'y',
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: theme.colors.border } },
                            y: { grid: { display: false } }
                        }
                    }
                });
            }

            const mappedEl = document.getElementById('mappedLahanChart');
            if (mappedEl) {
                const unmapped = Math.max(0, (kpiData.total_lahan || 0) - (kpiData.mapped_lahan || 0));
                new window.Chart(mappedEl, {
                    type: 'doughnut',
                    data: {
                        labels: ['Terpetakan', 'Belum dipetakan'],
                        datasets: [{
                            data: [kpiData.mapped_lahan || 0, unmapped],
                            backgroundColor: [theme.colors.primary, theme.status.track],
                            borderWidth: 0
                        }]
                    },
                    options: { ...commonOptions, cutout: '68%' }
                });
            }

            const traceEl = document.getElementById('traceabilityStagesChart');
            if (traceEl) {
                const stages = chartData.traceability_stages || {};
                new window.Chart(traceEl, {
                    type: 'bar',
                    data: {
                        labels: ['Dipanen', 'Perjalanan', 'Tiba Mill', 'Terverifikasi'],
                        datasets: [{
                            label: 'Batch',
                            data: [
                                stages.dipanen || 0,
                                stages.dalam_perjalanan || 0,
                                stages.tiba_di_mill || 0,
                                stages.terverifikasi || 0
                            ],
                            backgroundColor: [theme.palette[5], theme.palette[2], theme.palette[3], theme.palette[0]],
                            borderRadius: 6
                        }]
                    },
                    options: {
                        ...commonOptions,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: theme.colors.border } }
                        }
                    }
                });
            }
        });
    </script>
    @endpush
</x-app-layout>

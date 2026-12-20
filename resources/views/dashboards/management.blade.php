<x-app-layout title="Dashboard Management">
    @push('styles')
    <style>
        .mgmt-filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.9rem 1.1rem;
            background: #f7fbf8;
            border: 1px solid var(--sips-border);
            border-radius: 1.1rem;
            margin-bottom: 1.25rem;
        }
        .mgmt-period-group {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            background: #ebf5ee;
            padding: 0.25rem;
            border-radius: 0.75rem;
        }
        .mgmt-period-btn {
            border: 0;
            background: transparent;
            color: var(--sips-muted);
            font-size: 0.82rem;
            font-weight: 600;
            padding: 0.4rem 0.75rem;
            border-radius: 0.55rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .mgmt-period-btn:hover { color: var(--sips-text); }
        .mgmt-period-btn.is-active {
            background: var(--sips-primary);
            color: #fff;
            box-shadow: 0 2px 6px rgba(0, 96, 58, 0.2);
        }
        .mgmt-select {
            border: 1px solid var(--sips-border);
            background: #fff;
            color: var(--sips-text);
            border-radius: 0.7rem;
            padding: 0.45rem 0.8rem;
            font-size: 0.82rem;
            font-weight: 600;
        }
        .mgmt-integrity-strip {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.85rem 1.1rem;
            border-radius: 1rem;
            border: 1px solid var(--sips-border);
            background: linear-gradient(90deg, #f3fbf6 0%, #ffffff 100%);
            margin-bottom: 1.25rem;
        }
        .mgmt-charts-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.15rem;
            margin-bottom: 1.35rem;
        }
        .mgmt-chart-box {
            position: relative;
            height: 200px;
            width: 100%;
        }
        .mgmt-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.2rem 0.65rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .mgmt-badge-green { background: var(--sips-success); color: var(--sips-success-text); }
        .mgmt-badge-amber { background: var(--sips-warning); color: var(--sips-warning-text); }
        .mgmt-badge-red { background: var(--sips-error); color: var(--sips-error-text); }
        .mgmt-badge-neutral { background: #eef2f0; color: #475c53; }
        @media (max-width: 1024px) {
            .mgmt-charts-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 640px) {
            .mgmt-charts-grid { grid-template-columns: 1fr; }
        }
    </style>
    @endpush

    <div class="dashboard-header">
        <div>
            <p class="eyebrow">Portal Management</p>
            <h1 class="dashboard-title" dusk="dashboard-title">Dashboard Management</h1>
            <p class="stat-meta" style="margin-top:0.35rem;">
                Pantau performa pemasok, kepatuhan legalitas, ketertelusuran TBS, dan risiko rantai pasok.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="status-badge">Role: Management</span>
        </div>
        <span class="status-badge">Online</span>
    </div>

    {{-- 1. Filter Row & Quick Links --}}
    <section class="mgmt-filter-bar">
        <form method="GET" action="{{ route('management.dashboard') }}" class="flex flex-wrap items-center gap-3" id="dashboard-filter-form" dusk="filter-form">
            @php
                $currentPeriod = $filters['period'] ?? 'all';
                $currentType = $filters['type'] ?? 'all';
            @endphp
            <div class="mgmt-period-group" id="period-selector">
                @foreach (['all' => 'Semua', '7d' => '7 hari', '30d' => '30 hari', '90d' => '90 hari', 'this_year' => 'Tahun ini'] as $periodKey => $periodLabel)
                    <button type="button"
                            dusk="period-{{ $periodKey }}"
                            onclick="setPeriod('{{ $periodKey }}')"
                            class="mgmt-period-btn {{ $currentPeriod === $periodKey ? 'is-active' : '' }}">
                        {{ $periodLabel }}
                    </button>
                @endforeach
                <input type="hidden" name="period" id="filter-period-input" value="{{ $currentPeriod }}">
            </div>

            <select name="type" id="supplier-type-filter" aria-label="Tipe pemasok" dusk="filter-type"
                    onchange="document.getElementById('dashboard-filter-form').submit()"
                    class="mgmt-select">
                <option value="all" @selected($currentType === 'all')>Tipe pemasok: Semua tipe</option>
                <option value="mandiri" @selected($currentType === 'mandiri')>Tipe pemasok: Mandiri</option>
                <option value="plasma" @selected($currentType === 'plasma')>Tipe pemasok: Plasma</option>
                <option value="perusahaan" @selected($currentType === 'perusahaan')>Tipe pemasok: Perusahaan</option>
            </select>

            @if ($currentPeriod !== 'all' || $currentType !== 'all')
                <a href="{{ route('management.dashboard') }}" dusk="filter-reset"
                   class="text-xs font-bold text-emerald-800 hover:underline px-2 py-1">
                    Reset filter
                </a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('management.suppliers.index') }}" class="pill-link" style="background:#f1faf5; color:var(--sips-primary); border:1px solid var(--sips-border);">
                Data Pemasok
            </a>
            <a href="{{ route('management.suppliers.export') }}" class="pill-link" style="background:#f1faf5; color:var(--sips-primary); border:1px solid var(--sips-border);">
                Ekspor CSV
            </a>
            @if (Route::has('management.reports.index'))
                <a href="{{ route('management.reports.index') }}" dusk="btn-laporan-audit" class="pill-link">
                    Buka Laporan audit
                </a>
            @endif
        </div>
    </section>

    {{-- 2. Integrity Strip (Blockchain Ledger from Harvest) --}}
    <section class="mgmt-integrity-strip" dusk="integrity-strip">
        <div class="flex flex-wrap items-center gap-3">
            <span class="mgmt-badge mgmt-badge-green">Ledger Blockchain</span>
            <span class="text-sm font-bold text-emerald-950">Integritas Pencatatan Panen</span>
            <span class="text-xs text-emerald-900/80">
                Terkonfirmasi: <strong>{{ $kpi['blockchain_confirmed'] }}</strong> ·
                Menunggu: <strong>{{ $kpi['blockchain_pending'] }}</strong> ·
                Gagal: <strong>{{ $kpi['blockchain_failed'] }}</strong>
                (Total {{ $kpi['blockchain_total'] }} panen)
            </span>
        </div>
        <span class="mgmt-badge {{ $kpi['blockchain_failed'] > 0 ? 'mgmt-badge-amber' : 'mgmt-badge-green' }}">
            {{ $kpi['blockchain_total'] === 0 ? 'Belum ada transaksi' : ($kpi['blockchain_failed'] > 0 ? 'Perlu pengecekan' : 'Terjaga') }}
        </span>
    </section>

    {{-- 3. KPI Cards --}}
    <section class="stats-grid">
        <article class="stat-card" dusk="card-total-pemasok">
            <p class="stat-label">Total pemasok</p>
            <p class="stat-value" dusk="kpi-total-suppliers">{{ $kpi['total_suppliers'] }}</p>
            <div class="stat-meta">Draft: {{ $kpi['draft_suppliers'] }} pemasok</div>
        </article>

        <article class="stat-card" dusk="card-pemasok-aktif">
            <p class="stat-label">Pemasok aktif</p>
            <p class="stat-value" dusk="kpi-active-suppliers">{{ $kpi['active_suppliers'] }}</p>
            <div class="stat-meta">Beroperasi penuh: {{ $kpi['operable_suppliers'] }}</div>
        </article>

        <article class="stat-card" dusk="card-pemasok-nonaktif">
            <p class="stat-label">Pemasok nonaktif</p>
            <p class="stat-value" dusk="kpi-inactive-suppliers">{{ $kpi['inactive_suppliers'] }}</p>
            <div class="stat-meta">Perlu tindak lanjut</div>
        </article>

        <article class="stat-card" dusk="card-total-lahan">
            <p class="stat-label">Total lahan</p>
            <p class="stat-value" dusk="kpi-total-luas">{{ $kpi['total_luas_ha'] }} ha</p>
            <div class="stat-meta">{{ $kpi['total_lahan'] }} lahan terdaftar ({{ $kpi['mapped_percentage'] }}% terpetakan)</div>
        </article>

        <article class="stat-card" dusk="card-dokumen-menunggu">
            <p class="stat-label">Dokumen menunggu</p>
            <p class="stat-value" dusk="kpi-pending-docs">{{ $kpi['pending_docs'] }}</p>
            <div class="stat-meta">Total {{ $kpi['total_docs'] }} dokumen</div>
        </article>

        <article class="stat-card" dusk="card-dokumen-expired">
            <p class="stat-label">Kedaluwarsa (90 hari)</p>
            <p class="stat-value" dusk="kpi-expiring-docs">{{ $kpi['expiring_soon_docs'] }}</p>
            <div class="stat-meta">Dokumen disetujui segera habis</div>
        </article>
    </section>

    {{-- 4. Charts Grid (Chart.js) --}}
    <section class="mgmt-charts-grid">
        {{-- Chart 1: Kategori Skor Sustainability --}}
        <article class="action-card flex flex-col justify-between gap-3" dusk="chart-sustainability">
            <div class="flex items-center justify-between gap-2">
                <h2 class="card-title" style="margin:0;">Kategori skor sustainability</h2>
                <span class="mgmt-badge mgmt-badge-neutral">{{ $kpi['total_assessments'] }} penilaian</span>
            </div>
            <div class="mgmt-chart-box">
                <canvas id="sustainabilityScoreChart" aria-label="Kategori skor sustainability"></canvas>
            </div>
            <div class="flex items-center justify-between text-xs pt-2 border-t border-emerald-100">
                <span class="text-emerald-800 font-semibold">Hijau {{ $charts['assessment_levels']['data'][0] ?? 0 }}</span>
                <span class="text-amber-700 font-semibold">Kuning {{ $charts['assessment_levels']['data'][1] ?? 0 }}</span>
                <span class="text-red-700 font-semibold">Merah {{ $charts['assessment_levels']['data'][2] ?? 0 }}</span>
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
        <article class="action-card flex flex-col justify-between gap-3" dusk="chart-documents">
            <div class="flex items-center justify-between gap-2">
                <h2 class="card-title" style="margin:0;">Status dokumen legalitas</h2>
                <span class="mgmt-badge mgmt-badge-green">{{ $verifiedPct }}% terverifikasi</span>
            </div>
            <div class="mgmt-chart-box">
                <canvas id="documentStatusChart" aria-label="Status dokumen legalitas"></canvas>
            </div>
            <div class="flex items-center justify-between text-xs text-emerald-900/75 pt-2 border-t border-emerald-100">
                <span>Total {{ $totDocs }} dokumen</span>
                <span>Disetujui {{ $appDocs }} · Menunggu {{ $penDocs }} · Ditolak {{ $rejDocs }}</span>
            </div>
        </article>

        {{-- Chart 3: Volume TBS 6 Bulan Terakhir --}}
        <article class="action-card flex flex-col justify-between gap-3" dusk="chart-volume-tbs">
            <div class="flex items-center justify-between gap-2">
                <h2 class="card-title" style="margin:0;">Volume TBS 6 bulan terakhir</h2>
                <span class="mgmt-badge mgmt-badge-green">{{ $kpi['total_harvest_ton'] }} ton</span>
            </div>
            <div class="mgmt-chart-box">
                <canvas id="harvestVolumeChart" aria-label="Volume TBS 6 bulan terakhir"></canvas>
            </div>
            <div class="flex items-center justify-between text-xs text-emerald-900/75 pt-2 border-t border-emerald-100">
                <span>Sumber: pencatatan hasil panen</span>
                <span>{{ $kpi['total_harvest_ton'] }} ton total</span>
            </div>
        </article>

        {{-- Chart 4: Sebaran Pemasok per Kabupaten --}}
        <article class="action-card flex flex-col justify-between gap-3" dusk="chart-regency">
            <div class="flex items-center justify-between gap-2">
                <h2 class="card-title" style="margin:0;">Sebaran pemasok per kabupaten</h2>
                <span class="mgmt-badge mgmt-badge-neutral">Top 7 wilayah</span>
            </div>
            @if (empty($charts['suppliers_by_regency']['labels']))
                <div class="flex items-center justify-center h-[200px] text-sm text-emerald-900/60">
                    Belum ada data kabupaten
                </div>
            @else
                <div class="mgmt-chart-box">
                    <canvas id="regencyDistributionChart" aria-label="Sebaran pemasok per kabupaten"></canvas>
                </div>
            @endif
            <div class="text-xs text-emerald-900/75 pt-2 border-t border-emerald-100">
                Sebaran berdasarkan wilayah administratif pemasok
            </div>
        </article>

        {{-- Chart 5: Lahan Terpetakan --}}
        <article class="action-card flex flex-col justify-between gap-3" dusk="chart-mapped-lahan">
            <div class="flex items-center justify-between gap-2">
                <h2 class="card-title" style="margin:0;">Lahan terpetakan</h2>
                <span class="mgmt-badge mgmt-badge-green">{{ $kpi['mapped_percentage'] }}%</span>
            </div>
            <div class="mgmt-chart-box">
                <canvas id="mappedLahanChart" aria-label="Lahan terpetakan"></canvas>
            </div>
            <div class="text-xs text-emerald-900/75 text-center pt-2 border-t border-emerald-100">
                {{ $kpi['mapped_lahan'] }} dari {{ $kpi['total_lahan'] }} lahan memiliki batas terverifikasi
            </div>
        </article>

        {{-- Chart 6: Ketertelusuran TBS --}}
        <article class="action-card flex flex-col justify-between gap-3" dusk="chart-traceability">
            <div class="flex items-center justify-between gap-2">
                <h2 class="card-title" style="margin:0;">Ketertelusuran TBS</h2>
                <span class="mgmt-badge mgmt-badge-green">{{ $kpi['traceability_percentage'] }}%</span>
            </div>
            <div class="mgmt-chart-box">
                <canvas id="traceabilityStagesChart" aria-label="Ketertelusuran TBS"></canvas>
            </div>
            <div class="text-xs text-emerald-900/75 pt-2 border-t border-emerald-100">
                {{ $kpi['verified_batches'] }} dari {{ $kpi['total_batches'] }} batch terlacak penuh sampai mill
            </div>
        </article>
    </section>

    {{-- 5. Dokumen Akan Kedaluwarsa --}}
    <section class="action-card mb-5" dusk="card-expiring-documents">
        <div class="flex items-center justify-between gap-2 mb-3">
            <h2 class="card-title" style="margin:0;">Dokumen akan kedaluwarsa (90 hari ke depan)</h2>
            <span class="mgmt-badge {{ $kpi['expiring_soon_docs'] > 0 ? 'mgmt-badge-amber' : 'mgmt-badge-green' }}">
                {{ $kpi['expiring_soon_docs'] }} dokumen
            </span>
        </div>
        @if ($tables['expiring_documents']->isEmpty())
            <p class="text-sm text-emerald-900/65 m-0">Tidak ada dokumen disetujui yang akan kedaluwarsa dalam 90 hari ke depan.</p>
        @else
            <div class="action-list">
                @foreach ($tables['expiring_documents'] as $doc)
                    @php
                        $docSupplier = $doc->lahan?->supplier ?? $doc->plot?->supplier;
                        $landName = $doc->lahan?->nama_kebun ?? $doc->plot?->name ?? 'Lahan tidak tersedia';
                    @endphp
                    <div class="action-item">
                        <div class="min-w-0">
                            <span class="action-name">{{ strtoupper($doc->type) }} — {{ $docSupplier?->name ?? 'Pemasok tidak tersedia' }}</span>
                            <span class="action-sub">{{ $landName }} · Berlaku hingga {{ $doc->expires_at?->format('d/m/Y') }}</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="mgmt-badge mgmt-badge-amber">
                                {{ max(0, (int) today()->diffInDays($doc->expires_at, false)) }} hari
                            </span>
                            @if ($docSupplier)
                                <a href="{{ route('management.suppliers.show', $docSupplier) }}" class="text-xs font-bold text-emerald-800 hover:underline">
                                    Lihat detail
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- 6. Ranking & Daftar Pemasok Berisiko --}}
    <section class="grid-panels">
        {{-- Pemasok Terbaik --}}
        <article class="action-card flex flex-col justify-between gap-3" dusk="card-top-suppliers">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="card-title" style="margin:0;">Pemasok terbaik</h2>
                    <span class="mgmt-badge mgmt-badge-green">Skor tertinggi</span>
                </div>
                <div class="action-list">
                    @forelse ($tables['top_suppliers'] as $supplier)
                        @php
                            $assessment = $supplier->latestSelfAssessment;
                            $scoreText = $assessment
                                ? rtrim(rtrim(number_format((float) $assessment->percentage, 2, '.', ''), '0'), '.') . '%'
                                : null;
                        @endphp
                        <div class="action-item">
                            <div class="min-w-0">
                                <span class="action-name">{{ $supplier->name }}</span>
                                <span class="action-sub">{{ $supplier->regency ?: 'Wilayah belum diisi' }}</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if ($scoreText !== null)
                                    <span class="text-sm font-bold text-emerald-950">{{ $scoreText }}</span>
                                    <span class="mgmt-badge mgmt-badge-green">{{ $assessment->level }}</span>
                                @else
                                    <span class="mgmt-badge mgmt-badge-neutral">Belum dinilai</span>
                                @endif
                                <a href="{{ route('management.suppliers.show', $supplier) }}" dusk="detail-top-{{ $supplier->id }}"
                                   class="text-xs font-bold text-emerald-800 hover:underline">
                                    Lihat detail
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-emerald-900/65 text-center py-4 m-0">Belum ada data pemasok aktif</p>
                    @endforelse
                </div>
            </div>
            <div class="pt-2 border-t border-emerald-100">
                <a href="{{ route('management.suppliers.index') }}" class="text-xs font-bold text-emerald-800 hover:underline">
                    Lihat semua pemasok &rarr;
                </a>
            </div>
        </article>

        {{-- Pemasok Perlu Perhatian --}}
        <article class="action-card flex flex-col justify-between gap-3" dusk="card-attention-suppliers">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="card-title" style="margin:0;">Pemasok perlu perhatian</h2>
                    <span class="mgmt-badge mgmt-badge-red">Prioritas</span>
                </div>
                <div class="action-list">
                    @forelse ($tables['attention_suppliers'] as $supplier)
                        <div class="action-item">
                            <div class="min-w-0">
                                <span class="action-name">{{ $supplier->name }}</span>
                                <span class="action-sub">
                                    {{ $supplier->regency ?: 'Wilayah belum diisi' }} · {{ $supplier->attention_reason ?? 'Perlu peninjauan' }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if ($supplier->status === \App\Models\Supplier::STATUS_INACTIVE)
                                    <span class="mgmt-badge mgmt-badge-red">Merah</span>
                                @else
                                    <span class="mgmt-badge mgmt-badge-amber">Kuning</span>
                                @endif
                                <a href="{{ route('management.suppliers.show', $supplier) }}" dusk="detail-attention-{{ $supplier->id }}"
                                   class="text-xs font-bold text-emerald-800 hover:underline">
                                    Lihat detail
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-emerald-900/65 text-center py-4 m-0">Semua pemasok memenuhi syarat dan aktif</p>
                    @endforelse
                </div>
            </div>
            <div class="pt-2 border-t border-emerald-100">
                <a href="{{ route('management.suppliers.index', ['status' => 'inactive']) }}" class="text-xs font-bold text-emerald-800 hover:underline">
                    Lihat semua pemasok &rarr;
                </a>
            </div>
        </article>
    </section>

    @push('scripts')
    @vite(['resources/js/app.js'])
    <script>
        function setPeriod(period) {
            document.getElementById('filter-period-input').value = period;
            document.getElementById('dashboard-filter-form').submit();
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.Chart === 'undefined') {
                return;
            }

            const chartData = @json($charts);
            const kpiData = @json($kpi);

            const commonOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { size: 11 } }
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
                            backgroundColor: ['#00603a', '#f59e0b', '#dc2626'],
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
                            backgroundColor: ['#16a34a', '#f59e0b', '#dc2626'],
                            borderRadius: 6
                        }]
                    },
                    options: {
                        ...commonOptions,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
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
                            borderColor: '#00603a',
                            backgroundColor: 'rgba(0, 96, 58, 0.14)',
                            fill: true,
                            tension: 0.35
                        }]
                    },
                    options: {
                        ...commonOptions,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } }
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
                            backgroundColor: '#0b4f35',
                            borderRadius: 6
                        }]
                    },
                    options: {
                        ...commonOptions,
                        indexAxis: 'y',
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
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
                            backgroundColor: ['#00603a', '#e2e8f0'],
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
                            backgroundColor: ['#94a3b8', '#38bdf8', '#f59e0b', '#16a34a'],
                            borderRadius: 6
                        }]
                    },
                    options: {
                        ...commonOptions,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }
        });
    </script>
    @endpush
</x-app-layout>

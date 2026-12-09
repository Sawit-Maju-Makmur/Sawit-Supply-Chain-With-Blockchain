@extends('layouts.app')

@section('title', 'Dashboard Management')
@section('full-width', true)

@push('styles')
<style>
    /* Reset container style from sawit.css for dashboard management */
    main.w-full { max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
</style>
@endpush

@section('content')
<div class="bg-surface font-sans text-body-md text-on-surface min-h-screen pb-space-xl">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-margin pt-space-lg flex flex-col gap-space-lg">

        <!-- Header / Subtitle -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="font-headline-md text-headline-md font-bold text-on-surface tracking-tight" dusk="dashboard-title">
                    Dashboard Management
                </h1>
                <p class="font-body-sm text-body-sm text-on-surface-variant">
                    Pantau performa dan status pemasok untuk mendukung keputusan bisnis.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs text-on-surface-variant bg-surface-container-low px-3 py-1 rounded-full font-medium">
                    Role: Management
                </span>
            </div>
        </div>

        <!-- 1. Filter Row -->
        <section class="bg-surface-container-lowest rounded-xl shadow-xs px-space-lg py-space-md flex flex-wrap items-center justify-between gap-space-md border border-outline-variant/30">
            <form method="GET" action="{{ route('management.dashboard') }}" class="flex flex-wrap items-center gap-space-md w-full lg:w-auto" id="dashboard-filter-form" dusk="filter-form">
                <!-- Period selector -->
                <div class="bg-surface-container-low p-space-xs rounded-lg inline-flex items-center gap-space-xs flex-wrap" id="period-selector">
                    @php
                        $currentPeriod = $filters['period'] ?? 'all';
                    @endphp
                    <button type="button" dusk="period-7d" onclick="setPeriod('7d')"
                        class="period-btn px-space-md py-space-xs rounded-lg font-label-md text-label-md transition-colors {{ $currentPeriod === '7d' ? 'bg-primary-container text-on-primary shadow-xs font-semibold' : 'text-on-surface-variant hover:text-on-surface' }}">
                        7 hari
                    </button>
                    <button type="button" dusk="period-30d" onclick="setPeriod('30d')"
                        class="period-btn px-space-md py-space-xs rounded-lg font-label-md text-label-md transition-colors {{ ($currentPeriod === '30d' || $currentPeriod === 'all') ? 'bg-primary-container text-on-primary shadow-xs font-semibold' : 'text-on-surface-variant hover:text-on-surface' }}">
                        30 hari
                    </button>
                    <button type="button" dusk="period-90d" onclick="setPeriod('90d')"
                        class="period-btn px-space-md py-space-xs rounded-lg font-label-md text-label-md transition-colors {{ $currentPeriod === '90d' ? 'bg-primary-container text-on-primary shadow-xs font-semibold' : 'text-on-surface-variant hover:text-on-surface' }}">
                        90 hari
                    </button>
                    <button type="button" dusk="period-year" onclick="setPeriod('this_year')"
                        class="period-btn px-space-md py-space-xs rounded-lg font-label-md text-label-md transition-colors {{ $currentPeriod === 'this_year' ? 'bg-primary-container text-on-primary shadow-xs font-semibold' : 'text-on-surface-variant hover:text-on-surface' }}">
                        Tahun ini
                    </button>
                    <input type="hidden" name="period" id="filter-period-input" value="{{ $currentPeriod }}">
                </div>

                <!-- Supplier type filter -->
                <div class="relative inline-flex items-center">
                    <select name="type" id="supplier-type-filter" aria-label="Tipe pemasok" dusk="filter-type" onchange="document.getElementById('dashboard-filter-form').submit()"
                        class="appearance-none bg-surface-container-low text-on-surface rounded-lg pl-space-md pr-space-xl py-space-sm font-label-md text-label-md cursor-pointer focus:outline-none border-0 focus:ring-1 focus:ring-primary">
                        <option value="all" @selected(($filters['type'] ?? 'all') === 'all')>Tipe pemasok: Semua tipe</option>
                        <option value="mandiri" @selected(($filters['type'] ?? '') === 'mandiri')>Tipe pemasok: Mandiri</option>
                        <option value="plasma" @selected(($filters['type'] ?? '') === 'plasma')>Tipe pemasok: Plasma</option>
                        <option value="perusahaan" @selected(($filters['type'] ?? '') === 'perusahaan')>Tipe pemasok: Perusahaan</option>
                    </select>
                    <span class="material-symbols-outlined text-[18px] text-on-surface-variant pointer-events-none absolute right-2.5">expand_more</span>
                </div>

                @if(($filters['period'] ?? 'all') !== 'all' || ($filters['type'] ?? 'all') !== 'all')
                    <a href="{{ route('management.dashboard') }}" dusk="filter-reset" class="font-label-md text-label-md text-primary hover:underline px-space-xs py-space-xs">
                        Reset filter
                    </a>
                @endif
            </form>

            @if(Route::has('management.reports.index'))
                <a class="bg-surface-container-lowest text-primary shadow-xs px-space-md py-space-sm rounded-lg font-label-lg text-label-lg inline-flex items-center gap-space-sm hover:bg-surface-container-low transition-colors border border-outline-variant/30"
                   href="{{ route('management.reports.index') }}" dusk="btn-laporan-audit">
                    <span class="material-symbols-outlined text-[18px]">assignment</span>
                    <span>Buka Laporan audit</span>
                </a>
            @endif
        </section>

        <!-- 2. Integrity Strip -->
        <section class="bg-surface-container-lowest rounded-xl shadow-xs px-space-lg py-space-md flex flex-wrap items-center justify-between gap-space-md border border-outline-variant/30" dusk="integrity-strip">
            <div class="flex flex-wrap items-center gap-space-md">
                <div class="w-9 h-9 rounded-lg bg-secondary-container text-primary-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">verified_user</span>
                </div>
                <span class="font-label-lg text-label-lg text-on-surface font-semibold">Integritas ledger blockchain</span>
                <span class="font-mono font-label-md text-label-md text-on-surface-variant bg-surface-container-low px-space-sm py-space-xs rounded-lg">
                    {{ $unavailable['blockchain_ledger'] }}
                </span>
            </div>
            <span class="bg-secondary-container text-primary-container px-space-md py-space-xs rounded-full font-label-md text-label-md inline-flex items-center gap-space-xs">
                <span class="material-symbols-outlined text-[16px]" style="font-variation-settings: 'FILL' 1;">info</span>
                <span>Belum tersedia</span>
            </span>
        </section>

        <!-- 3. KPI Cards -->
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-space-lg">
            <!-- Card 1: Total pemasok -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md hover:shadow-md transition-shadow border border-outline-variant/30" dusk="card-total-pemasok">
                <div class="flex items-center justify-between">
                    <span class="material-symbols-outlined text-[22px] text-primary">groups</span>
                    <span class="font-label-md text-label-md text-primary-container bg-secondary-container px-space-sm py-space-xs rounded-full font-semibold">Total</span>
                </div>
                <div>
                    <p class="font-headline-lg text-headline-lg text-on-surface font-bold" dusk="kpi-total-suppliers">{{ $kpi['total_suppliers'] }}</p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-space-xs">Total pemasok</p>
                </div>
            </article>

            <!-- Card 2: Pemasok aktif -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md hover:shadow-md transition-shadow border border-outline-variant/30" dusk="card-pemasok-aktif">
                <div class="flex items-center justify-between">
                    <span class="material-symbols-outlined text-[22px] text-primary">check_circle</span>
                    <span class="font-label-md text-label-md text-primary-container bg-secondary-container px-space-sm py-space-xs rounded-full font-semibold">Aktif</span>
                </div>
                <div>
                    <p class="font-headline-lg text-headline-lg text-on-surface font-bold" dusk="kpi-active-suppliers">{{ $kpi['active_suppliers'] }}</p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-space-xs">Pemasok aktif</p>
                </div>
            </article>

            <!-- Card 3: Pemasok nonaktif -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md hover:shadow-md transition-shadow border border-outline-variant/30" dusk="card-pemasok-nonaktif">
                <div class="flex items-center justify-between">
                    <span class="material-symbols-outlined text-[22px] text-on-surface-variant">pause_circle</span>
                    <span class="font-label-md text-label-md text-on-surface-variant bg-surface-container-low px-space-sm py-space-xs rounded-full font-semibold">Nonaktif</span>
                </div>
                <div>
                    <p class="font-headline-lg text-headline-lg text-on-surface font-bold" dusk="kpi-inactive-suppliers">{{ $kpi['inactive_suppliers'] }}</p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-space-xs">Pemasok nonaktif</p>
                </div>
            </article>

            <!-- Card 4: Total lahan -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md hover:shadow-md transition-shadow border border-outline-variant/30" dusk="card-total-lahan">
                <div class="flex items-center justify-between">
                    <span class="material-symbols-outlined text-[22px] text-primary">landscape</span>
                    <span class="font-label-md text-label-md text-primary-container bg-secondary-container px-space-sm py-space-xs rounded-full font-semibold">Luas</span>
                </div>
                <div>
                    <p class="font-headline-lg text-headline-lg text-on-surface font-bold" dusk="kpi-total-luas">{{ $kpi['total_luas_ha'] }} ha</p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-space-xs">Total lahan ({{ $kpi['total_lahan'] }} lahan)</p>
                </div>
            </article>

            <!-- Card 5: Dokumen menunggu verifikasi -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md hover:shadow-md transition-shadow border border-outline-variant/30" dusk="card-dokumen-menunggu">
                <div class="flex items-center justify-between">
                    <span class="material-symbols-outlined text-[22px] text-tertiary">pending_actions</span>
                    <span class="font-label-md text-label-md text-on-tertiary-fixed-variant bg-tertiary-fixed px-space-sm py-space-xs rounded-full font-semibold">Menunggu</span>
                </div>
                <div>
                    <p class="font-headline-lg text-headline-lg text-on-surface font-bold" dusk="kpi-pending-docs">{{ $kpi['pending_docs'] }}</p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-space-xs">Dokumen menunggu verifikasi</p>
                </div>
            </article>

            <!-- Card 6: Dokumen hampir kedaluwarsa -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md hover:shadow-md transition-shadow border border-outline-variant/30" dusk="card-dokumen-expired">
                <div class="flex items-center justify-between">
                    <span class="material-symbols-outlined text-[22px] text-error">event_busy</span>
                    <span class="font-label-md text-label-md text-on-error-container bg-error-container px-space-sm py-space-xs rounded-full font-semibold">Segera</span>
                </div>
                <div>
                    <p class="font-headline-lg text-headline-lg text-on-surface font-bold" dusk="kpi-expiring-docs">{{ $kpi['expiring_soon_docs'] }}</p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-space-xs">Dokumen hampir kedaluwarsa, 90 hari</p>
                </div>
            </article>
        </section>

        <!-- 4. Charts (3-column grid on two rows) -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-space-lg">

            <!-- Card 1: Donut chart Skor sustainability -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md border border-outline-variant/30" dusk="chart-sustainability">
                <div class="flex items-center justify-between">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Kategori skor sustainability</h2>
                </div>
                <div class="flex items-center justify-center py-space-sm">
                    <div class="relative w-44 h-44 flex items-center justify-center">
                        @php
                            $totalAss = $kpi['total_assessments'] ?: 0;
                            $highAss = $charts['assessment_levels']['data'][0] ?? 0;
                            $medAss = $charts['assessment_levels']['data'][1] ?? 0;
                            $lowAss = $charts['assessment_levels']['data'][2] ?? 0;

                            $circ = 289;
                            $dashHigh = $totalAss > 0 ? round(($highAss / $totalAss) * $circ, 1) : 0;
                            $dashMed = $totalAss > 0 ? round(($medAss / $totalAss) * $circ, 1) : 0;
                            $dashLow = $totalAss > 0 ? round(($lowAss / $totalAss) * $circ, 1) : 0;
                            $offsetMed = -$dashHigh;
                            $offsetLow = -($dashHigh + $dashMed);
                        @endphp
                        <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120">
                            <circle class="text-surface-container-high" cx="60" cy="60" fill="none" r="46" stroke="currentColor" stroke-width="14"></circle>
                            @if($totalAss > 0)
                                <circle class="text-primary-container" cx="60" cy="60" fill="none" r="46" stroke="currentColor" stroke-dasharray="{{ $dashHigh }} {{ $circ }}" stroke-dashoffset="0" stroke-width="14"></circle>
                                <circle class="text-tertiary" cx="60" cy="60" fill="none" r="46" stroke="currentColor" stroke-dasharray="{{ $dashMed }} {{ $circ }}" stroke-dashoffset="{{ $offsetMed }}" stroke-width="14"></circle>
                                <circle class="text-error" cx="60" cy="60" fill="none" r="46" stroke="currentColor" stroke-dasharray="{{ $dashLow }} {{ $circ }}" stroke-dashoffset="{{ $offsetLow }}" stroke-width="14"></circle>
                            @endif
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span class="font-headline-lg text-headline-lg text-on-surface font-bold">{{ $totalAss }}</span>
                            <span class="font-label-md text-label-md text-on-surface-variant">Pemasok</span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-space-sm pt-space-xs border-t border-outline-variant/20">
                    <div class="flex items-center gap-space-xs">
                        <span class="w-3 h-3 rounded-full bg-primary-container inline-block"></span>
                        <span class="font-label-md text-label-md text-on-surface">Hijau {{ $highAss }}</span>
                    </div>
                    <div class="flex items-center gap-space-xs">
                        <span class="w-3 h-3 rounded-full bg-tertiary inline-block"></span>
                        <span class="font-label-md text-label-md text-on-surface">Kuning {{ $medAss }}</span>
                    </div>
                    <div class="flex items-center gap-space-xs">
                        <span class="w-3 h-3 rounded-full bg-error inline-block"></span>
                        <span class="font-label-md text-label-md text-on-surface">Merah {{ $lowAss }}</span>
                    </div>
                </div>
            </article>

            <!-- Card 2: Bar chart Status dokumen legalitas -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md border border-outline-variant/30" dusk="chart-documents">
                <h2 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Status dokumen legalitas</h2>
                @php
                    $totDocs = $kpi['total_docs'] ?: 0;
                    $appDocs = $kpi['approved_docs'] ?: 0;
                    $penDocs = $kpi['pending_docs'] ?: 0;
                    $rejDocs = $kpi['rejected_docs'] ?: 0;
                    $maxDoc = max($appDocs, $penDocs, $rejDocs, 1);

                    $hApp = $maxDoc > 0 ? round(($appDocs / $maxDoc) * 85) : 10;
                    $hPen = $maxDoc > 0 ? round(($penDocs / $maxDoc) * 85) : 10;
                    $hRej = $maxDoc > 0 ? round(($rejDocs / $maxDoc) * 85) : 10;
                    $verifiedPct = $totDocs > 0 ? round(($appDocs / $totDocs) * 100, 1) : 0;
                @endphp
                <div class="flex items-end justify-around gap-space-lg h-44 pt-space-md px-space-sm">
                    <div class="flex flex-col items-center gap-space-sm flex-1 h-full justify-end">
                        <span class="font-label-md text-label-md text-on-surface font-bold">{{ $appDocs }}</span>
                        <div class="w-full max-w-[56px] bg-primary-container rounded-t-lg transition-all" style="height: {{ max($hApp, 8) }}%;"></div>
                        <span class="font-label-md text-label-md text-on-surface-variant">Disetujui</span>
                    </div>
                    <div class="flex flex-col items-center gap-space-sm flex-1 h-full justify-end">
                        <span class="font-label-md text-label-md text-on-surface font-bold">{{ $penDocs }}</span>
                        <div class="w-full max-w-[56px] bg-tertiary rounded-t-lg transition-all" style="height: {{ max($hPen, 8) }}%;"></div>
                        <span class="font-label-md text-label-md text-on-surface-variant">Menunggu</span>
                    </div>
                    <div class="flex flex-col items-center gap-space-sm flex-1 h-full justify-end">
                        <span class="font-label-md text-label-md text-on-surface font-bold">{{ $rejDocs }}</span>
                        <div class="w-full max-w-[56px] bg-error rounded-t-lg transition-all" style="height: {{ max($hRej, 8) }}%;"></div>
                        <span class="font-label-md text-label-md text-on-surface-variant">Ditolak</span>
                    </div>
                </div>
                <div class="flex items-center justify-between font-body-sm text-body-sm text-on-surface-variant pt-space-xs border-t border-outline-variant/20">
                    <span>Total {{ $totDocs }} dokumen</span>
                    <span>{{ $verifiedPct }}% terverifikasi</span>
                </div>
            </article>

            <!-- Card 3: Area/line chart Volume TBS 6 bulan terakhir -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md border border-outline-variant/30" dusk="chart-volume-tbs">
                <div class="flex items-center justify-between gap-space-sm">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Volume TBS 6 bulan terakhir (ton)</h2>
                    <span class="bg-surface-container text-on-surface-variant text-[11px] px-2 py-0.5 rounded-full font-semibold">Belum tersedia</span>
                </div>
                <div class="h-44 w-full flex flex-col justify-end">
                    <svg class="w-full h-36 overflow-visible opacity-50" viewBox="0 0 300 120">
                        <defs>
                            <linearGradient id="tbsGradient" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="currentColor" stop-opacity="0.28"></stop>
                                <stop offset="100%" stop-color="currentColor" stop-opacity="0.02"></stop>
                            </linearGradient>
                        </defs>
                        <path class="text-primary-container" d="M 10 92 L 66 76 L 122 82 L 178 54 L 234 42 L 290 26 L 290 115 L 10 115 Z" fill="url(#tbsGradient)"></path>
                        <path class="text-primary-container" d="M 10 92 L 66 76 L 122 82 L 178 54 L 234 42 L 290 26" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="3"></path>
                        <circle class="text-primary-container" cx="10" cy="92" fill="currentColor" r="4"></circle>
                        <circle class="text-primary-container" cx="66" cy="76" fill="currentColor" r="4"></circle>
                        <circle class="text-primary-container" cx="122" cy="82" fill="currentColor" r="4"></circle>
                        <circle class="text-primary-container" cx="178" cy="54" fill="currentColor" r="4"></circle>
                        <circle class="text-primary-container" cx="234" cy="42" fill="currentColor" r="4"></circle>
                        <circle class="text-primary-container" cx="290" cy="26" fill="currentColor" r="4"></circle>
                    </svg>
                    <div class="flex items-center justify-between font-label-md text-label-md text-on-surface-variant px-space-xs">
                        <span>Nov</span>
                        <span>Des</span>
                        <span>Jan</span>
                        <span>Feb</span>
                        <span>Mar</span>
                        <span>Apr</span>
                    </div>
                </div>
                <div class="flex items-center justify-between font-body-sm text-body-sm text-on-surface-variant pt-space-xs border-t border-outline-variant/20">
                    <span>{{ $unavailable['harvest_volume'] }}</span>
                    <span class="text-primary-container font-label-md text-label-md">-</span>
                </div>
            </article>

            <!-- Card 4: Horizontal bar chart Sebaran pemasok per kabupaten -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md border border-outline-variant/30" dusk="chart-regency">
                <h2 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Sebaran pemasok per kabupaten</h2>
                <div class="flex flex-col gap-space-sm">
                    @php
                        $regData = $charts['suppliers_by_regency']['data'] ?? [];
                        $regLabels = $charts['suppliers_by_regency']['labels'] ?? [];
                        $maxReg = !empty($regData) ? max($regData) : 1;
                    @endphp
                    @forelse($regLabels as $index => $label)
                        @php
                            $val = $regData[$index] ?? 0;
                            $pct = round(($val / $maxReg) * 100);
                        @endphp
                        <div class="flex flex-col gap-space-xs">
                            <div class="flex justify-between font-label-md text-label-md text-on-surface">
                                <span>{{ $label }}</span>
                                <span class="font-bold">{{ $val }}</span>
                            </div>
                            <div class="w-full h-2.5 bg-surface-container-high rounded-full overflow-hidden">
                                <div class="h-full bg-primary-container rounded-full" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="font-body-sm text-body-sm text-on-surface-variant text-center py-6">Belum ada data kabupaten</p>
                    @endforelse
                </div>
                <div class="font-body-sm text-body-sm text-on-surface-variant pt-space-xs border-t border-outline-variant/20">
                    <span>Sebaran berdasarkan wilayah administratif</span>
                </div>
            </article>

            <!-- Card 5: Progress card Lahan terpetakan -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md border border-outline-variant/30" dusk="chart-mapped-lahan">
                <h2 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Lahan terpetakan</h2>
                <div class="flex items-center justify-center py-space-sm">
                    <div class="relative w-36 h-36 flex items-center justify-center">
                        @php
                            $mapPct = $kpi['mapped_percentage'] ?: 0;
                            $circMap = 289;
                            $dashMap = round(($mapPct / 100) * $circMap, 1);
                        @endphp
                        <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120">
                            <circle class="text-surface-container-high" cx="60" cy="60" fill="none" r="46" stroke="currentColor" stroke-width="12"></circle>
                            <circle class="text-primary-container" cx="60" cy="60" fill="none" r="46" stroke="currentColor"
                                    stroke-dasharray="{{ $dashMap }} {{ $circMap }}" stroke-linecap="round" stroke-width="12"></circle>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="font-headline-lg text-headline-lg text-on-surface font-bold">{{ $mapPct }}%</span>
                        </div>
                    </div>
                </div>
                <p class="font-body-sm text-body-sm text-on-surface-variant text-center pt-space-xs border-t border-outline-variant/20">
                    {{ $kpi['mapped_lahan'] }} dari {{ $kpi['total_lahan'] }} lahan memiliki batas terverifikasi
                </p>
            </article>

            <!-- Card 6: Ketertelusuran TBS -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md border border-outline-variant/30" dusk="chart-traceability">
                <div class="flex items-center justify-between">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Ketertelusuran TBS</h2>
                    <span class="bg-surface-container text-on-surface-variant text-[11px] px-2 py-0.5 rounded-full font-semibold">Belum tersedia</span>
                </div>
                <div class="flex flex-col gap-space-xs">
                    <span class="font-display-lg text-display-lg text-primary-container font-bold">-</span>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">batch terlacak penuh dari lahan sampai mill</p>
                </div>
                <div class="bg-surface-container-low rounded-xl p-space-md flex items-center justify-between gap-space-xs">
                    <div class="flex flex-col items-center gap-space-xs">
                        <div class="w-9 h-9 rounded-full bg-secondary-container text-primary-container flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">forest</span>
                        </div>
                        <span class="font-label-md text-label-md text-on-surface">Lahan</span>
                    </div>
                    <span class="material-symbols-outlined text-[18px] text-on-surface-variant">arrow_forward</span>
                    <div class="flex flex-col items-center gap-space-xs">
                        <div class="w-9 h-9 rounded-full bg-secondary-container text-primary-container flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">storefront</span>
                        </div>
                        <span class="font-label-md text-label-md text-on-surface">Pemasok</span>
                    </div>
                    <span class="material-symbols-outlined text-[18px] text-on-surface-variant">arrow_forward</span>
                    <div class="flex flex-col items-center gap-space-xs">
                        <div class="w-9 h-9 rounded-full bg-secondary-container text-primary-container flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">local_shipping</span>
                        </div>
                        <span class="font-label-md text-label-md text-on-surface">Pengiriman</span>
                    </div>
                    <span class="material-symbols-outlined text-[18px] text-on-surface-variant">arrow_forward</span>
                    <div class="flex flex-col items-center gap-space-xs">
                        <div class="w-9 h-9 rounded-full bg-secondary-container text-primary-container flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">factory</span>
                        </div>
                        <span class="font-label-md text-label-md text-on-surface">Mill</span>
                    </div>
                </div>
            </article>
        </section>

        <!-- 5. Two Compact Ranking Cards Side by Side -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-space-lg">
            <!-- Left Card: Pemasok terbaik -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md border border-outline-variant/30" dusk="card-top-suppliers">
                <div class="flex items-center justify-between">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Pemasok terbaik</h2>
                    <span class="font-label-md text-label-md text-primary-container bg-secondary-container px-space-sm py-space-xs rounded-full font-semibold">Skor tertinggi</span>
                </div>
                <div class="flex flex-col gap-space-sm">
                    @forelse($tables['top_suppliers'] as $supplier)
                        @php
                            $assessment = $supplier->selfAssessments->first();
                            $score = $assessment ? (int) $assessment->percentage : null;
                        @endphp
                        <div class="flex items-center justify-between gap-space-md p-space-sm rounded-lg hover:bg-surface-container-low transition-colors">
                            <div class="min-w-0">
                                <p class="font-label-lg text-label-lg text-on-surface font-medium truncate">{{ $supplier->name }}</p>
                                <p class="font-body-sm text-body-sm text-on-surface-variant truncate">{{ $supplier->regency ?? 'Wilayah belum diisi' }}</p>
                            </div>
                            <div class="flex items-center gap-space-md shrink-0">
                                @if($score !== null)
                                    <span class="font-label-lg text-label-lg text-on-surface font-bold">{{ $score }}</span>
                                    <span class="bg-secondary-container text-primary-container px-space-sm py-space-xs rounded-full font-label-md text-label-md font-semibold">
                                        {{ $assessment->level ?? 'Hijau' }}
                                    </span>
                                @else
                                    <span class="text-xs text-on-surface-variant bg-surface-container-low px-2 py-0.5 rounded-full">Belum dinilai</span>
                                @endif
                                <a class="font-label-md text-label-md text-primary hover:underline font-semibold" href="{{ route('management.suppliers.show', $supplier) }}" dusk="detail-top-{{ $supplier->id }}">
                                    Lihat detail
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="font-body-sm text-body-sm text-on-surface-variant text-center py-6">Belum ada data pemasok aktif</p>
                    @endforelse
                </div>
                <div class="pt-space-xs border-t border-outline-variant/20">
                    <a class="font-label-lg text-label-lg text-primary hover:underline inline-flex items-center gap-space-xs font-semibold" href="{{ route('management.suppliers.index') }}">
                        <span>Lihat semua pemasok</span>
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </a>
                </div>
            </article>

            <!-- Right Card: Pemasok perlu perhatian -->
            <article class="bg-surface-container-lowest rounded-xl shadow-xs p-space-lg flex flex-col justify-between gap-space-md border border-outline-variant/30" dusk="card-attention-suppliers">
                <div class="flex items-center justify-between">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Pemasok perlu perhatian</h2>
                    <span class="font-label-md text-label-md text-on-error-container bg-error-container px-space-sm py-space-xs rounded-full font-semibold">Prioritas</span>
                </div>
                <div class="flex flex-col gap-space-sm">
                    @forelse($tables['attention_suppliers'] as $supplier)
                        <div class="flex items-center justify-between gap-space-md p-space-sm rounded-lg hover:bg-surface-container-low transition-colors">
                            <div class="min-w-0">
                                <p class="font-label-lg text-label-lg text-on-surface font-medium truncate">{{ $supplier->name }}</p>
                                <p class="font-body-sm text-body-sm text-on-surface-variant truncate">
                                    {{ $supplier->regency ?? 'Wilayah belum diisi' }} · {{ $supplier->attention_reason ?? 'Perlu peninjauan' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-space-md shrink-0">
                                @if($supplier->status === 'inactive')
                                    <span class="bg-error-container text-on-error-container px-space-sm py-space-xs rounded-full font-label-md text-label-md font-semibold">Merah</span>
                                @else
                                    <span class="bg-tertiary-fixed text-on-tertiary-fixed-variant px-space-sm py-space-xs rounded-full font-label-md text-label-md font-semibold">Kuning</span>
                                @endif
                                <a class="font-label-md text-label-md text-primary hover:underline font-semibold" href="{{ route('management.suppliers.show', $supplier) }}" dusk="detail-attention-{{ $supplier->id }}">
                                    Lihat detail
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="font-body-sm text-body-sm text-on-surface-variant text-center py-6">Semua pemasok memenuhi syarat dan aktif</p>
                    @endforelse
                </div>
                <div class="pt-space-xs border-t border-outline-variant/20">
                    <a class="font-label-lg text-label-lg text-primary hover:underline inline-flex items-center gap-space-xs font-semibold" href="{{ route('management.suppliers.index', ['status' => 'inactive']) }}">
                        <span>Lihat semua pemasok</span>
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </a>
                </div>
            </article>
        </section>

    </div>
</div>

@push('scripts')
<script>
    function setPeriod(period) {
        document.getElementById('filter-period-input').value = period;
        document.getElementById('dashboard-filter-form').submit();
    }
</script>
@endpush
@endsection

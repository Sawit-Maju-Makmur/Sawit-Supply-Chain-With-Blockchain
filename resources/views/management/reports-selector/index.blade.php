<x-app-layout title="Laporan audit" subtitle="Pilih jenis keluaran laporan audit sesuai kebutuhan.">
    @php
        $teamRouteName = $teamRouteName ?? 'management.reports.index';
        $mineRouteName = $mineRouteName ?? 'management.reports-mine.index';
        $hasTeamRoute = \Illuminate\Support\Facades\Route::has($teamRouteName);
        $hasMineRoute = \Illuminate\Support\Facades\Route::has($mineRouteName);
    @endphp

    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between pb-5 mb-6 border-b border-border">
        <div class="min-w-0">
            <p class="inline-flex items-center px-2.5 py-1 rounded-full bg-primary-soft text-primary text-label-sm uppercase mb-2 m-0">
                Portal Management
            </p>
            <h1 class="text-headline-lg text-deep m-0" dusk="report-selector-title">Laporan audit</h1>
            <p class="text-body-md text-ink-muted mt-1 mb-0">
                Pilih jenis keluaran sesuai kebutuhan: tinjau dan cetak data secara langsung, atau buat dokumen audit bernomor yang tercatat di riwayat.
            </p>
        </div>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5" dusk="report-selector-grid">
        {{-- Tombol 1: PBI 17 Versi Tim --}}
        <article class="bg-surface border border-border rounded-card p-6 flex flex-col justify-between gap-5" dusk="card-report-team">
            <div class="space-y-2.5">
                <span class="w-10 h-10 rounded-control bg-primary-soft text-primary inline-flex items-center justify-center" aria-hidden="true">
                    <span class="material-symbols-outlined text-[22px]">fact_check</span>
                </span>
                <h2 class="text-headline-sm text-deep m-0">Laporan Interaktif</h2>
                <p class="text-body-md text-ink-muted m-0">
                    Tinjau data langsung di layar, cetak dengan kolom tanda tangan, atau unduh PDF dan CSV untuk laporan pemasok, keberlanjutan, traceability, dan dokumen kedaluwarsa.
                </p>
            </div>
            <div>
                @if ($hasTeamRoute)
                    <x-ui.button variant="primary" :href="route($teamRouteName)" dusk="btn-report-team" icon="open_in_new" class="w-full">
                        Buka Laporan Interaktif
                    </x-ui.button>
                @else
                    <x-ui.button type="button" variant="secondary" disabled aria-disabled="true" dusk="btn-report-team-disabled" class="w-full">
                        Laporan Interaktif (Belum tersedia)
                    </x-ui.button>
                @endif
            </div>
        </article>

        {{-- Tombol 2: PBI 17 Versi Saya --}}
        <article class="bg-surface border border-border rounded-card p-6 flex flex-col justify-between gap-5" dusk="card-report-mine">
            <div class="space-y-2.5">
                <span class="w-10 h-10 rounded-control bg-primary-soft text-primary inline-flex items-center justify-center" aria-hidden="true">
                    <span class="material-symbols-outlined text-[22px]">description</span>
                </span>
                <h2 class="text-headline-sm text-deep m-0">Dokumen Audit Tercatat</h2>
                <p class="text-body-md text-ink-muted m-0">
                    Buat dokumen PDF atau Excel (.xlsx) bernomor unik yang mencantumkan pembuat dan nomor halaman, lengkap dengan riwayat laporan yang pernah dibuat.
                </p>
            </div>
            <div>
                @if ($hasMineRoute)
                    <x-ui.button variant="primary" :href="route($mineRouteName)" dusk="btn-report-mine" icon="open_in_new" class="w-full">
                        Buat Dokumen Audit
                    </x-ui.button>
                @else
                    <x-ui.button type="button" variant="secondary" disabled aria-disabled="true" dusk="btn-report-mine-disabled" class="w-full">
                        Dokumen Audit Tercatat (Belum tersedia)
                    </x-ui.button>
                @endif
            </div>
        </article>
    </div>
</x-app-layout>

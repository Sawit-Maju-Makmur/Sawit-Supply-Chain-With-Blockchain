@extends('layouts.app')

@section('title', 'Traceability TBS')
@section('topbar_subtitle', 'Pelacakan asal kebun, pemasok, perjalanan, dan penerimaan setiap batch TBS.')

@section('content')
    <x-ui.page-header
        eyebrow="Portal Sustainability Officer"
        title="Traceability TBS"
        description="Telusuri asal kebun, pemasok, perjalanan, dan penerimaan setiap batch TBS."
    />

    @if ($errors->any())
        <x-ui.alert tone="danger" title="Validasi gagal" class="mb-5">
            <ul class="list-disc pl-5 m-0 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    {{-- Summary KPI --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <x-ui.stat-card label="Total batch" :value="$statistics['total']" icon="inventory_2" iconTone="primary" />
        <x-ui.stat-card label="Dalam perjalanan" :value="$statistics['dalam_perjalanan']" icon="local_shipping" iconTone="warning" />
        <x-ui.stat-card label="Tiba di mill" :value="$statistics['tiba_di_mill']" icon="factory" iconTone="primary" />
        <x-ui.stat-card label="Terverifikasi" :value="$statistics['terverifikasi']" icon="verified" iconTone="primary" />
    </section>

    {{-- Filter Bar --}}
    <x-ui.card class="mb-5">
        <form method="GET" action="{{ route('officer.traceability.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-5">
                <x-ui.input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    maxlength="100"
                    placeholder="Cari batch, kebun, atau pemasok"
                    aria-label="Cari batch, kebun, atau pemasok"
                />
            </div>
            <div class="sm:col-span-4">
                <x-ui.select name="status_pengiriman" aria-label="Filter status">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\PengirimanTbs::STATUSES as $status => $label)
                        <option value="{{ $status }}" @selected(($filters['status_pengiriman'] ?? '') === $status)>{{ $label }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="sm:col-span-3 flex items-center gap-2">
                <x-ui.button type="submit" variant="primary" icon="filter_list" class="flex-1">Terapkan filter</x-ui.button>
                @if (($filters['search'] ?? '') !== '' || ($filters['status_pengiriman'] ?? '') !== '')
                    <x-ui.button variant="secondary" :href="route('officer.traceability.index')">Reset</x-ui.button>
                @endif
            </div>
        </form>
    </x-ui.card>

    {{-- Table --}}
    <x-ui.table minWidth="min-w-[960px]">
        <x-slot:head>
            <tr>
                <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Kode batch</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Asal lahan</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Pemasok</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Tanggal panen</th>
                <th class="px-4 py-3 text-right text-label-md uppercase text-ink-muted">Berat (kg)</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Status</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Progres traceability</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Legalitas</th>
                <th class="px-5 py-3 text-right text-label-md uppercase text-ink-muted">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse ($pengirimanTbs as $pengiriman)
            @php
                $statusTone = match ($pengiriman->status_pengiriman) {
                    'terverifikasi', 'tiba_di_mill' => 'success',
                    'dalam_perjalanan' => 'warning',
                    default => 'warning',
                };
                $supplier = $pengiriman->supplier ?? $pengiriman->lahan?->supplier;
                $evaluation = $pengiriman->traceability_evaluation;
            @endphp
            <tr class="hover:bg-row-hover transition-colors">
                <td class="px-5 py-3.5 min-h-[48px] text-label-lg text-deep tabular-nums">{{ $pengiriman->kode_batch }}</td>
                <td class="px-4 py-3.5 text-body-md text-ink">{{ $pengiriman->lahan?->nama_kebun ?? 'Lahan tidak tersedia' }}</td>
                <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $supplier?->name ?? 'Pemasok tidak tersedia' }}</td>
                <td class="px-4 py-3.5 text-body-md text-ink-muted tabular-nums">{{ $pengiriman->tanggal_panen?->format('d/m/Y') }}</td>
                <td class="px-4 py-3.5 text-right text-body-md text-ink tabular-nums">{{ number_format((float) $pengiriman->berat_tbs_kg, 2, ',', '.') }}</td>
                <td class="px-4 py-3.5">
                    <x-ui.status-chip :tone="$statusTone">
                        {{ \App\Models\PengirimanTbs::STATUSES[$pengiriman->status_pengiriman] ?? ucfirst($pengiriman->status_pengiriman) }}
                    </x-ui.status-chip>
                </td>
                <td class="px-4 py-3.5">
                    @if ($evaluation['score'] !== null)
                        <div class="text-label-lg text-deep tabular-nums">{{ number_format($evaluation['score'], 2, ',', '.') }}%</div>
                        <div class="text-body-sm text-ink-muted">{{ $evaluation['status'] }}</div>
                    @else
                        <x-ui.status-chip tone="warning">{{ $evaluation['status'] }}</x-ui.status-chip>
                    @endif
                </td>
                <td class="px-4 py-3.5">
                    <x-ui.status-chip :tone="$pengiriman->supplier_operable ? 'success' : 'danger'">
                        {{ $pengiriman->supplier_operable ? 'Memenuhi syarat' : 'Diblokir' }}
                    </x-ui.status-chip>
                </td>
                <td class="px-5 py-3.5 text-right">
                    <x-ui.button variant="secondary" size="sm" :href="route('officer.traceability.show', $pengiriman)" icon="route">
                        Lacak Detail
                    </x-ui.button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="px-5 py-10 text-center text-body-md text-ink-muted">
                    Belum ada data pengiriman TBS yang sesuai dengan filter.
                </td>
            </tr>
        @endforelse

        <x-slot:footer>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <span class="text-body-sm text-ink-muted tabular-nums">
                    {{ $pengirimanTbs->total() }} batch, halaman {{ $pengirimanTbs->currentPage() }} dari {{ $pengirimanTbs->lastPage() }}
                </span>
                <div>
                    {{ $pengirimanTbs->links() }}
                </div>
            </div>
        </x-slot:footer>
    </x-ui.table>
@endsection

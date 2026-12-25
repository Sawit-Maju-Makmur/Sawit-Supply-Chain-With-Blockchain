@extends('layouts.app')

@section('title', 'Data pemasok')
@section('topbar_subtitle', 'Manajemen data pemasok, filter status, dan ekspor daftar pemasok.')

@section('content')
    @php
        $viewerRole = \App\Http\Middleware\EnsureUserHasRole::roleOf(auth()->user());
        $portalLabel = $viewerRole === 'sustainability_officer' ? 'Portal Sustainability Officer' : 'Portal Management';
    @endphp
    <x-ui.page-header
        :eyebrow="$portalLabel"
        title="Data pemasok"
        description="Kelola seluruh pemasok: cari, filter, lihat detail, dan atur status."
    >
        @if ($canManage)
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('management.suppliers.export', $filters)" dusk="export" icon="download">
                    Export Excel
                </x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    {{-- Filter Bar --}}
    <x-ui.card class="mb-5">
        <form method="GET" action="{{ route('management.suppliers.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-4">
                <x-ui.input
                    type="text"
                    name="q"
                    dusk="q"
                    value="{{ $filters['q'] ?? '' }}"
                    placeholder="Cari nama pemasok"
                    aria-label="Cari nama pemasok"
                />
            </div>

            <div class="lg:col-span-3">
                <x-ui.select name="type" dusk="type" aria-label="Filter tipe pemasok">
                    <option value="">Semua tipe</option>
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="lg:col-span-3">
                <x-ui.select name="status" dusk="status" aria-label="Filter status pemasok">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="lg:col-span-2 flex items-center gap-2">
                <x-ui.button type="submit" variant="primary" dusk="filter-submit" icon="search" class="flex-1">
                    Cari
                </x-ui.button>
                <x-ui.button variant="secondary" :href="route('management.suppliers.index')" dusk="reset">
                    Reset
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>

    {{-- Table --}}
    <x-ui.table>
        <x-slot:head>
            <tr>
                <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Pemasok</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Tipe</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Kabupaten</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Jumlah lahan</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Status</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Tanggal daftar</th>
                <th class="px-5 py-3 text-right text-label-md uppercase text-ink-muted">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse ($suppliers as $s)
            <tr dusk="row-{{ $s->id }}" class="hover:bg-row-hover transition-colors">
                <td class="px-5 py-3.5 min-h-[48px] text-label-lg text-ink">{{ $s->name }}</td>
                <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $s->type_label }}</td>
                <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $s->regency ?? '-' }}</td>
                <td class="px-4 py-3.5 text-body-md text-ink tabular-nums">{{ ($s->lahans_count ?? 0) > 0 ? $s->lahans_count : ($s->plots_count ?? 0) }}</td>
                <td class="px-4 py-3.5">
                    <x-ui.status-chip :status="$s->status">{{ $s->status_label }}</x-ui.status-chip>
                </td>
                <td class="px-4 py-3.5 text-body-md text-ink-muted tabular-nums">{{ optional($s->created_at)->format('d/m/Y') }}</td>
                <td class="px-5 py-3.5 text-right">
                    <x-ui.button variant="secondary" size="sm" dusk="detail-{{ $s->id }}" :href="route('management.suppliers.show', $s)">
                        Detail
                    </x-ui.button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-5 py-10 text-center text-body-md text-ink-muted" dusk="empty">
                    Tidak ada pemasok yang cocok dengan pencarian.
                </td>
            </tr>
        @endforelse

        <x-slot:footer>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <span class="text-body-sm text-ink-muted tabular-nums">
                    {{ $suppliers->total() }} pemasok, halaman {{ $suppliers->currentPage() }} dari {{ $suppliers->lastPage() }}
                </span>
                <div class="flex items-center gap-2">
                    @if ($suppliers->previousPageUrl())
                        <x-ui.button variant="secondary" size="sm" dusk="prev" :href="$suppliers->previousPageUrl()" icon="chevron_left">
                            Sebelumnya
                        </x-ui.button>
                    @endif
                    @if ($suppliers->nextPageUrl())
                        <x-ui.button variant="secondary" size="sm" dusk="next" :href="$suppliers->nextPageUrl()">
                            Berikutnya
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
                        </x-ui.button>
                    @endif
                </div>
            </div>
        </x-slot:footer>
    </x-ui.table>
@endsection

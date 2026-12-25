@extends('layouts.app')

@section('title', 'Self-Assessment Pemasok')
@section('topbar_subtitle', 'Peninjauan hasil evaluasi mandiri keberlanjutan dan ketertelusuran pemasok.')

@section('content')
    <x-ui.page-header
        eyebrow="Portal Sustainability Officer"
        title="Self-Assessment Pemasok"
        description="Seluruh formulir self-assessment sustainability & traceability yang diisi pemasok (hanya lihat)."
    />

    {{-- Summary Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <article class="bg-surface border border-border rounded-card p-4">
            <p class="text-label-md uppercase text-ink-muted m-0">Total formulir</p>
            <p class="text-headline-md text-deep tabular-nums mt-1 mb-0">{{ $levelTotals->sum() }}</p>
        </article>
        @foreach ($levels as $lv)
            <article class="bg-surface border border-border rounded-card p-4 flex items-center justify-between gap-2">
                <div>
                    <p class="text-label-md uppercase text-ink-muted m-0">Level {{ $lv }}</p>
                    <p class="text-headline-md text-deep tabular-nums mt-1 mb-0">{{ $levelTotals[$lv] ?? 0 }}</p>
                </div>
                <x-ui.status-chip :tone="$lv === 'Tinggi' ? 'success' : ($lv === 'Sedang' ? 'warning' : 'danger')">{{ $lv }}</x-ui.status-chip>
            </article>
        @endforeach
    </div>

    {{-- Filter Bar --}}
    <x-ui.card class="mb-5">
        <form method="GET" action="{{ route('officer.self-assessments.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-6">
                <x-ui.input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nama pemasok"
                    aria-label="Cari nama pemasok"
                />
            </div>
            <div class="sm:col-span-3">
                <x-ui.select name="level" aria-label="Filter level">
                    <option value="">Semua level</option>
                    @foreach ($levels as $lv)
                        <option value="{{ $lv }}" @selected($filters['level'] === $lv)>{{ $lv }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="sm:col-span-3 flex items-center gap-2">
                <x-ui.button type="submit" variant="primary" icon="search" class="flex-1">Cari</x-ui.button>
                <x-ui.button variant="secondary" :href="route('officer.self-assessments.index')">Reset</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    {{-- Table --}}
    <x-ui.table>
        <x-slot:head>
            <tr>
                <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Tanggal</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Pemasok</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Kebun</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Skor</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Level</th>
                <th class="px-5 py-3 text-right text-label-md uppercase text-ink-muted">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse ($assessments as $a)
            <tr class="hover:bg-row-hover transition-colors">
                <td class="px-5 py-3.5 min-h-[48px] text-body-md text-ink-muted tabular-nums">{{ $a->created_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3.5 text-label-lg text-ink">{{ $a->supplier->name }}</td>
                <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $a->lahan?->nama_kebun ?? '(kebun dihapus)' }}</td>
                <td class="px-4 py-3.5 text-body-md text-ink tabular-nums">
                    <strong>{{ rtrim(rtrim(number_format($a->percentage, 2), '0'), '.') }}%</strong>
                    <span class="text-ink-muted">({{ $a->total_score }}/{{ $a->max_score }})</span>
                </td>
                <td class="px-4 py-3.5">
                    <x-ui.status-chip :tone="$a->level === 'Tinggi' ? 'success' : ($a->level === 'Sedang' ? 'warning' : 'danger')">{{ $a->level }}</x-ui.status-chip>
                </td>
                <td class="px-5 py-3.5 text-right">
                    <x-ui.button variant="secondary" size="sm" :href="route('officer.self-assessments.show', $a)" icon="visibility">
                        Lihat jawaban
                    </x-ui.button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-5 py-10 text-center text-body-md text-ink-muted">Belum ada self-assessment yang cocok.</td>
            </tr>
        @endforelse

        <x-slot:footer>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <span class="text-body-sm text-ink-muted tabular-nums">
                    {{ $assessments->total() }} formulir, halaman {{ $assessments->currentPage() }} dari {{ $assessments->lastPage() }}
                </span>
                <div class="flex items-center gap-2">
                    @if ($assessments->previousPageUrl())
                        <x-ui.button variant="secondary" size="sm" :href="$assessments->previousPageUrl()" icon="chevron_left">Sebelumnya</x-ui.button>
                    @endif
                    @if ($assessments->nextPageUrl())
                        <x-ui.button variant="secondary" size="sm" :href="$assessments->nextPageUrl()">
                            Berikutnya
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
                        </x-ui.button>
                    @endif
                </div>
            </div>
        </x-slot:footer>
    </x-ui.table>
@endsection

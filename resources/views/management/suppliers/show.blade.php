@extends('layouts.app')

@section('title', $supplier->name)
@section('topbar_subtitle', 'Profil lengkap pemasok, lahan terdaftar, legalitas, dan riwayat status.')

@section('content')
    @php
        $viewerRole = \App\Http\Middleware\EnsureUserHasRole::roleOf(auth()->user());
        $portalLabel = $viewerRole === 'sustainability_officer' ? 'Portal Sustainability Officer' : 'Portal Management';
        $lahanItems = $supplier->lahans->isNotEmpty() ? $supplier->lahans : $supplier->plots;
    @endphp

    <div class="mb-4">
        <a href="{{ route('management.suppliers.index') }}" class="inline-flex items-center gap-1.5 text-label-md text-ink-muted hover:text-primary transition-colors">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Kembali ke daftar pemasok</span>
        </a>
    </div>

    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between pb-5 mb-6 border-b border-border">
        <div class="min-w-0">
            <p class="inline-flex items-center px-2.5 py-1 rounded-full bg-primary-soft text-primary text-label-sm uppercase mb-2 m-0">
                {{ $portalLabel }}
            </p>
            <h1 class="text-headline-lg text-deep m-0" dusk="supplier-name">{{ $supplier->name }}</h1>
            <div class="flex flex-wrap items-center gap-2 mt-2">
                <span class="text-body-md text-ink-muted">{{ $supplier->type_label }}</span>
                <x-ui.status-chip :status="$supplier->status" dusk="supplier-status">{{ $supplier->status_label }}</x-ui.status-chip>
                <x-ui.status-chip :tone="$hasValidCertification ? 'success' : 'danger'" dusk="supplier-certification">
                    {{ $hasValidCertification ? 'Sertifikasi valid' : 'Tidak layak beroperasi' }}
                </x-ui.status-chip>
            </div>
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
        <x-ui.card title="Data pemasok">
            <dl class="grid grid-cols-1 sm:grid-cols-[150px_1fr] gap-x-4 gap-y-2.5 text-body-md m-0">
                <dt class="text-ink-muted font-medium">NIK</dt>
                <dd class="text-ink tabular-nums m-0">{{ $supplier->nik ?? '-' }}</dd>

                <dt class="text-ink-muted font-medium">NPWP</dt>
                <dd class="text-ink tabular-nums m-0">{{ $supplier->npwp ?? '-' }}</dd>

                <dt class="text-ink-muted font-medium">NIB</dt>
                <dd class="text-ink tabular-nums m-0">{{ $supplier->nib ?? '-' }}</dd>

                <dt class="text-ink-muted font-medium">Alamat</dt>
                <dd class="text-ink m-0">{{ $supplier->address ?? '-' }}</dd>

                <dt class="text-ink-muted font-medium">Kabupaten</dt>
                <dd class="text-ink m-0">{{ $supplier->regency ?? '-' }}</dd>

                <dt class="text-ink-muted font-medium">Telepon</dt>
                <dd class="text-ink tabular-nums m-0">{{ $supplier->phone ?? '-' }}</dd>

                <dt class="text-ink-muted font-medium">Email</dt>
                <dd class="text-ink m-0">{{ $supplier->email ?? '-' }}</dd>

                <dt class="text-ink-muted font-medium">Terdaftar</dt>
                <dd class="text-ink tabular-nums m-0">{{ optional($supplier->created_at)->format('d/m/Y') }}</dd>
            </dl>
        </x-ui.card>

        <x-ui.card title="Ringkasan status dokumen">
            <div class="flex flex-wrap items-center gap-2.5">
                @foreach (\App\Models\Document::STATUSES as $key => $label)
                    <x-ui.status-chip :tone="$key === 'approved' ? 'success' : ($key === 'pending' ? 'warning' : 'danger')" dusk="doc-{{ $key }}">
                        {{ $label }} {{ $documentSummary[$key] ?? 0 }}
                    </x-ui.status-chip>
                @endforeach
            </div>
            @if ($supplier->status === 'inactive' && $supplier->deactivation_reason)
                <x-ui.alert tone="danger" title="Alasan penonaktifan" class="mt-4">
                    {{ $supplier->deactivation_reason }}
                </x-ui.alert>
            @endif
        </x-ui.card>
    </div>

    <div class="mb-6">
        <x-ui.table>
            <x-slot:toolbar>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-headline-sm text-deep m-0">Lahan ({{ $lahanItems->count() }})</h2>
                    <x-ui.status-chip tone="neutral">{{ $lahanItems->count() }} terdaftar</x-ui.status-chip>
                </div>
            </x-slot:toolbar>
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Nama kebun / lahan</th>
                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Lokasi / Kabupaten</th>
                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Luas (ha)</th>
                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Status lahan</th>
                    <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Batas poligon</th>
                </tr>
            </x-slot:head>
            @forelse ($lahanItems as $p)
                <tr class="hover:bg-row-hover transition-colors">
                    <td class="px-5 py-3.5 min-h-[48px] text-label-lg text-ink">{{ $p->nama_kebun ?? $p->name }}</td>
                    <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $p->lokasi ?? $p->regency ?? '-' }}</td>
                    <td class="px-4 py-3.5 text-body-md text-ink tabular-nums">{{ $p->luas_ha ?? $p->area_ha }}</td>
                    <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ \App\Models\Lahan::STATUS[$p->status_lahan ?? ''] ?? \App\Models\Plot::OWNERSHIP[$p->ownership_status ?? ''] ?? ($p->status_lahan ?? $p->ownership_status ?? '-') }}</td>
                    <td class="px-5 py-3.5">
                        @if (! empty($p->polygon_coordinates) && count($p->polygon_coordinates) >= 3)
                            <x-ui.status-chip tone="success">Ada ({{ count($p->polygon_coordinates) }} titik)</x-ui.status-chip>
                        @else
                            <span class="text-body-sm text-ink-muted">Tidak ada</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-5 py-8 text-center text-body-md text-ink-muted">Belum ada lahan terdaftar.</td>
                </tr>
            @endforelse
        </x-ui.table>
    </div>

    <x-ui.card title="Evaluasi Keberlanjutan Mandiri (Self-Assessment)" class="mb-6">
        @if ($supplier->latestSelfAssessment)
            @php $assessment = $supplier->latestSelfAssessment; $info = $assessment->level_info; @endphp
            <div class="flex flex-wrap items-center gap-4">
                <x-ui.status-chip :tone="$assessment->level === 'Tinggi' ? 'success' : ($assessment->level === 'Sedang' ? 'warning' : 'danger')" dusk="assessment-level">
                    Level: {{ $assessment->level }}
                </x-ui.status-chip>
                <div class="text-body-md tabular-nums">
                    <strong class="text-headline-sm text-deep">{{ rtrim(rtrim(number_format($assessment->percentage, 2), '0'), '.') }}%</strong>
                    <span class="text-ink-muted">({{ $assessment->total_score }}/{{ $assessment->max_score }} poin)</span>
                </div>
                <div class="text-body-sm text-ink-muted">
                    Diisi: {{ $assessment->created_at->translatedFormat('d F Y, H:i') }} (Kebun: {{ $assessment->lahan?->nama_kebun ?? '-' }})
                </div>
            </div>
            @if (\App\Http\Middleware\EnsureUserHasRole::roleOf(auth()->user()) === 'sustainability_officer')
                <div class="mt-4">
                    <x-ui.button variant="secondary" size="sm" :href="route('officer.self-assessments.show', $assessment)" icon="visibility">
                        Lihat semua jawaban
                    </x-ui.button>
                </div>
            @endif
            @if ($assessment->catatan)
                <p class="text-body-sm text-ink-muted mt-3 mb-0">Catatan: {{ $assessment->catatan }}</p>
            @endif
        @else
            <p class="text-body-md text-ink-muted m-0" dusk="assessment-empty">Pemasok belum pernah mengisi formulir self-assessment keberlanjutan.</p>
        @endif
    </x-ui.card>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <x-ui.card title="Status pemasok">
            @if ($canManage)
                <div class="space-y-4">
                    @if ($supplier->status !== 'inactive')
                        <form method="POST" action="{{ route('management.suppliers.status', $supplier) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="inactive">
                            <div>
                                <x-ui.label for="reason" :required="true">Alasan penonaktifan (wajib)</x-ui.label>
                                <x-ui.textarea id="reason" name="reason" rows="3" dusk="reason" :invalid="$errors->has('reason')">{{ old('reason') }}</x-ui.textarea>
                                @error('reason')
                                    <p class="mt-1.5 mb-0 text-body-sm text-status-danger" dusk="error-reason">{{ $message }}</p>
                                @enderror
                            </div>
                            <x-ui.button type="submit" variant="danger" dusk="btn-deactivate" icon="block">
                                Nonaktifkan pemasok
                            </x-ui.button>
                        </form>
                    @endif

                    @if ($supplier->status !== 'active')
                        <form method="POST" action="{{ route('management.suppliers.status', $supplier) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="active">
                            <x-ui.button type="submit" variant="primary" dusk="btn-activate" icon="check_circle">
                                Aktifkan pemasok
                            </x-ui.button>
                        </form>
                    @endif
                </div>
            @else
                <p class="text-body-md text-ink-muted m-0">Anda hanya dapat melihat data ini. Perubahan status dilakukan oleh Management.</p>
            @endif
        </x-ui.card>

        <x-ui.card title="Riwayat status">
            @if ($supplier->statusLogs->isNotEmpty())
                <div class="divide-y divide-border">
                    @foreach ($supplier->statusLogs as $log)
                        <div class="py-3 first:pt-0 last:pb-0" dusk="log-{{ $log->id }}">
                            <p class="text-label-lg text-ink m-0">
                                {{ \App\Models\Supplier::STATUSES[$log->from_status] ?? $log->from_status }} menjadi {{ \App\Models\Supplier::STATUSES[$log->to_status] ?? $log->to_status }}
                            </p>
                            <p class="text-body-sm text-ink-muted mt-0.5 mb-0 tabular-nums">
                                {{ $log->created_at->format('d/m/Y H:i') }}, oleh {{ $log->actor->name ?? 'sistem' }}@if ($log->reason), alasan: {{ $log->reason }}@endif
                            </p>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-body-md text-ink-muted m-0">Belum ada perubahan status.</p>
            @endif
        </x-ui.card>
    </div>
@endsection

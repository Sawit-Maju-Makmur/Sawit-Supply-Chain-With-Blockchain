@extends('layouts.app')

@section('title', 'Detail Self-Assessment')
@section('topbar_subtitle', 'Rincian jawaban dan skor self-assessment keberlanjutan pemasok.')

@section('content')
    @php
        $levelTone = $assessment->level === 'Tinggi' ? 'success' : ($assessment->level === 'Sedang' ? 'warning' : 'danger');
        $ansTone = ['ya' => 'success', 'sebagian' => 'warning', 'tidak' => 'danger'];
    @endphp

    <div class="mb-4">
        <a href="{{ route('officer.self-assessments.index') }}" class="inline-flex items-center gap-1.5 text-label-md text-ink-muted hover:text-primary transition-colors">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Kembali ke daftar self-assessment</span>
        </a>
    </div>

    <x-ui.page-header
        eyebrow="Portal Sustainability Officer"
        :title="$assessment->supplier->name"
        :description="'Kebun: ' . ($assessment->lahan?->nama_kebun ?? '(kebun dihapus)') . ' · diisi ' . $assessment->created_at->translatedFormat('d F Y, H:i')"
    >
        <x-slot:actions>
            <x-ui.status-chip :tone="$levelTone">{{ $assessment->level }}</x-ui.status-chip>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card title="Ringkasan" class="mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <p class="m-0 tabular-nums">
                    <strong class="text-headline-md text-deep">{{ rtrim(rtrim(number_format($assessment->percentage, 2), '0'), '.') }}%</strong>
                    <span class="text-body-md text-ink-muted">({{ $assessment->total_score }}/{{ $assessment->max_score }} poin)</span>
                </p>
                <p class="text-body-sm text-ink-muted m-0">
                    Lokasi: {{ $assessment->lahan?->lokasi ?? '-' }} ·
                    Luas: {{ $assessment->lahan?->luas_ha ?? '-' }} Ha ·
                    Tahun tanam: {{ $assessment->tahun_tanam ?? '-' }}
                </p>
            </div>
            <x-ui.button variant="secondary" size="sm" :href="route('management.suppliers.show', $assessment->supplier)" icon="person">
                Lihat profil pemasok
            </x-ui.button>
        </div>
    </x-ui.card>

    <div class="space-y-5">
        @foreach ($categories as $categoryKey => $categoryTitle)
            @php $rows = $answersByCategory[$categoryKey] ?? collect(); @endphp
            @continue($rows->isEmpty())

            <x-ui.table>
                <x-slot:toolbar>
                    <h2 class="text-headline-sm text-deep m-0">{{ $categoryTitle }}</h2>
                </x-slot:toolbar>
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Pertanyaan</th>
                        <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Jawaban</th>
                        <th class="px-5 py-3 text-right text-label-md uppercase text-ink-muted">Skor</th>
                    </tr>
                </x-slot:head>
                @foreach ($rows as $row)
                    <tr class="hover:bg-row-hover transition-colors">
                        <td class="px-5 py-3.5 min-h-[48px] text-body-md text-ink">{{ $row->question->question }}</td>
                        <td class="px-4 py-3.5">
                            <x-ui.status-chip :tone="$ansTone[$row->answer] ?? 'danger'">
                                {{ $options[$row->answer]['label'] ?? $row->answer }}
                            </x-ui.status-chip>
                        </td>
                        <td class="px-5 py-3.5 text-right text-label-lg text-deep tabular-nums">{{ $row->score }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endforeach

        @if ($assessment->catatan)
            <x-ui.card title="Catatan pemasok">
                <p class="text-body-md text-ink m-0">{{ $assessment->catatan }}</p>
            </x-ui.card>
        @endif
    </div>
@endsection

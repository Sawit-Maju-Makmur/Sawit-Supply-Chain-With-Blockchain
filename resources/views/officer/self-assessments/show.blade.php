@extends('layouts.management')

@section('title', 'Detail Self-Assessment')

@section('content')
    @php
        $chip = $assessment->level === 'Tinggi' ? 'ok' : ($assessment->level === 'Sedang' ? 'wa' : 'er');
        $ansChip = ['ya' => 'ok', 'sebagian' => 'wa', 'tidak' => 'er'];
    @endphp

    <p><a href="{{ route('officer.self-assessments.index') }}" class="mut">&larr; Kembali ke daftar self-assessment</a></p>

    <div class="hd">
        <div>
            <h1>{{ $assessment->supplier->name }}</h1>
            <p class="mut">Kebun: {{ $assessment->lahan?->nama_kebun ?? '(kebun dihapus)' }} · diisi {{ $assessment->created_at->translatedFormat('d F Y, H:i') }}</p>
        </div>
        <span class="chip {{ $chip }}" style="font-size:1rem; font-weight:700; padding:4px 14px;">{{ $assessment->level }}</span>
    </div>

    <div class="card">
        <h3>Ringkasan</h3>
        <p>
            <strong>{{ rtrim(rtrim(number_format($assessment->percentage, 2), '0'), '.') }}%</strong>
            <span class="mut">({{ $assessment->total_score }}/{{ $assessment->max_score }} poin)</span>
        </p>
        <p class="mut" style="margin:0;">
            Lokasi: {{ $assessment->lahan?->lokasi ?? '-' }} ·
            Luas: {{ $assessment->lahan?->luas_ha ?? '-' }} Ha ·
            Tahun tanam: {{ $assessment->tahun_tanam ?? '-' }}
        </p>
        <p class="mut" style="margin:.5rem 0 0;">
            <a href="{{ route('management.suppliers.show', $assessment->supplier) }}">Lihat profil pemasok</a>
        </p>
    </div>

    @foreach ($categories as $categoryKey => $categoryTitle)
        @php $rows = $answersByCategory[$categoryKey] ?? collect(); @endphp
        @continue($rows->isEmpty())

        <div class="card">
            <h3>{{ $categoryTitle }}</h3>
            <div class="tw">
                <table>
                    <thead><tr><th>Pertanyaan</th><th>Jawaban</th><th>Skor</th></tr></thead>
                    <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row->question->question }}</td>
                            <td><span class="chip {{ $ansChip[$row->answer] ?? 'er' }}">{{ $options[$row->answer]['label'] ?? $row->answer }}</span></td>
                            <td>{{ $row->score }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach

    @if ($assessment->catatan)
        <div class="card">
            <h3>Catatan pemasok</h3>
            <p style="margin:0;">{{ $assessment->catatan }}</p>
        </div>
    @endif
@endsection

@extends('layouts.app')

@section('title', 'Hasil Self-Assessment')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sawit.css') }}">
@endpush

@section('content')
    @php $info = $assessment->level_info; @endphp

    <h1 class="page-title">Hasil Evaluasi Kepatuhan</h1>
    <p class="page-sub">{{ $assessment->lahan?->nama_kebun ?? '(kebun dihapus)' }} · {{ $assessment->supplier->name }}</p>

    <div class="card">
        <div class="result">
            <div class="score-circle" style="--p: {{ (float) $assessment->percentage }}">
                <b>{{ rtrim(rtrim(number_format($assessment->percentage, 2), '0'), '.') }}%</b>
                <small>{{ $assessment->total_score }}/{{ $assessment->max_score }} poin</small>
            </div>
            <div>
                <div>Tingkat Kepatuhan</div>
                <span class="badge {{ $info['class'] }}" style="font-size:1rem;padding:6px 18px;">
                    {{ $assessment->level }}
                </span>
                <p style="color:var(--muted);margin:10px 0 0;">{{ $info['note'] }}</p>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Data Kebun</h2>
        <ul class="detail-list">
            <li><span>Nama Petani</span><b>{{ $assessment->supplier->name }}</b></li>
            <li><span>Nama Kebun</span><b>{{ $assessment->lahan?->nama_kebun ?? '(kebun dihapus)' }}</b></li>
            <li><span>Lokasi</span><b>{{ $assessment->lahan?->lokasi ?? '-' }}</b></li>
            <li><span>Luas Lahan</span><b>{{ $assessment->lahan?->luas_ha ?? '-' }} Ha</b></li>
            <li><span>Tahun Tanam</span><b>{{ $assessment->tahun_tanam ?? '-' }}</b></li>
            <li><span>Tanggal Pengisian</span><b>{{ $assessment->created_at->translatedFormat('d F Y, H:i') }}</b></li>
        </ul>
    </div>

    @foreach ($categories as $categoryKey => $categoryTitle)
        @php $rows = $answersByCategory[$categoryKey] ?? collect(); @endphp
        @continue($rows->isEmpty())

        <div class="card">
            <h2>{{ $categoryTitle }}</h2>
            <ul class="detail-list">
                @foreach ($rows as $row)
                    @php
                        $cls = ['ya' => 'badge-high', 'sebagian' => 'badge-medium', 'tidak' => 'badge-low'][$row->answer] ?? 'badge-low';
                    @endphp
                    <li>
                        <span>{{ $row->question->question }}</span>
                        <span class="badge {{ $cls }}">{{ $options[$row->answer]['label'] ?? $row->answer }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach

    @if ($assessment->catatan)
        <div class="card">
            <h2>Catatan</h2>
            <p style="margin:0;">{{ $assessment->catatan }}</p>
        </div>
    @endif

    <div class="actions">
        <a href="{{ route('assessments.index') }}" class="btn btn-outline">Kembali</a>
        <a href="{{ route('assessments.create') }}" class="btn btn-primary">Isi Formulir Baru</a>
    </div>
@endsection

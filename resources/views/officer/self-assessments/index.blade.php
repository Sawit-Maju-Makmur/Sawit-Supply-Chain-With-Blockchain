@extends('layouts.management')

@section('title', 'Self-Assessment Pemasok')

@section('content')
    <div class="hd">
        <div>
            <h1>Self-Assessment Pemasok</h1>
            <p class="mut">Seluruh formulir self-assessment sustainability &amp; traceability yang diisi pemasok (hanya lihat).</p>
        </div>
        <span class="pbi">Sustainability Officer</span>
    </div>

    <p class="mut">
        Total: <strong>{{ $levelTotals->sum() }}</strong> formulir
        @foreach ($levels as $lv)
            · {{ $lv }}: <strong>{{ $levelTotals[$lv] ?? 0 }}</strong>
        @endforeach
    </p>

    <form method="GET" action="{{ route('officer.self-assessments.index') }}" class="bar">
        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama pemasok">
        <select name="level">
            <option value="">Semua level</option>
            @foreach ($levels as $lv)
                <option value="{{ $lv }}" @selected($filters['level'] === $lv)>{{ $lv }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn">Cari</button>
        <a class="btn l" href="{{ route('officer.self-assessments.index') }}">Reset</a>
    </form>

    <div class="card">
        <div class="tw">
            <table>
                <thead>
                <tr>
                    <th>Tanggal</th><th>Pemasok</th><th>Kebun</th><th>Skor</th><th>Level</th><th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($assessments as $a)
                    <tr>
                        <td>{{ $a->created_at->format('d/m/Y H:i') }}</td>
                        <td><strong>{{ $a->supplier->name }}</strong></td>
                        <td>{{ $a->lahan?->nama_kebun ?? '(kebun dihapus)' }}</td>
                        <td>{{ rtrim(rtrim(number_format($a->percentage, 2), '0'), '.') }}% ({{ $a->total_score }}/{{ $a->max_score }})</td>
                        <td>
                            <span class="chip {{ $a->level === 'Tinggi' ? 'ok' : ($a->level === 'Sedang' ? 'wa' : 'er') }}">{{ $a->level }}</span>
                        </td>
                        <td><a class="btn l" href="{{ route('officer.self-assessments.show', $a) }}">Lihat jawaban</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="mut">Belum ada self-assessment yang cocok.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pg">
            <span class="mut">{{ $assessments->total() }} formulir, halaman {{ $assessments->currentPage() }} dari {{ $assessments->lastPage() }}</span>
            <span>
                @if ($assessments->previousPageUrl())<a class="btn l" href="{{ $assessments->previousPageUrl() }}">Sebelumnya</a>@endif
                @if ($assessments->nextPageUrl())<a class="btn l" href="{{ $assessments->nextPageUrl() }}">Berikutnya</a>@endif
            </span>
        </div>
    </div>
@endsection

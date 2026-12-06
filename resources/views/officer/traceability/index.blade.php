@extends('layouts.management')

@section('title', 'Traceability TBS')

@section('content')
    <div class="hd">
        <div>
            <h1>Traceability TBS</h1>
            <p class="mut">Telusuri asal kebun, pemasok, perjalanan, dan penerimaan setiap batch TBS.</p>
        </div>
        <span class="pbi">Sustainability Officer</span>
    </div>

    @if ($errors->any())
        <div class="alert er" role="alert">
            <ul style="margin:0; padding-left:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid2" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));">
        <article class="card">
            <div class="mut">Total batch</div>
            <strong style="font-size:24px;">{{ $statistics['total'] }}</strong>
        </article>
        <article class="card">
            <div class="mut">Dalam perjalanan</div>
            <strong style="font-size:24px;">{{ $statistics['dalam_perjalanan'] }}</strong>
        </article>
        <article class="card">
            <div class="mut">Tiba di mill</div>
            <strong style="font-size:24px;">{{ $statistics['tiba_di_mill'] }}</strong>
        </article>
        <article class="card">
            <div class="mut">Terverifikasi</div>
            <strong style="font-size:24px;">{{ $statistics['terverifikasi'] }}</strong>
        </article>
    </div>

    <form method="GET" action="{{ route('officer.traceability.index') }}" class="bar" style="margin-top:16px;">
        <input
            type="text"
            name="search"
            value="{{ $filters['search'] ?? '' }}"
            maxlength="100"
            placeholder="Cari batch, kebun, atau pemasok"
            aria-label="Cari batch, kebun, atau pemasok"
        >
        <select name="status_pengiriman" aria-label="Filter status">
            <option value="">Semua status</option>
            @foreach (\App\Models\PengirimanTbs::STATUSES as $status => $label)
                <option value="{{ $status }}" @selected(($filters['status_pengiriman'] ?? '') === $status)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn">Terapkan filter</button>
        @if (($filters['search'] ?? '') !== '' || ($filters['status_pengiriman'] ?? '') !== '')
            <a href="{{ route('officer.traceability.index') }}" class="btn l">Reset</a>
        @endif
    </form>

    <section class="card">
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>Kode batch</th>
                        <th>Asal lahan</th>
                        <th>Pemasok</th>
                        <th>Tanggal panen</th>
                        <th>Berat (kg)</th>
                        <th>Status</th>
                        <th>Progres traceability</th>
                        <th>Legalitas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengirimanTbs as $pengiriman)
                        @php
                            $statusClass = match ($pengiriman->status_pengiriman) {
                                'terverifikasi' => 'ok',
                                'tiba_di_mill' => 'ok',
                                'dalam_perjalanan' => 'wa',
                                default => 'wa',
                            };
                            $supplier = $pengiriman->supplier ?? $pengiriman->lahan?->supplier;
                            $evaluation = $pengiriman->traceability_evaluation;
                        @endphp
                        <tr>
                            <td><strong>{{ $pengiriman->kode_batch }}</strong></td>
                            <td>{{ $pengiriman->lahan?->nama_kebun ?? 'Lahan tidak tersedia' }}</td>
                            <td>{{ $supplier?->name ?? 'Pemasok tidak tersedia' }}</td>
                            <td>{{ $pengiriman->tanggal_panen?->format('d/m/Y') }}</td>
                            <td>{{ number_format((float) $pengiriman->berat_tbs_kg, 2, ',', '.') }}</td>
                            <td>
                                <span class="chip {{ $statusClass }}">
                                    {{ \App\Models\PengirimanTbs::STATUSES[$pengiriman->status_pengiriman] ?? ucfirst($pengiriman->status_pengiriman) }}
                                </span>
                            </td>
                            <td>
                                @if ($evaluation['score'] !== null)
                                    <strong>{{ number_format($evaluation['score'], 2, ',', '.') }}%</strong>
                                    <div class="mut">{{ $evaluation['status'] }}</div>
                                @else
                                    <span class="chip wa">{{ $evaluation['status'] }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="chip {{ $pengiriman->supplier_operable ? 'ok' : 'er' }}">
                                    {{ $pengiriman->supplier_operable ? 'Memenuhi syarat' : 'Diblokir' }}
                                </span>
                            </td>
                            <td>
                                <a class="btn l" href="{{ route('officer.traceability.show', $pengiriman) }}">Lacak Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="mut">Belum ada data pengiriman TBS yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pg">
            <span class="mut">{{ $pengirimanTbs->total() }} batch, halaman {{ $pengirimanTbs->currentPage() }} dari {{ $pengirimanTbs->lastPage() }}</span>
            {{ $pengirimanTbs->links() }}
        </div>
    </section>
@endsection

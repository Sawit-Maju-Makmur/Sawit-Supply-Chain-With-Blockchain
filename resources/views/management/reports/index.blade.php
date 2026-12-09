@extends('layouts.management')

@section('title', 'Laporan Audit')

@section('content')
    <div class="hd">
        <div>
            <h1>Laporan audit</h1>
            <p class="mut">Ringkasan pemasok, keberlanjutan, traceability, dan dokumen untuk kebutuhan audit.</p>
        </div>
        <span class="pbi">PBI 17 · Sprint 2</span>
    </div>

    <section class="grid2" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));">
        <article class="card">
            <div class="mut">Total pemasok</div>
            <strong style="font-size:24px;">{{ $metrics['total_suppliers'] }}</strong>
        </article>
        <article class="card">
            <div class="mut">Pemasok kategori hijau</div>
            <strong style="font-size:24px;">{{ $metrics['green_percent'] }}%</strong>
        </article>
        <article class="card">
            <div class="mut">Batch terlacak penuh</div>
            <strong style="font-size:24px;">{{ $metrics['full_trace'] }}</strong>
        </article>
        <article class="card">
            <div class="mut">Dokumen kedaluwarsa ≤ 90 hari</div>
            <strong style="font-size:24px;">{{ $metrics['expiring_documents'] }}</strong>
        </article>
    </section>

    <form method="GET" action="{{ route('management.reports.index') }}" class="bar" style="margin-top:16px;">
        <label>
            <span class="mut">Dari tanggal</span>
            <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}">
        </label>
        <label>
            <span class="mut">Sampai tanggal</span>
            <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}">
        </label>
        <label>
            <span class="mut">Kategori assessment</span>
            <select id="category" name="category">
                @foreach (['Semua', 'Hijau', 'Kuning', 'Merah'] as $option)
                    <option value="{{ $option }}" @selected($filters['category'] === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="mut">Tipe pemasok</span>
            <select id="supplier_type" name="supplier_type">
                <option value="Semua" @selected($filters['supplier_type'] === 'Semua')>Semua tipe</option>
                @foreach (\App\Models\Supplier::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected($filters['supplier_type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn" type="submit">Terapkan filter</button>
        @if ($filters['date_from'] || $filters['date_to'] || $filters['category'] !== 'Semua' || $filters['supplier_type'] !== 'Semua')
            <a class="btn l" href="{{ route('management.reports.index') }}">Reset</a>
        @endif
    </form>

    @php
        $cards = [
            'suppliers' => ['Laporan pemasok', 'Identitas, lahan, status dokumen, dan riwayat perubahan status.'],
            'sustainability' => ['Laporan sustainability', 'Skor dan level self-assessment pemasok.'],
            'traceability' => ['Laporan traceability', 'Batch TBS, status pengiriman, hash transaksi, dan integritas blockchain.'],
            'expiry' => ['Laporan kedaluwarsa', 'Dokumen pemasok yang sudah atau akan kedaluwarsa dalam 90 hari.'],
        ];
    @endphp

    <section class="grid2">
        @foreach ($cards as $key => [$title, $description])
            <article class="card">
                <div class="hd">
                    <div>
                        <h3>{{ $title }}</h3>
                        <p class="mut">{{ $description }}</p>
                    </div>
                    <span class="chip ok">{{ count($reportData[$key]) }} data</span>
                </div>
                <div class="bar">
                    <a class="btn l" href="{{ route('management.reports.preview', array_merge(['report' => $key], $filters)) }}">Pratinjau</a>
                    <a class="btn" href="{{ route('management.reports.pdf', array_merge(['report' => $key], $filters)) }}">PDF</a>
                    <a class="btn l" href="{{ route('management.reports.excel', array_merge(['report' => $key], $filters)) }}">Excel</a>
                    <a class="btn l" href="{{ route('management.reports.print', array_merge(['report' => $key], $filters)) }}">Cetak</a>
                </div>
            </article>
        @endforeach
    </section>

    @if ($preview)
        <section class="card" id="preview">
            <div class="hd">
                <div>
                    <h2>{{ $cards[$preview][0] }}</h2>
                    <p class="mut">Pratinjau berdasarkan filter aktif.</p>
                </div>
                <span class="chip ok">{{ count($previewRows) }} data</span>
            </div>

            <div class="tw">
                <table>
                    @if ($preview === 'suppliers')
                        <thead>
                            <tr><th>Pemasok</th><th>Tipe</th><th>Kabupaten</th><th>Lahan / Luas</th><th>Status</th><th>Dokumen</th><th>Perubahan status terakhir</th><th>Diubah oleh</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($previewRows as $row)
                                @php
                                    $statusClass = match ($row['status_key']) {
                                        'active' => 'ok',
                                        'inactive' => 'er',
                                        default => 'wa',
                                    };
                                    $documentClass = match ($row['documents']) {
                                        'Lengkap' => 'ok',
                                        'Sebagian' => 'wa',
                                        default => 'er',
                                    };
                                @endphp
                                <tr>
                                    <td><strong>{{ $row['name'] }}</strong></td>
                                    <td>{{ $row['type'] }}</td>
                                    <td>{{ $row['regency'] }}</td>
                                    <td>{{ $row['lands'] }} / {{ number_format($row['area'], 2, ',', '.') }} ha</td>
                                    <td><span class="chip {{ $statusClass }}">{{ $row['status'] }}</span></td>
                                    <td><span class="chip {{ $documentClass }}">{{ $row['documents'] }}</span></td>
                                    <td>{{ $row['status_change'] }}</td>
                                    <td>{{ $row['status_changed_by'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="mut">Tidak ada pemasok yang cocok dengan filter.</td></tr>
                            @endforelse
                        </tbody>
                    @elseif ($preview === 'sustainability')
                        <thead>
                            <tr><th>Pemasok</th><th>Tipe</th><th>Level</th><th>Skor</th><th>Kategori</th><th>Kelayakan</th><th>Tanggal assessment</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($previewRows as $row)
                                @php $categoryClass = ['Hijau' => 'ok', 'Kuning' => 'wa', 'Merah' => 'er'][$row['category']]; @endphp
                                <tr>
                                    <td>{{ $row['name'] }}</td>
                                    <td>{{ $row['type'] }}</td>
                                    <td>{{ $row['level'] }}</td>
                                    <td>{{ number_format($row['score'], 2, ',', '.') }}%</td>
                                    <td><span class="chip {{ $categoryClass }}">{{ $row['category'] }}</span></td>
                                    <td>{{ $row['eligibility'] }}</td>
                                    <td>{{ $row['verified_at'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="mut">Tidak ada assessment yang cocok dengan filter.</td></tr>
                            @endforelse
                        </tbody>
                    @elseif ($preview === 'traceability')
                        <thead>
                            <tr><th>Batch</th><th>Pemasok</th><th>Tipe</th><th>Lahan / Kabupaten</th><th>Komoditas / Berat</th><th>Status</th><th>Hash transaksi</th><th>Integritas</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($previewRows as $row)
                                @php $integrityClass = ['Valid' => 'ok', 'Menunggu' => 'wa', 'Rusak' => 'er'][$row['integrity']]; @endphp
                                <tr>
                                    <td><strong>{{ $row['batch'] }}</strong></td>
                                    <td>{{ $row['supplier'] }}</td>
                                    <td>{{ $row['type'] }}</td>
                                    <td>{{ $row['land'] }}<br><span class="mut">{{ $row['regency'] }}</span></td>
                                    <td>{{ $row['commodity'] }} / {{ number_format($row['weight'], 2, ',', '.') }} kg</td>
                                    <td>{{ $row['shipment_status'] }}<br><span class="mut">{{ $row['mill_status'] }}</span></td>
                                    <td style="max-width:180px;word-break:break-all;">{{ $row['hash'] }}</td>
                                    <td><span class="chip {{ $integrityClass }}">{{ $row['integrity'] }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="mut">Belum ada batch yang cocok dengan filter.</td></tr>
                            @endforelse
                        </tbody>
                    @else
                        <thead>
                            <tr><th>Pemasok</th><th>Dokumen</th><th>Status dokumen</th><th>Nomor</th><th>Lahan</th><th>Kedaluwarsa</th><th>Sisa hari</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($previewRows as $row)
                                @php $expiryClass = $row['status'] === 'Kedaluwarsa' ? 'er' : 'wa'; @endphp
                                <tr>
                                    <td>{{ $row['name'] }}</td>
                                    <td>{{ $row['document_type'] }}</td>
                                    <td>{{ $row['document_status'] }}</td>
                                    <td>{{ $row['document_number'] }}</td>
                                    <td>{{ $row['land'] }}</td>
                                    <td>{{ $row['expiry_date'] }}</td>
                                    <td>{{ $row['remaining_days'] }}</td>
                                    <td><span class="chip {{ $expiryClass }}">{{ $row['status'] }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="mut">Tidak ada dokumen yang kedaluwarsa dalam rentang ini.</td></tr>
                            @endforelse
                        </tbody>
                    @endif
                </table>
            </div>
        </section>
    @endif
@endsection

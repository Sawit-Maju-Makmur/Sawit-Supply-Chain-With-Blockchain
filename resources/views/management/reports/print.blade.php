<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ['suppliers' => 'Laporan Pemasok', 'sustainability' => 'Laporan Sustainability', 'traceability' => 'Laporan Traceability', 'expiry' => 'Laporan Kedaluwarsa'][$report] }}</title>
    <style>
        :root { --primary: #00603a; --text: #123427; --muted: #5a6f65; --border: #dfeae3; --soft: #f1faf5; }
        body { margin: 24px; color: var(--text); font: 12px/1.5 "Segoe UI", Arial, sans-serif; }
        header { padding-bottom: 12px; border-bottom: 3px double var(--primary); text-align: center; }
        h1 { margin: 0 0 4px; font-size: 21px; }
        h2 { margin: 18px 0 8px; font-size: 15px; }
        .meta, .metrics { display: flex; justify-content: space-between; gap: 12px; margin: 12px 0; }
        .metrics div { flex: 1; padding: 8px; border: 1px solid var(--border); background: var(--soft); }
        .filters { padding: 8px; border: 1px solid var(--border); background: var(--soft); }
        table { width: 100%; margin-top: 12px; border-collapse: collapse; }
        th, td { padding: 7px; border: 1px solid var(--border); text-align: left; vertical-align: top; }
        th { background: var(--primary); color: #fff; font-size: 10px; text-transform: uppercase; }
        .hash { max-width: 200px; word-break: break-all; }
        .signatures { display: flex; justify-content: space-between; gap: 24px; margin-top: 42px; }
        .signatures div { width: 30%; padding-top: 6px; border-top: 1px solid var(--text); text-align: center; }
        @media print { @page { size: A4 landscape; margin: 12mm; } .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    @php
        $titles = [
            'suppliers' => 'Laporan Pemasok',
            'sustainability' => 'Laporan Sustainability',
            'traceability' => 'Laporan Traceability',
            'expiry' => 'Laporan Kedaluwarsa',
        ];
    @endphp
    <header>
        <h1>SIPS Sawit</h1>
        <p>Sistem Informasi Evaluasi Pemasok Berkelanjutan pada Rantai Pasok Kelapa Sawit</p>
        <strong>{{ $titles[$report] }}</strong>
    </header>

    <div class="meta">
        <strong>PBI 17 · Sprint 2</strong>
        <span>Tanggal cetak: {{ now()->format('d/m/Y H:i') }}</span>
    </div>
    <div class="filters">
        Periode: {{ $filters['date_from'] ?: 'Semua' }} s/d {{ $filters['date_to'] ?: 'Semua' }} |
        Kategori: {{ $filters['category'] }} |
        Tipe pemasok: {{ $filters['supplier_type'] }}
    </div>
    <div class="metrics">
        <div>Total pemasok: <strong>{{ $metrics['total_suppliers'] }}</strong></div>
        <div>Kategori hijau: <strong>{{ $metrics['green_percent'] }}%</strong></div>
        <div>Batch terlacak penuh: <strong>{{ $metrics['full_trace'] }}</strong></div>
        <div>Dokumen kedaluwarsa ≤ 90 hari: <strong>{{ $metrics['expiring_documents'] }}</strong></div>
    </div>

    @if ($report === 'suppliers')
        <table>
            <thead><tr><th>Pemasok</th><th>Tipe</th><th>Kabupaten</th><th>Lahan</th><th>Luas ha</th><th>Status</th><th>Dokumen</th><th>Perubahan status</th><th>Diubah oleh</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr><td>{{ $row['name'] }}</td><td>{{ $row['type'] }}</td><td>{{ $row['regency'] }}</td><td>{{ $row['lands'] }}</td><td>{{ number_format($row['area'], 2, ',', '.') }}</td><td>{{ $row['status'] }}</td><td>{{ $row['documents'] }}</td><td>{{ $row['status_change'] }}</td><td>{{ $row['status_changed_by'] }}</td></tr>
                @empty
                    <tr><td colspan="9">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($report === 'sustainability')
        <table>
            <thead><tr><th>Pemasok</th><th>Tipe</th><th>Level</th><th>Skor</th><th>Kategori</th><th>Kelayakan</th><th>Tanggal assessment</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr><td>{{ $row['name'] }}</td><td>{{ $row['type'] }}</td><td>{{ $row['level'] }}</td><td>{{ number_format($row['score'], 2, ',', '.') }}%</td><td>{{ $row['category'] }}</td><td>{{ $row['eligibility'] }}</td><td>{{ $row['verified_at'] }}</td></tr>
                @empty
                    <tr><td colspan="7">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($report === 'traceability')
        <table>
            <thead><tr><th>Batch</th><th>Pemasok</th><th>Tipe</th><th>Lahan</th><th>Kabupaten</th><th>Komoditas</th><th>Berat kg</th><th>Status pengiriman</th><th>Status mill</th><th>Hash transaksi</th><th>Integritas</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr><td>{{ $row['batch'] }}</td><td>{{ $row['supplier'] }}</td><td>{{ $row['type'] }}</td><td>{{ $row['land'] }}</td><td>{{ $row['regency'] }}</td><td>{{ $row['commodity'] }}</td><td>{{ number_format($row['weight'], 2, ',', '.') }}</td><td>{{ $row['shipment_status'] }}</td><td>{{ $row['mill_status'] }}</td><td class="hash">{{ $row['hash'] }}</td><td>{{ $row['integrity'] }}</td></tr>
                @empty
                    <tr><td colspan="11">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table>
            <thead><tr><th>Pemasok</th><th>Dokumen</th><th>Status dokumen</th><th>Nomor</th><th>Lahan</th><th>Kedaluwarsa</th><th>Sisa hari</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr><td>{{ $row['name'] }}</td><td>{{ $row['document_type'] }}</td><td>{{ $row['document_status'] }}</td><td>{{ $row['document_number'] }}</td><td>{{ $row['land'] }}</td><td>{{ $row['expiry_date'] }}</td><td>{{ $row['remaining_days'] }}</td><td>{{ $row['status'] }}</td></tr>
                @empty
                    <tr><td colspan="8">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="signatures"><div>Disiapkan oleh</div><div>Diperiksa oleh</div><div>Disahkan oleh</div></div>
    <button class="no-print" type="button" onclick="window.print()">Cetak laporan</button>
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>

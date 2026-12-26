<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ strtoupper(str_replace('_', ' ', $report_type)) }} - {{ $report_number }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 11px; color: #12261C; margin: 20px; line-height: 1.4; }
        .header-tbl { width: 100%; border-bottom: 2px solid #1F7A4F; padding-bottom: 10px; margin-bottom: 15px; }
        .title { font-size: 18px; font-weight: bold; color: #1F7A4F; margin: 0; }
        .sub { font-size: 10px; color: #5D7066; margin-top: 2px; }
        .meta-box { background: #F6F7F2; border: 1px solid #DFE7E2; padding: 10px 14px; border-radius: 6px; margin-bottom: 15px; }
        .meta-grid { width: 100%; font-size: 10.5px; }
        .summary-box { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .summary-box td { border: 1px solid #DFE7E2; padding: 6px 10px; font-size: 10.5px; }
        .summary-box th { background: #E2F2E9; color: #1F7A4F; border: 1px solid #DFE7E2; padding: 6px 10px; text-align: left; font-size: 10.5px; }
        .data-tbl { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 10px; }
        .data-tbl th { background: #1F7A4F; color: #ffffff; padding: 7px 6px; text-align: left; font-weight: bold; border: 1px solid #1F7A4F; }
        .data-tbl td { padding: 6px; border: 1px solid #DFE7E2; }
        .data-tbl tr:nth-child(even) { background: #FAFCF9; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: bold; }
        .badge-green { background: #E2F2E9; color: #1F7A4F; }
        .badge-red { background: #FBE4E4; color: #B83232; }
        .badge-yellow { background: #FCEFD3; color: #A8670A; }
        .footer { position: fixed; bottom: 0px; left: 0px; right: 0px; height: 30px; border-top: 1px solid #DFE7E2; font-size: 9px; color: #5D7066; padding-top: 5px; }
        .page-num:after { content: counter(page); }
        .disclaimer-box { background: #FFFBEB; border: 1px solid #FDE68A; padding: 8px 12px; border-radius: 6px; margin-top: 15px; font-size: 9.5px; color: #92400E; }
    </style>
</head>
<body>

    <!-- Header Dokumen Audit -->
    <table class="header-tbl">
        <tr>
            <td style="width: 70%;">
                <h1 class="title">SIPS SAWIT - LAPORAN AUDIT RESMI</h1>
                <p class="sub">Sistem Evaluasi Pemasok Kelapa Sawit Berkelanjutan (Kepatuhan NDPE, ISPO, &amp; RSPO)</p>
            </td>
            <td style="width: 30%; text-align: right;">
                <strong>{{ $report_number }}</strong><br>
                <span class="sub">Tgl Cetak: {{ $generated_at->translatedFormat('d F Y H:i') }} WIB</span>
            </td>
        </tr>
    </table>

    <!-- Metadata Parameter Audit -->
    <div class="meta-box">
        <table class="meta-grid">
            <tr>
                <td style="width: 25%;"><strong>Jenis Laporan:</strong> {{ strtoupper(str_replace('_', ' ', $report_type)) }}</td>
                <td style="width: 25%;"><strong>Filter Tipe:</strong> {{ ucfirst($filters['type']) }}</td>
                <td style="width: 25%;"><strong>Filter Status:</strong> {{ ucfirst($filters['status']) }}</td>
                <td style="width: 25%;"><strong>Dibuat Oleh:</strong> {{ $creator->name }} ({{ ucfirst($creator->role) }})</td>
            </tr>
            @if(!empty($filters['start_date']) || !empty($filters['end_date']))
            <tr>
                <td colspan="4" style="padding-top: 4px;">
                    <strong>Rentang Periode Tanggal:</strong>
                    {{ $filters['start_date'] ? \Carbon\Carbon::parse($filters['start_date'])->format('d/m/Y') : 'Awal' }} s/d {{ $filters['end_date'] ? \Carbon\Carbon::parse($filters['end_date'])->format('d/m/Y') : 'Sekarang' }}
                </td>
            </tr>
            @endif
        </table>
    </div>

    <!-- Ringkasan Eksekutif -->
    <h3 style="color: #1F7A4F; margin-bottom: 6px; font-size: 12px;">I. RINGKASAN AGREGAT AUDIT</h3>
    <table class="summary-box">
        <tr>
            <th>Total Pemasok</th>
            <td>{{ $summary['total_suppliers'] }} Pemasok (Aktif: {{ $summary['active_suppliers'] }}, Nonaktif: {{ $summary['inactive_suppliers'] }})</td>
            <th>Total Lahan &amp; Luas</th>
            <td>{{ $summary['total_luas_ha'] }} Hektare ({{ $summary['total_lahan'] }} Bidang)</td>
        </tr>
        <tr>
            <th>Kepatuhan Poligon GPS</th>
            <td>{{ $summary['mapped_lahan'] }} Bidang Terpetakan ({{ $summary['mapped_percentage'] }}%)</td>
            <th>Dokumen Legalitas</th>
            <td>{{ $summary['approved_docs'] }} Disetujui / {{ $summary['total_docs'] }} Total ({{ $summary['pending_docs'] }} Menunggu)</td>
        </tr>
        <tr>
            <th>Rata-rata Skor NDPE</th>
            <td>{{ $summary['avg_score_percentage'] }}% ({{ $summary['high_compliance_count'] }} Pemasok Kategori Tinggi / Hijau)</td>
            <th>Kerangka Standar</th>
            <td>{{ $summary['framework_version'] }}</td>
        </tr>
    </table>

    <!-- Tabel Rinci -->
    <h3 style="color: #1F7A4F; margin-bottom: 6px; font-size: 12px;">II. DAFTAR RINCI EVALUASI PEMASOK</h3>
    <table class="data-tbl">
        <thead>
            @if($report_type === 'sustainability_report')
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: 20%;">Pemasok</th>
                    <th style="width: 10%;">Tipe</th>
                    <th style="width: 14%;">Kabupaten</th>
                    <th style="width: 10%;">Status</th>
                    <th style="width: 12%;">Level Kepatuhan</th>
                    <th style="width: 10%;">Skor NDPE</th>
                    <th style="width: 20%;">Verifikasi Legalitas &amp; Sertifikasi</th>
                </tr>
            @else
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: 22%;">Pemasok</th>
                    <th style="width: 10%;">Tipe</th>
                    <th style="width: 14%;">Kabupaten</th>
                    <th style="width: 10%;">Status</th>
                    <th style="width: 10%;">Tgl Daftar</th>
                    <th style="width: 12%;">Lahan (Ha)</th>
                    <th style="width: 18%;">Dokumen Legalitas</th>
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse($suppliers as $idx => $supplier)
                @php
                    $assessment = $supplier->selfAssessments->first();
                    $lahanCount = $supplier->lahans->count();
                    $luasHa = round($supplier->lahans->sum('luas_ha'), 2);
                    $docsApproved = $supplier->lahans->flatMap->documents->where('status', 'approved')->count();
                    $docsTotal = $supplier->lahans->flatMap->documents->count();
                @endphp
                @if($report_type === 'sustainability_report')
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td><strong>{{ $supplier->name }}</strong></td>
                        <td style="text-transform: capitalize;">{{ $supplier->type }}</td>
                        <td>{{ $supplier->regency ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $supplier->status === 'active' ? 'badge-green' : ($supplier->status === 'inactive' ? 'badge-red' : 'badge-yellow') }}">
                                {{ ucfirst($supplier->status) }}
                            </span>
                        </td>
                        <td>
                            @if($assessment)
                                <span class="badge {{ strtolower($assessment->level) === 'tinggi' ? 'badge-green' : (strtolower($assessment->level) === 'sedang' ? 'badge-yellow' : 'badge-red') }}">
                                    {{ $assessment->level }}
                                </span>
                            @else
                                <span style="color: #999;">Belum dinilai</span>
                            @endif
                        </td>
                        <td>{{ $assessment ? $assessment->percentage . '%' : '-' }}</td>
                        <td>{{ $docsApproved }}/{{ $docsTotal }} Berkas Sah ({{ $assessment && $assessment->level === 'Tinggi' ? 'ISPO Ready' : 'Perlu Audit' }})</td>
                    </tr>
                @else
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td><strong>{{ $supplier->name }}</strong></td>
                        <td style="text-transform: capitalize;">{{ $supplier->type }}</td>
                        <td>{{ $supplier->regency ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $supplier->status === 'active' ? 'badge-green' : ($supplier->status === 'inactive' ? 'badge-red' : 'badge-yellow') }}">
                                {{ ucfirst($supplier->status) }}
                            </span>
                        </td>
                        <td>{{ $supplier->created_at ? $supplier->created_at->format('d/m/Y') : '-' }}</td>
                        <td>{{ $luasHa }} Ha ({{ $lahanCount }} Bidang)</td>
                        <td>{{ $docsApproved }} Disetujui dari {{ $docsTotal }} Dokumen</td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; color: #777; padding: 15px;">
                        Tidak ada data pemasok yang cocok dengan parameter filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Ringkasan Panen & Integritas Catatan Berantai -->
    <div class="disclaimer-box">
        <strong>Ringkasan Panen &amp; Integritas Catatan Berantai:</strong><br>
        &bull; <em>Volume Panen &amp; Batch (PBI 12):</em> {{ $unavailable['harvest_volume'] }}<br>
        &bull; <em>Integritas Catatan Digital Berantai (Hash-Chain):</em> {{ $unavailable['blockchain_ledger'] }}
    </div>

    <!-- Footer Dokumen -->
    <table class="footer" style="width: 100%;">
        <tr>
            <td style="width: 50%;">SIPS Sawit Audit Trail &bull; Rahasia untuk Keperluan Manajemen &amp; Audit Resmi</td>
            <td style="width: 50%; text-align: right;">Halaman <span class="page-num"></span></td>
        </tr>
    </table>

</body>
</html>

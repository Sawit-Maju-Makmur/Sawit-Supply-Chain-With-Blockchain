<?php

namespace App\Services\Management;

use App\Models\Document;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\ReportLog;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BlockchainService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /**
     * Susun seluruh data laporan sesuai filter dan kriteria audit.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function buildReportData(string $reportType, array $filters = []): array
    {
        $type = $filters['type'] ?? 'all';
        $status = $filters['status'] ?? 'all';
        $startDate = !empty($filters['start_date']) ? Carbon::parse($filters['start_date'])->startOfDay() : null;
        $endDate = !empty($filters['end_date']) ? Carbon::parse($filters['end_date'])->endOfDay() : null;

        // Base query Supplier (identik dengan PBI 9 & 16)
        $supplierQuery = Supplier::query();

        if ($type !== 'all' && in_array($type, ['mandiri', 'plasma', 'perusahaan'], true)) {
            $supplierQuery->where('type', $type);
        }
        if ($status !== 'all' && in_array($status, ['draft', 'active', 'inactive'], true)) {
            $supplierQuery->where('status', $status);
        }
        if ($startDate !== null && $endDate !== null) {
            $supplierQuery->whereBetween('created_at', [$startDate, $endDate]);
        } elseif ($startDate !== null) {
            $supplierQuery->where('created_at', '>=', $startDate);
        } elseif ($endDate !== null) {
            $supplierQuery->where('created_at', '<=', $endDate);
        }

        // Ambil data dengan Eager Loading untuk mencegah N+1
        $suppliers = (clone $supplierQuery)
            ->with([
                'lahans.documents',
                'selfAssessments' => fn($q) => $q->latest()->limit(1),
            ])
            ->orderBy('name')
            ->get();

        // 1. Ringkasan Agregat
        $totalSuppliers = $suppliers->count();
        $activeSuppliers = $suppliers->where('status', 'active')->count();
        $inactiveSuppliers = $suppliers->where('status', 'inactive')->count();
        $draftSuppliers = $suppliers->where('status', 'draft')->count();

        $allLahans = $suppliers->flatMap->lahans;
        $totalLahanCount = $allLahans->count();
        $totalLuasHa = round($allLahans->sum('luas_ha'), 2);
        $mappedLahanCount = $allLahans->filter(function ($l) {
            return !empty($l->polygon_coordinates) && $l->polygon_coordinates !== '[]';
        })->count();

        $allDocs = $allLahans->flatMap->documents;
        $totalDocsCount = $allDocs->count();
        $approvedDocsCount = $allDocs->where('status', 'approved')->count();
        $pendingDocsCount = $allDocs->where('status', 'pending')->count();
        $rejectedDocsCount = $allDocs->where('status', 'rejected')->count();

        // Dokumen kedaluwarsa <= 90 hari
        $expiringSoonDocs = $allDocs->filter(function ($doc) {
            if ($doc->status !== 'approved' || empty($doc->expires_at)) {
                return false;
            }
            $exp = Carbon::parse($doc->expires_at);
            return $exp->isFuture() && $exp->diffInDays(now()) <= 90;
        });

        // Skor Kepatuhan
        $latestAssessments = $suppliers->map->selfAssessments->filter()->map->first()->filter();
        $highComplianceCount = $latestAssessments->filter(fn($a) => strtolower($a->level ?? '') === 'tinggi')->count();
        $mediumComplianceCount = $latestAssessments->filter(fn($a) => strtolower($a->level ?? '') === 'sedang')->count();
        $lowComplianceCount = $latestAssessments->filter(fn($a) => strtolower($a->level ?? '') === 'rendah')->count();
        $avgScorePercentage = $latestAssessments->count() > 0 ? round($latestAssessments->avg('percentage'), 2) : 0;

        $harvestCount = Harvest::count();
        $harvestTon = round((float) Harvest::sum('jumlah_kg') / 1000, 2);
        $chainSummary = (new BlockchainService())->verifyChain();

        $harvestSummaryText = $harvestCount > 0
            ? sprintf('%d batch panen tercatat (%s ton)', $harvestCount, number_format($harvestTon, 2, ',', '.'))
            : 'Belum ada data panen tercatat.';

        $ledgerSummaryText = $chainSummary['total'] > 0
            ? sprintf(
                'Catatan digital berantai (hash-chain) SIPS Sawit: %d cocok, %d berubah, %d belum tercatat dalam rantai (dari %d panen).',
                $chainSummary['matched'],
                $chainSummary['tampered'],
                $chainSummary['unrecorded'],
                $chainSummary['total']
            )
            : 'Catatan digital berantai (hash-chain) aktif; belum ada transaksi panen tercatat.';

        return [
            'report_type' => $reportType,
            'report_number' => $this->generateReportNumber($reportType),
            'generated_at' => now(),
            'filters' => [
                'type' => $type,
                'status' => $status,
                'start_date' => $filters['start_date'] ?? null,
                'end_date' => $filters['end_date'] ?? null,
            ],
            'summary' => [
                'total_suppliers' => $totalSuppliers,
                'active_suppliers' => $activeSuppliers,
                'inactive_suppliers' => $inactiveSuppliers,
                'draft_suppliers' => $draftSuppliers,
                'total_lahan' => $totalLahanCount,
                'total_luas_ha' => $totalLuasHa,
                'mapped_lahan' => $mappedLahanCount,
                'mapped_percentage' => $totalLahanCount > 0 ? round(($mappedLahanCount / $totalLahanCount) * 100, 1) : 0,
                'total_docs' => $totalDocsCount,
                'approved_docs' => $approvedDocsCount,
                'pending_docs' => $pendingDocsCount,
                'rejected_docs' => $rejectedDocsCount,
                'expiring_soon_docs_count' => $expiringSoonDocs->count(),
                'high_compliance_count' => $highComplianceCount,
                'medium_compliance_count' => $mediumComplianceCount,
                'low_compliance_count' => $lowComplianceCount,
                'avg_score_percentage' => $avgScorePercentage,
                'framework_version' => 'SCRUM-25 (15 Indikator NDPE)',
            ],
            'suppliers' => $suppliers,
            'expiring_docs' => $expiringSoonDocs,
            'unavailable' => [
                'harvest_volume' => $harvestSummaryText,
                'blockchain_ledger' => $ledgerSummaryText,
            ],
        ];
    }

    /**
     * Render data ke berkas PDF (A4 Landscape).
     */
    public function exportPdf(array $reportData, User $creator): \Illuminate\Http\Response
    {
        $reportData['creator'] = $creator;

        $pdf = Pdf::loadView('management.reports-mine.pdf', $reportData)
            ->setPaper('a4', 'landscape')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false);

        $fileName = $this->resolveFileName($reportData['report_type'], 'pdf');

        // Catat riwayat audit laporan
        $this->logReportGeneration(
            $reportData['report_number'],
            $reportData['report_type'],
            'pdf',
            $reportData['filters'],
            $creator->id,
            $fileName,
            $reportData['summary']['total_suppliers']
        );

        return $pdf->download($fileName);
    }

    /**
     * Render data ke berkas Excel (.xlsx) dengan formula injection sanitization.
     */
    public function exportExcel(array $reportData, User $creator): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Audit');

        // Judul & Header Laporan
        $sheet->setCellValue('A1', 'SIPS SAWIT - SISTEM EVALUASI PEMASOK KELAPA SAWIT');
        $sheet->setCellValue('A2', strtoupper(str_replace('_', ' ', $reportData['report_type'])));
        $sheet->setCellValue('A3', 'Nomor Laporan: ' . $reportData['report_number'] . ' | Tanggal: ' . now()->translatedFormat('d F Y H:i'));
        $sheet->setCellValue('A4', 'Dibuat Oleh: ' . $this->sanitizeForExcel($creator->name) . ' | Filter Tipe: ' . ucfirst($reportData['filters']['type']) . ' | Status: ' . ucfirst($reportData['filters']['status']));

        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A3:A4')->getFont()->setSize(10)->getColor()->setRGB('555555');

        // Ringkasan Baris 6-8
        $sheet->setCellValue('A6', 'RINGKASAN AUDIT');
        $sheet->setCellValue('A7', 'Total Pemasok: ' . $reportData['summary']['total_suppliers']);
        $sheet->setCellValue('C7', 'Pemasok Aktif: ' . $reportData['summary']['active_suppliers']);
        $sheet->setCellValue('E7', 'Total Luas (Ha): ' . $reportData['summary']['total_luas_ha']);
        $sheet->setCellValue('A8', 'Dokumen Disetujui: ' . $reportData['summary']['approved_docs']);
        $sheet->setCellValue('C8', 'Rata-rata Skor: ' . $reportData['summary']['avg_score_percentage'] . '%');
        $sheet->setCellValue('E8', 'Kategori Tinggi: ' . $reportData['summary']['high_compliance_count']);
        $sheet->getStyle('A6')->getFont()->setBold(true);

        // Header Kolom Tabel Rinci Baris 10
        if ($reportData['report_type'] === 'sustainability_report') {
            $headers = ['No', 'Nama Pemasok', 'Tipe', 'Wilayah / Kabupaten', 'Status Pemasok', 'Level Kepatuhan', 'Skor NDPE (%)', 'Jml Bidang Lahan', 'Kesiapan Sertifikasi', 'Verifikasi Dokumen Lingkungan'];
        } else {
            $headers = ['No', 'Nama Pemasok', 'Tipe', 'Wilayah / Kabupaten', 'Status', 'Tanggal Daftar', 'Jml Lahan', 'Total Luas (Ha)', 'Poligon GPS', 'Status Legalitas'];
        }

        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '10', $header);
            $col++;
        }

        $lastCol = chr(ord('A') + count($headers) - 1);
        $sheet->getStyle("A10:{$lastCol}10")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F7A4F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Isi Data Tabel
        $row = 11;
        $no = 1;

        foreach ($reportData['suppliers'] as $supplier) {
            $assessment = $supplier->selfAssessments->first();
            $lahanCount = $supplier->lahans->count();
            $luasHa = round($supplier->lahans->sum('luas_ha'), 2);
            $hasPolygon = $supplier->lahans->contains(fn($l) => !empty($l->polygon_coordinates) && $l->polygon_coordinates !== '[]');
            $docsApproved = $supplier->lahans->flatMap->documents->where('status', 'approved')->count();
            $docsTotal = $supplier->lahans->flatMap->documents->count();

            if ($reportData['report_type'] === 'sustainability_report') {
                $sheet->setCellValue('A' . $row, $no);
                $sheet->setCellValue('B' . $row, $this->sanitizeForExcel($supplier->name));
                $sheet->setCellValue('C' . $row, ucfirst($supplier->type));
                $sheet->setCellValue('D' . $row, $this->sanitizeForExcel($supplier->regency ?? '-'));
                $sheet->setCellValue('E' . $row, ucfirst($supplier->status));
                $sheet->setCellValue('F' . $row, $assessment ? $assessment->level : 'Belum dinilai');
                $sheet->setCellValue('G' . $row, $assessment ? $assessment->percentage . '%' : '-');
                $sheet->setCellValue('H' . $row, $lahanCount . ' Bidang');
                $sheet->setCellValue('I' . $row, $assessment && $assessment->level === 'Tinggi' ? 'Siap Sertifikasi ISPO' : 'Perlu Pendampingan');
                $sheet->setCellValue('J' . $row, "{$docsApproved}/{$docsTotal} Dokumen Terverifikasi");
            } else {
                $sheet->setCellValue('A' . $row, $no);
                $sheet->setCellValue('B' . $row, $this->sanitizeForExcel($supplier->name));
                $sheet->setCellValue('C' . $row, ucfirst($supplier->type));
                $sheet->setCellValue('D' . $row, $this->sanitizeForExcel($supplier->regency ?? '-'));
                $sheet->setCellValue('E' . $row, ucfirst($supplier->status));
                $sheet->setCellValue('F' . $row, $supplier->created_at ? $supplier->created_at->format('d/m/Y') : '-');
                $sheet->setCellValue('G' . $row, $lahanCount);
                $sheet->setCellValue('H' . $row, $luasHa);
                $sheet->setCellValue('I' . $row, $hasPolygon ? 'Lengkap' : 'Belum');
                $sheet->setCellValue('J' . $row, "{$docsApproved} Disetujui / {$docsTotal}");
            }

            $no++;
            $row++;
        }

        // Ringkasan Panen & Integritas Catatan Berantai
        $row++;
        $sheet->setCellValue('A' . $row, 'RINGKASAN PANEN & INTEGRITAS CATATAN BERANTAI:');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(10);
        $row++;
        $sheet->setCellValue('A' . $row, '1. Ringkasan Panen TBS: ' . $reportData['unavailable']['harvest_volume']);
        $row++;
        $sheet->setCellValue('A' . $row, '2. Integritas Catatan Digital Berantai: ' . $reportData['unavailable']['blockchain_ledger']);

        // Auto-width kolom
        foreach (range('A', $lastCol) as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        $fileName = $this->resolveFileName($reportData['report_type'], 'xlsx');

        // Catat riwayat audit laporan
        $this->logReportGeneration(
            $reportData['report_number'],
            $reportData['report_type'],
            'xlsx',
            $reportData['filters'],
            $creator->id,
            $fileName,
            $reportData['summary']['total_suppliers']
        );

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Sanitasi sel string untuk mencegah CSV / Excel Formula Injection.
     */
    public function sanitizeForExcel(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $firstChar = substr($value, 0, 1);
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Masking data sensitif NIK / NPWP untuk privasi audit.
     */
    public function maskSensitive(?string $value): string
    {
        if (empty($value)) {
            return '-';
        }
        $len = strlen($value);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }
        return str_repeat('*', $len - 4) . substr($value, -4);
    }

    protected function generateReportNumber(string $reportType): string
    {
        $prefix = match ($reportType) {
            'sustainability_report' => 'SUS',
            'compliance_report' => 'CMP',
            default => 'SUP',
        };

        return sprintf('RPT-%s-%s-%s', $prefix, now()->format('Ymd'), strtoupper(Str::random(4)));
    }

    protected function resolveFileName(string $reportType, string $format): string
    {
        return sprintf('laporan_%s_%s.%s', $reportType, now()->format('Ymd_His'), $format);
    }

    protected function logReportGeneration(
        string $reportNumber,
        string $reportType,
        string $format,
        array $filters,
        int $userId,
        string $fileName,
        int $recordCount
    ): void {
        ReportLog::create([
            'report_number' => $reportNumber,
            'report_type' => $reportType,
            'format' => $format,
            'filters' => $filters,
            'user_id' => $userId,
            'file_name' => $fileName,
            'record_count' => $recordCount,
        ]);
    }
}

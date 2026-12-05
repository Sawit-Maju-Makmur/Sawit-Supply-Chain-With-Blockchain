<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\PengirimanTbs;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditReportController extends Controller
{
    private const VALID_REPORTS = ['suppliers', 'sustainability', 'traceability', 'expiry'];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $data = $this->buildData($filters);
        $preview = $request->query('preview');

        abort_if($preview !== null && ! in_array($preview, self::VALID_REPORTS, true), 404);

        return view('management.reports.index', [
            'filters' => $filters,
            'metrics' => $data['metrics'],
            'reportData' => $data,
            'preview' => $preview,
            'previewRows' => $preview ? $data[$preview] : [],
        ]);
    }

    public function preview(Request $request, string $report): View
    {
        $this->validateReport($report);
        $filters = $this->filters($request);
        $data = $this->buildData($filters);

        return view('management.reports.index', [
            'filters' => $filters,
            'metrics' => $data['metrics'],
            'reportData' => $data,
            'preview' => $report,
            'previewRows' => $data[$report],
        ]);
    }

    public function pdf(Request $request, string $report)
    {
        $this->validateReport($report);
        $filters = $this->filters($request);

        if (! class_exists(Pdf::class)) {
            return redirect()->route('management.reports.print', array_merge(
                ['report' => $report],
                $filters,
            ));
        }

        $data = $this->buildData($filters);
        $pdf = Pdf::loadView('management.reports.print', [
            'report' => $report,
            'filters' => $filters,
            'metrics' => $data['metrics'],
            'rows' => $data[$report],
        ]);

        return $pdf->download($this->filename($report, 'pdf'));
    }

    public function print(Request $request, string $report): View
    {
        $this->validateReport($report);
        $filters = $this->filters($request);
        $data = $this->buildData($filters);

        return view('management.reports.print', [
            'report' => $report,
            'filters' => $filters,
            'metrics' => $data['metrics'],
            'rows' => $data[$report],
        ]);
    }

    public function excel(Request $request, string $report): StreamedResponse
    {
        $this->validateReport($report);
        $filters = $this->filters($request);
        $data = $this->buildData($filters);
        $headers = $this->headers($report);
        $rows = $data[$report];
        $fileName = $this->filename($report, 'csv');

        return response()->streamDownload(function () use ($headers, $rows, $report): void {
            $output = fopen('php://output', 'w');

            if (! is_resource($output)) {
                throw new \RuntimeException('Tidak dapat membuka output laporan.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers, ';');

            foreach ($rows as $row) {
                fputcsv($output, array_map(
                    fn (mixed $value): string => $this->safeCsvValue($value),
                    $this->exportValues($report, $row),
                ), ';');
            }

            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'category' => ['nullable', Rule::in(['Semua', 'Hijau', 'Kuning', 'Merah'])],
            'supplier_type' => [
                'nullable',
                Rule::in(array_merge(['Semua'], array_keys(Supplier::TYPES), array_values(Supplier::TYPES))),
            ],
        ]);

        return [
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'category' => $validated['category'] ?? 'Semua',
            'supplier_type' => $this->normalizeSupplierType($validated['supplier_type'] ?? 'Semua'),
        ];
    }

    private function buildData(array $filters): array
    {
        $suppliers = $this->loadSuppliers($filters);
        $sustainability = $this->loadSustainability($filters);
        $traceability = $this->loadTraceability($filters);
        $expiry = $this->loadExpiry($filters);
        $greenCount = count(array_filter($sustainability, fn (array $row): bool => $row['category'] === 'Hijau'));

        return [
            'suppliers' => $suppliers,
            'sustainability' => $sustainability,
            'traceability' => $traceability,
            'expiry' => $expiry,
            'metrics' => [
                'total_suppliers' => count($suppliers),
                'green_percent' => count($sustainability) > 0
                    ? (int) round($greenCount / count($sustainability) * 100)
                    : 0,
                'full_trace' => count(array_filter($traceability, fn (array $row): bool => $row['fully_tracked'])),
                'expiring_documents' => count($expiry),
            ],
        ];
    }

    private function loadSuppliers(array $filters): array
    {
        $query = Supplier::query()
            ->with(['lahans.documents', 'plots.documents', 'statusLogs.actor'])
            ->withCount(['lahans', 'plots']);

        if ($filters['supplier_type'] !== 'Semua') {
            $query->where('type', $filters['supplier_type']);
        }

        $this->applyDateFilters($query, 'created_at', $filters);

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Supplier $supplier): array {
                $usesLahans = $supplier->lahans_count > 0;
                $landCount = $usesLahans ? $supplier->lahans_count : $supplier->plots_count;
                $area = $usesLahans
                    ? $supplier->lahans->sum(fn ($lahan): float => (float) $lahan->luas_ha)
                    : $supplier->plots->sum(fn ($plot): float => (float) $plot->area_ha);
                $statusLog = $supplier->statusLogs->first();

                return [
                    'name' => $supplier->name,
                    'type' => $supplier->type_label,
                    'regency' => $supplier->regency ?? '-',
                    'lands' => $landCount,
                    'area' => round($area, 2),
                    'status' => $supplier->status_label,
                    'status_key' => $supplier->status,
                    'documents' => $this->documentCompleteness($supplier),
                    'status_change' => $statusLog
                        ? $this->supplierStatusLabel($statusLog->from_status).' menjadi '.$this->supplierStatusLabel($statusLog->to_status)
                        : '-',
                    'status_changed_by' => $statusLog?->actor?->name ?? '-',
                ];
            })
            ->all();
    }

    private function loadSustainability(array $filters): array
    {
        $query = SelfAssessment::query()->with('supplier');

        if ($filters['supplier_type'] !== 'Semua') {
            $query->whereHas('supplier', fn (Builder $supplier): Builder => $supplier->where('type', $filters['supplier_type']));
        }

        $this->applyDateFilters($query, 'created_at', $filters);
        $eligibilityBySupplier = [];

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (SelfAssessment $assessment) use ($filters, &$eligibilityBySupplier): ?array {
                $category = $this->assessmentCategory($assessment);
                if ($filters['category'] !== 'Semua' && $category !== $filters['category']) {
                    return null;
                }

                $supplier = $assessment->supplier;
                if ($supplier && ! array_key_exists($supplier->getKey(), $eligibilityBySupplier)) {
                    $eligibilityBySupplier[$supplier->getKey()] = $supplier->isActive()
                        ? 'Memenuhi syarat'
                        : 'Belum memenuhi syarat';
                }

                return [
                    'name' => $supplier?->name ?? $assessment->nama_petani,
                    'type' => $supplier?->type_label ?? '-',
                    'level' => $assessment->level,
                    'score' => (float) $assessment->percentage,
                    'category' => $category,
                    'eligibility' => $supplier ? $eligibilityBySupplier[$supplier->getKey()] : 'Belum memenuhi syarat',
                    'verified_at' => $assessment->created_at?->format('d/m/Y') ?? '-',
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function loadTraceability(array $filters): array
    {
        $query = PengirimanTbs::query()->with(['supplier', 'lahan.supplier', 'harvest']);

        if ($filters['supplier_type'] !== 'Semua') {
            $query->where(function (Builder $query) use ($filters): void {
                $query->whereHas('supplier', fn (Builder $supplier): Builder => $supplier->where('type', $filters['supplier_type']))
                    ->orWhereHas('lahan.supplier', fn (Builder $supplier): Builder => $supplier->where('type', $filters['supplier_type']));
            });
        }

        $this->applyDateFilters($query, 'tanggal_panen', $filters);

        return $query
            ->orderByDesc('tanggal_panen')
            ->orderByDesc('id')
            ->get()
            ->map(function (PengirimanTbs $shipment): array {
                $supplier = $shipment->supplier ?? $shipment->lahan?->supplier;
                $harvest = $shipment->harvest;
                $integrity = match ($harvest?->blockchain_status) {
                    'confirmed' => 'Valid',
                    'failed' => 'Rusak',
                    default => 'Menunggu',
                };
                $status = PengirimanTbs::STATUSES[$shipment->status_pengiriman] ?? ucfirst($shipment->status_pengiriman);

                return [
                    'batch' => $shipment->kode_batch,
                    'supplier' => $supplier?->name ?? '-',
                    'type' => $supplier?->type_label ?? '-',
                    'land' => $shipment->lahan?->nama_kebun ?? '-',
                    'regency' => $shipment->lahan?->lokasi ?? $supplier?->regency ?? '-',
                    'commodity' => $harvest?->jenis_komoditas ?? 'Tandan Buah Segar (TBS)',
                    'weight' => (float) $shipment->berat_tbs_kg,
                    'shipment_status' => $status,
                    'mill_status' => match ($shipment->status_pengiriman) {
                        'terverifikasi' => 'Terverifikasi',
                        'tiba_di_mill' => 'Tiba di mill',
                        default => 'Belum tiba di mill',
                    },
                    'hash' => $harvest?->tx_hash ?? '-',
                    'integrity' => $integrity,
                    'fully_tracked' => $shipment->status_pengiriman === 'terverifikasi' && $integrity === 'Valid',
                ];
            })
            ->all();
    }

    private function loadExpiry(array $filters): array
    {
        $query = Document::current()
            ->with(['lahan.supplier', 'plot.supplier'])
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', today()->addDays(90))
            ->where(function (Builder $query): void {
                $query->whereHas('lahan.supplier')->orWhereHas('plot.supplier');
            });

        if ($filters['supplier_type'] !== 'Semua') {
            $query->where(function (Builder $query) use ($filters): void {
                $query->whereHas('lahan.supplier', fn (Builder $supplier): Builder => $supplier->where('type', $filters['supplier_type']))
                    ->orWhereHas('plot.supplier', fn (Builder $supplier): Builder => $supplier->where('type', $filters['supplier_type']));
            });
        }

        $this->applyDateFilters($query, 'expires_at', $filters);

        return $query
            ->orderBy('expires_at')
            ->orderBy('id')
            ->get()
            ->map(function (Document $document): array {
                $lahan = $document->lahan;
                $plot = $document->plot;
                $supplier = $lahan?->supplier ?? $plot?->supplier;
                $expiryDate = Carbon::parse($document->expires_at)->startOfDay();
                $daysRemaining = (int) today()->diffInDays($expiryDate);

                if ($expiryDate->lt(today())) {
                    $daysRemaining *= -1;
                }

                return [
                    'name' => $supplier?->name ?? '-',
                    'document_type' => strtoupper($document->type),
                    'document_number' => $lahan?->no_dokumen ?? '-',
                    'land' => $lahan?->nama_kebun ?? $plot?->name ?? '-',
                    'document_status' => Document::STATUSES[$document->status] ?? ucfirst($document->status),
                    'expiry_date' => $expiryDate->format('d/m/Y'),
                    'remaining_days' => $daysRemaining,
                    'status' => $daysRemaining < 0 ? 'Kedaluwarsa' : 'Segera berakhir',
                ];
            })
            ->all();
    }

    private function documentCompleteness(Supplier $supplier): string
    {
        $documents = $supplier->lahans
            ->flatMap(fn ($lahan) => $lahan->documents)
            ->concat($supplier->plots->flatMap(fn ($plot) => $plot->documents))
            ->sortByDesc('id')
            ->unique(fn (Document $document): string => ($document->lahan_id ? 'lahan:'.$document->lahan_id : 'plot:'.$document->plot_id).':'.$document->type);

        if ($documents->isEmpty()) {
            return 'Belum ada dokumen';
        }

        $validCount = $documents->filter(fn (Document $document): bool => $document->status === 'approved'
            && filled($document->file_path)
            && ($document->expires_at === null || ! $document->expires_at->lt(today())))->count();

        if ($validCount === $documents->count()) {
            return 'Lengkap';
        }

        return $validCount > 0 ? 'Sebagian' : 'Belum lengkap';
    }

    private function assessmentCategory(SelfAssessment $assessment): string
    {
        return match (SelfAssessment::levelFor((float) $assessment->percentage)['label']) {
            'Tinggi' => 'Hijau',
            'Sedang' => 'Kuning',
            default => 'Merah',
        };
    }

    private function normalizeSupplierType(string $type): string
    {
        if ($type === '' || strcasecmp($type, 'Semua') === 0) {
            return 'Semua';
        }

        foreach (Supplier::TYPES as $key => $label) {
            if (strcasecmp($type, $key) === 0 || strcasecmp($type, $label) === 0) {
                return $key;
            }
        }

        return 'Semua';
    }

    private function applyDateFilters(Builder $query, string $column, array $filters): void
    {
        if ($filters['date_from']) {
            $query->whereDate($column, '>=', $filters['date_from']);
        }

        if ($filters['date_to']) {
            $query->whereDate($column, '<=', $filters['date_to']);
        }
    }

    private function supplierStatusLabel(string $status): string
    {
        return Supplier::STATUSES[$status] ?? ucfirst($status);
    }

    private function validateReport(string $report): void
    {
        abort_unless(in_array($report, self::VALID_REPORTS, true), 404);
    }

    private function filename(string $report, string $extension): string
    {
        $names = [
            'suppliers' => 'laporan-pemasok',
            'sustainability' => 'laporan-sustainability',
            'traceability' => 'laporan-traceability',
            'expiry' => 'laporan-kedaluwarsa',
        ];

        return ($names[$report] ?? 'laporan-audit').'.'.$extension;
    }

    private function headers(string $report): array
    {
        return match ($report) {
            'suppliers' => ['Nama Pemasok', 'Tipe', 'Kabupaten', 'Jumlah Lahan', 'Luas (ha)', 'Status Akun', 'Kelengkapan Dokumen', 'Perubahan Status Terakhir', 'Diubah Oleh'],
            'sustainability' => ['Nama Pemasok', 'Tipe', 'Level', 'Skor (%)', 'Kategori', 'Kelayakan', 'Tanggal Assessment'],
            'traceability' => ['Kode Batch', 'Pemasok', 'Tipe', 'Lahan', 'Kabupaten', 'Komoditas', 'Berat TBS (kg)', 'Status Pengiriman', 'Status Mill', 'Hash Transaksi', 'Integritas'],
            'expiry' => ['Nama Pemasok', 'Jenis Dokumen', 'Nomor Dokumen', 'Lahan', 'Status Dokumen', 'Tanggal Kedaluwarsa', 'Sisa Hari', 'Status Kedaluwarsa'],
            default => [],
        };
    }

    private function exportValues(string $report, array $row): array
    {
        return match ($report) {
            'suppliers' => [
                $row['name'], $row['type'], $row['regency'], $row['lands'], $row['area'], $row['status'],
                $row['documents'], $row['status_change'], $row['status_changed_by'],
            ],
            'sustainability' => [
                $row['name'], $row['type'], $row['level'], $row['score'], $row['category'], $row['eligibility'], $row['verified_at'],
            ],
            'traceability' => [
                $row['batch'], $row['supplier'], $row['type'], $row['land'], $row['regency'], $row['commodity'],
                $row['weight'], $row['shipment_status'], $row['mill_status'], $row['hash'], $row['integrity'],
            ],
            'expiry' => [
                $row['name'], $row['document_type'], $row['document_number'], $row['land'], $row['document_status'],
                $row['expiry_date'], $row['remaining_days'], $row['status'],
            ],
            default => [],
        };
    }

    private function safeCsvValue(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}

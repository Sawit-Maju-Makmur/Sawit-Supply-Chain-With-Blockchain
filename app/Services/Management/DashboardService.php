<?php

namespace App\Services\Management;

use App\Models\Document;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\PengirimanTbs;
use App\Models\Plot;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Hitung seluruh metrik dashboard management secara agregat.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getMetrics(array $filters = []): array
    {
        $period = (string) ($filters['period'] ?? 'all');
        $type = (string) ($filters['type'] ?? 'all');
        $startDate = $this->resolveStartDate($period);
        $applySupplierFilter = $this->buildSupplierFilter($type, $startDate);
        $supplierQuery = Supplier::query();
        $applySupplierFilter($supplierQuery);

        $data = [
            'suppliers' => $this->buildSupplierMetrics($supplierQuery),
            'land' => $this->buildLandMetrics($applySupplierFilter),
            'documents' => $this->buildDocumentMetrics($applySupplierFilter),
            'assessments' => $this->buildAssessmentMetrics($applySupplierFilter),
            'harvest' => $this->buildHarvestMetrics($applySupplierFilter),
            'traceability' => $this->buildTraceabilityMetrics($applySupplierFilter),
            'top_suppliers' => $this->buildTopSuppliers($supplierQuery),
            'attention_suppliers' => $this->buildAttentionSuppliers($supplierQuery),
        ];

        return $this->buildDashboardResponse([
            'period' => $period,
            'type' => $type,
        ], $data);
    }

    /**
     * Buat filter pemasok yang dapat dipakai ulang pada relasi dan query pemasok.
     */
    protected function buildSupplierFilter(string $type, ?Carbon $startDate): \Closure
    {
        return function (Builder $query) use ($type, $startDate): void {
            if ($type !== 'all' && in_array($type, array_keys(Supplier::TYPES), true)) {
                $query->where('type', $type);
            }
            if ($startDate !== null) {
                $query->where('created_at', '>=', $startDate);
            }
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildSupplierMetrics(Builder $supplierQuery): array
    {
        $supplierCounts = (clone $supplierQuery)
            ->selectRaw(
                'COUNT(*) as total,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as inactive,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as draft',
                [Supplier::STATUS_ACTIVE, Supplier::STATUS_INACTIVE, Supplier::STATUS_DRAFT]
            )
            ->first();

        return [
            'total' => (int) ($supplierCounts->total ?? 0),
            'active' => (int) ($supplierCounts->active ?? 0),
            'inactive' => (int) ($supplierCounts->inactive ?? 0),
            'draft' => (int) ($supplierCounts->draft ?? 0),
            'operable' => (clone $supplierQuery)->operable()->count(),
            'by_type' => (clone $supplierQuery)
                ->selectRaw('type, COUNT(*) as aggregate')
                ->groupBy('type')
                ->pluck('aggregate', 'type')
                ->toArray(),
            'by_regency' => (clone $supplierQuery)
                ->selectRaw("COALESCE(NULLIF(regency, ''), 'Belum ditentukan') as regency_name, COUNT(*) as aggregate")
                ->groupBy('regency_name')
                ->orderByDesc('aggregate')
                ->limit(7)
                ->pluck('aggregate', 'regency_name')
                ->toArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildLandMetrics(\Closure $applySupplierFilter): array
    {
        $lahans = Lahan::query()
            ->whereHas('supplier', $applySupplierFilter)
            ->get(['id', 'luas_ha', 'polygon_coordinates']);

        $totalPlots = Plot::query()
            ->whereHas('supplier', $applySupplierFilter)
            ->count();

        $totalLahan = $lahans->count();
        $mappedLahan = $lahans->filter(fn (Lahan $lahan): bool => $this->hasPolygon($lahan))->count();
        $mappedPercentage = $totalLahan > 0
            ? round(($mappedLahan / $totalLahan) * 100, 1)
            : 0;

        return [
            'total' => $totalLahan,
            'total_plots' => $totalPlots,
            'total_luas_ha' => round((float) $lahans->sum('luas_ha'), 2),
            'mapped' => $mappedLahan,
            'mapped_percentage' => $mappedPercentage,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildDocumentMetrics(\Closure $applySupplierFilter): array
    {
        $documentQuery = Document::query()
            ->where(function (Builder $query) use ($applySupplierFilter): void {
                $query->whereHas('lahan.supplier', $applySupplierFilter)
                    ->orWhereHas('plot.supplier', $applySupplierFilter);
            });

        $docStats = (clone $documentQuery)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
            ")
            ->first();

        $expiringQuery = (clone $documentQuery)
            ->where('status', 'approved')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now()->startOfDay(), now()->addDays(90)->endOfDay()]);

        return [
            'total' => (int) ($docStats->total ?? 0),
            'approved' => (int) ($docStats->approved ?? 0),
            'pending' => (int) ($docStats->pending ?? 0),
            'rejected' => (int) ($docStats->rejected ?? 0),
            'expiring_soon' => (clone $expiringQuery)->count(),
            'expiring_documents' => (clone $expiringQuery)
                ->with(['lahan.supplier', 'plot.supplier'])
                ->orderBy('expires_at')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildAssessmentMetrics(\Closure $applySupplierFilter): array
    {
        $assessmentQuery = SelfAssessment::query()
            ->whereHas('supplier', $applySupplierFilter);

        $assessmentCounts = (clone $assessmentQuery)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN LOWER(level) = 'tinggi' THEN 1 ELSE 0 END) as high,
                SUM(CASE WHEN LOWER(level) = 'sedang' THEN 1 ELSE 0 END) as medium,
                SUM(CASE WHEN LOWER(level) = 'rendah' THEN 1 ELSE 0 END) as low
            ")
            ->first();

        $totalAssessments = (int) ($assessmentCounts->total ?? 0);
        $highAssessments = (int) ($assessmentCounts->high ?? 0);
        return [
            'total' => $totalAssessments,
            'high' => $highAssessments,
            'medium' => (int) ($assessmentCounts->medium ?? 0),
            'low' => (int) ($assessmentCounts->low ?? 0),
            'high_score_percentage' => $totalAssessments > 0
                ? round(($highAssessments / $totalAssessments) * 100, 1)
                : 0,
        ];
    }

    /**
     * @return Collection<int, Supplier>
     */
    protected function buildTopSuppliers(Builder $supplierQuery): Collection
    {
        return (clone $supplierQuery)
            ->withCount(['lahans', 'plots'])
            ->with(['latestSelfAssessment.lahan'])
            ->where('status', Supplier::STATUS_ACTIVE)
            ->get()
            ->sortByDesc(function (Supplier $supplier): float {
                $assessment = $supplier->latestSelfAssessment;
                $score = $assessment ? (float) $assessment->percentage : 0.0;
                $landCount = $supplier->lahans_count > 0 ? $supplier->lahans_count : $supplier->plots_count;

                return ($score * 1000) + $landCount;
            })
            ->take(5)
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function buildDashboardResponse(array $filters, array $data): array
    {
        $supplierMetrics = $data['suppliers'];
        $landMetrics = $data['land'];
        $documentMetrics = $data['documents'];
        $assessmentMetrics = $data['assessments'];
        $harvestMetrics = $data['harvest'];
        $traceabilityMetrics = $data['traceability'];

        return [
            'filters' => $filters,
            'kpi' => [
                'total_suppliers' => $supplierMetrics['total'],
                'active_suppliers' => $supplierMetrics['active'],
                'operable_suppliers' => $supplierMetrics['operable'],
                'inactive_suppliers' => $supplierMetrics['inactive'],
                'draft_suppliers' => $supplierMetrics['draft'],
                'total_lahan' => $landMetrics['total'],
                'total_plots' => $landMetrics['total_plots'],
                'total_luas_ha' => $landMetrics['total_luas_ha'],
                'mapped_lahan' => $landMetrics['mapped'],
                'mapped_percentage' => $landMetrics['mapped_percentage'],
                'total_docs' => $documentMetrics['total'],
                'approved_docs' => $documentMetrics['approved'],
                'pending_docs' => $documentMetrics['pending'],
                'rejected_docs' => $documentMetrics['rejected'],
                'expiring_soon_docs' => $documentMetrics['expiring_soon'],
                'high_score_percentage' => $assessmentMetrics['high_score_percentage'],
                'total_assessments' => $assessmentMetrics['total'],
                'total_harvest_ton' => $harvestMetrics['total_ton'],
                'blockchain_total' => $harvestMetrics['blockchain_total'],
                'blockchain_confirmed' => $harvestMetrics['blockchain_confirmed'],
                'blockchain_pending' => $harvestMetrics['blockchain_pending'],
                'blockchain_failed' => $harvestMetrics['blockchain_failed'],
                'total_batches' => $traceabilityMetrics['total_batches'],
                'verified_batches' => $traceabilityMetrics['verified_batches'],
                'traceability_percentage' => $traceabilityMetrics['percentage'],
            ],
            'charts' => [
                'supplier_status' => [
                    'labels' => ['Aktif', 'Nonaktif', 'Draft'],
                    'data' => [$supplierMetrics['active'], $supplierMetrics['inactive'], $supplierMetrics['draft']],
                ],
                'document_status' => [
                    'labels' => ['Disetujui', 'Menunggu', 'Ditolak'],
                    'data' => [$documentMetrics['approved'], $documentMetrics['pending'], $documentMetrics['rejected']],
                ],
                'supplier_type' => [
                    'labels' => ['Mandiri', 'Plasma', 'Perusahaan'],
                    'data' => [
                        (int) ($supplierMetrics['by_type']['mandiri'] ?? 0),
                        (int) ($supplierMetrics['by_type']['plasma'] ?? 0),
                        (int) ($supplierMetrics['by_type']['perusahaan'] ?? 0),
                    ],
                ],
                'assessment_levels' => [
                    'labels' => ['Tinggi (Hijau)', 'Sedang (Kuning)', 'Rendah (Merah)'],
                    'data' => [$assessmentMetrics['high'], $assessmentMetrics['medium'], $assessmentMetrics['low']],
                ],
                'suppliers_by_regency' => [
                    'labels' => array_keys($supplierMetrics['by_regency']),
                    'data' => array_map('intval', array_values($supplierMetrics['by_regency'])),
                ],
                'harvest_volume' => $harvestMetrics['chart'],
                'traceability_stages' => $traceabilityMetrics['stages'],
            ],
            'tables' => [
                'top_suppliers' => $data['top_suppliers'],
                'attention_suppliers' => $data['attention_suppliers'],
                'expiring_documents' => $documentMetrics['expiring_documents'],
            ],
        ];
    }

    /**
     * Hitung volume panen TBS 6 bulan terakhir dan status blockchain dari tabel harvests.
     *
     * @return array<string, mixed>
     */
    protected function buildHarvestMetrics(\Closure $applySupplierFilter): array
    {
        $allHarvests = Harvest::query()
            ->whereHas('supplier', $applySupplierFilter)
            ->get(['tanggal_panen', 'jumlah_kg', 'blockchain_status']);

        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i)->startOfMonth();
            $months->push([
                'key' => $month->format('Y-m'),
                'label' => $month->translatedFormat('M y'),
                'ton' => 0.0,
            ]);
        }

        $monthlyTotals = $months->pluck('ton', 'key')->all();
        $totalKg = 0.0;

        foreach ($allHarvests as $harvest) {
            $kg = (float) $harvest->jumlah_kg;
            $totalKg += $kg;
            $monthKey = $harvest->tanggal_panen?->format('Y-m');
            if ($monthKey !== null && array_key_exists($monthKey, $monthlyTotals)) {
                $monthlyTotals[$monthKey] = round($monthlyTotals[$monthKey] + ($kg / 1000), 2);
            }
        }

        return [
            'total_ton' => round($totalKg / 1000, 2),
            'blockchain_total' => $allHarvests->count(),
            'blockchain_confirmed' => $allHarvests->where('blockchain_status', 'confirmed')->count(),
            'blockchain_pending' => $allHarvests->where('blockchain_status', 'pending')->count(),
            'blockchain_failed' => $allHarvests->where('blockchain_status', 'failed')->count(),
            'chart' => [
                'labels' => $months->pluck('label')->all(),
                'data' => array_values($monthlyTotals),
            ],
        ];
    }

    /**
     * Hitung ketertelusuran batch TBS dari tabel pengiriman_tbs.
     *
     * @return array<string, mixed>
     */
    protected function buildTraceabilityMetrics(\Closure $applySupplierFilter): array
    {
        $shipments = PengirimanTbs::query()
            ->where(function (Builder $query) use ($applySupplierFilter): void {
                $query->whereHas('supplier', $applySupplierFilter)
                    ->orWhereHas('lahan.supplier', $applySupplierFilter);
            })
            ->get(['status_pengiriman']);

        $totalBatches = $shipments->count();
        $verifiedBatches = $shipments->where('status_pengiriman', 'terverifikasi')->count();

        return [
            'total_batches' => $totalBatches,
            'verified_batches' => $verifiedBatches,
            'percentage' => $totalBatches > 0 ? round(($verifiedBatches / $totalBatches) * 100, 1) : 0,
            'stages' => [
                'dipanen' => $shipments->where('status_pengiriman', 'dipanen')->count(),
                'dalam_perjalanan' => $shipments->where('status_pengiriman', 'dalam_perjalanan')->count(),
                'tiba_di_mill' => $shipments->where('status_pengiriman', 'tiba_di_mill')->count(),
                'terverifikasi' => $verifiedBatches,
            ],
        ];
    }

    /**
     * Ambil daftar pemasok yang memerlukan perhatian (maks 5).
     *
     * @return Collection<int, Supplier>
     */
    protected function buildAttentionSuppliers(Builder $supplierQuery): Collection
    {
        $expiryStart = now()->startOfDay();
        $expiryEnd = now()->addDays(90)->endOfDay();

        $documentProblem = function (Builder $dq) use ($expiryStart, $expiryEnd): void {
            $dq->where('status', 'rejected')
                ->orWhere(function (Builder $eq) use ($expiryStart, $expiryEnd): void {
                    $eq->where('status', 'approved')
                        ->whereNotNull('expires_at')
                        ->whereBetween('expires_at', [$expiryStart, $expiryEnd]);
                });
        };

        return (clone $supplierQuery)
            ->withCount(['lahans', 'plots'])
            ->with(['lahans.documents', 'plots.documents', 'latestSelfAssessment'])
            ->where(function (Builder $q) use ($documentProblem): void {
                $q->where('status', '!=', Supplier::STATUS_ACTIVE)
                    ->orWhereHas('lahans.documents', $documentProblem)
                    ->orWhereHas('plots.documents', $documentProblem)
                    ->orWhereHas('lahans', function (Builder $lq): void {
                        $lq->whereNull('polygon_coordinates')
                            ->orWhere('polygon_coordinates', '')
                            ->orWhere('polygon_coordinates', '[]');
                    });
            })
            ->get()
            ->map(function (Supplier $supplier) use ($expiryStart, $expiryEnd): Supplier {
                $issues = [];
                if ($supplier->status === Supplier::STATUS_INACTIVE) {
                    $issues[] = 'Pemasok nonaktif';
                } elseif ($supplier->status === Supplier::STATUS_DRAFT) {
                    $issues[] = 'Status draft';
                }

                $allDocs = $supplier->lahans->flatMap->documents
                    ->concat($supplier->plots->flatMap->documents);

                if ($allDocs->contains(fn (Document $d): bool => $d->status === 'rejected')) {
                    $issues[] = 'Dokumen ditolak';
                }

                $hasExpiring = $allDocs->contains(function (Document $d) use ($expiryStart, $expiryEnd): bool {
                    return $d->status === 'approved'
                        && $d->expires_at !== null
                        && $d->expires_at->between($expiryStart, $expiryEnd);
                });
                if ($hasExpiring) {
                    $issues[] = 'Dokumen akan kedaluwarsa';
                }

                $hasUnmapped = $supplier->lahans->contains(fn (Lahan $l): bool => ! $this->hasPolygon($l));
                if ($hasUnmapped && $supplier->lahans->isNotEmpty()) {
                    $issues[] = 'Lahan belum dipetakan';
                }

                $supplier->setAttribute(
                    'attention_reason',
                    ! empty($issues) ? implode(' · ', $issues) : 'Perlu peninjauan berkas'
                );

                return $supplier;
            })
            ->take(5)
            ->values();
    }

    /**
     * Periksa apakah lahan sudah memiliki koordinat poligon yang valid.
     */
    protected function hasPolygon(Lahan $lahan): bool
    {
        $coords = $lahan->polygon_coordinates;

        if (is_array($coords)) {
            return count($coords) > 0;
        }

        if (is_string($coords)) {
            $trimmed = trim($coords);

            return $trimmed !== '' && $trimmed !== '[]';
        }

        return false;
    }

    /**
     * Hitung tanggal mulai berdasarkan periode filter.
     */
    protected function resolveStartDate(string $period): ?Carbon
    {
        return match ($period) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            '90d' => now()->subDays(90),
            'this_year' => now()->startOfYear(),
            default => null,
        };
    }
}

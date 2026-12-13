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

        $applySupplierFilter = function (Builder $query) use ($type, $startDate): void {
            if ($type !== 'all' && in_array($type, array_keys(Supplier::TYPES), true)) {
                $query->where('type', $type);
            }
            if ($startDate !== null) {
                $query->where('created_at', '>=', $startDate);
            }
        };

        // 1. Metrik Pemasok
        $supplierQuery = Supplier::query();
        $applySupplierFilter($supplierQuery);

        $supplierCounts = (clone $supplierQuery)
            ->selectRaw(
                'COUNT(*) as total,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as inactive,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as draft',
                [Supplier::STATUS_ACTIVE, Supplier::STATUS_INACTIVE, Supplier::STATUS_DRAFT]
            )
            ->first();

        $totalSuppliers = (int) ($supplierCounts->total ?? 0);
        $activeSuppliers = (int) ($supplierCounts->active ?? 0);
        $inactiveSuppliers = (int) ($supplierCounts->inactive ?? 0);
        $draftSuppliers = (int) ($supplierCounts->draft ?? 0);
        $operableSuppliers = (clone $supplierQuery)->operable()->count();

        $suppliersByType = (clone $supplierQuery)
            ->selectRaw('type, COUNT(*) as aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type')
            ->toArray();

        $suppliersByRegency = (clone $supplierQuery)
            ->selectRaw("COALESCE(NULLIF(regency, ''), 'Belum ditentukan') as regency_name, COUNT(*) as aggregate")
            ->groupBy('regency_name')
            ->orderByDesc('aggregate')
            ->limit(7)
            ->pluck('aggregate', 'regency_name')
            ->toArray();

        // 2. Metrik Lahan & Plot (termasuk koordinat poligon)
        $lahans = Lahan::query()
            ->whereHas('supplier', $applySupplierFilter)
            ->get(['id', 'luas_ha', 'polygon_coordinates']);

        $totalPlots = Plot::query()
            ->whereHas('supplier', $applySupplierFilter)
            ->count();

        $totalLahan = $lahans->count();
        $totalLuasHa = round((float) $lahans->sum('luas_ha'), 2);
        $mappedLahan = $lahans->filter(fn (Lahan $lahan): bool => $this->hasPolygon($lahan))->count();
        $mappedPercentage = $totalLahan > 0 ? round(($mappedLahan / $totalLahan) * 100, 1) : 0;

        // 3. Metrik Dokumen Legalitas (mencakup Lahan dan Plot)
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

        $approvedDocs = (int) ($docStats->approved ?? 0);
        $pendingDocs = (int) ($docStats->pending ?? 0);
        $rejectedDocs = (int) ($docStats->rejected ?? 0);
        $totalDocs = (int) ($docStats->total ?? 0);

        $expiringQuery = (clone $documentQuery)
            ->where('status', 'approved')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now()->startOfDay(), now()->addDays(90)->endOfDay()]);

        $expiringSoonDocs = (clone $expiringQuery)->count();
        $expiringDocuments = (clone $expiringQuery)
            ->with(['lahan.supplier', 'plot.supplier'])
            ->orderBy('expires_at')
            ->limit(5)
            ->get();

        // 4. Metrik Self-Assessment (Tinggi, Sedang, Rendah)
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
        $mediumAssessments = (int) ($assessmentCounts->medium ?? 0);
        $lowAssessments = (int) ($assessmentCounts->low ?? 0);
        $highScorePercentage = $totalAssessments > 0 ? round(($highAssessments / $totalAssessments) * 100, 1) : 0;

        // 5. Metrik Volume Panen TBS (6 bulan terakhir) & Blockchain Ledger
        $harvestMetrics = $this->buildHarvestMetrics($applySupplierFilter);

        // 6. Metrik Ketertelusuran TBS (PengirimanTbs)
        $traceabilityMetrics = $this->buildTraceabilityMetrics($applySupplierFilter);

        // 7. Pemasok Terbaik (Maks 5, berstatus aktif)
        $topSuppliers = (clone $supplierQuery)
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

        // 8. Pemasok Perlu Perhatian (Maks 5)
        $attentionSuppliers = $this->buildAttentionSuppliers($supplierQuery);

        return [
            'filters' => [
                'period' => $period,
                'type' => $type,
            ],
            'kpi' => [
                'total_suppliers' => $totalSuppliers,
                'active_suppliers' => $activeSuppliers,
                'operable_suppliers' => $operableSuppliers,
                'inactive_suppliers' => $inactiveSuppliers,
                'draft_suppliers' => $draftSuppliers,
                'total_lahan' => $totalLahan,
                'total_plots' => $totalPlots,
                'total_luas_ha' => $totalLuasHa,
                'mapped_lahan' => $mappedLahan,
                'mapped_percentage' => $mappedPercentage,
                'total_docs' => $totalDocs,
                'approved_docs' => $approvedDocs,
                'pending_docs' => $pendingDocs,
                'rejected_docs' => $rejectedDocs,
                'expiring_soon_docs' => $expiringSoonDocs,
                'high_score_percentage' => $highScorePercentage,
                'total_assessments' => $totalAssessments,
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
                    'data' => [$activeSuppliers, $inactiveSuppliers, $draftSuppliers],
                ],
                'document_status' => [
                    'labels' => ['Disetujui', 'Menunggu', 'Ditolak'],
                    'data' => [$approvedDocs, $pendingDocs, $rejectedDocs],
                ],
                'supplier_type' => [
                    'labels' => ['Mandiri', 'Plasma', 'Perusahaan'],
                    'data' => [
                        (int) ($suppliersByType['mandiri'] ?? 0),
                        (int) ($suppliersByType['plasma'] ?? 0),
                        (int) ($suppliersByType['perusahaan'] ?? 0),
                    ],
                ],
                'assessment_levels' => [
                    'labels' => ['Tinggi (Hijau)', 'Sedang (Kuning)', 'Rendah (Merah)'],
                    'data' => [$highAssessments, $mediumAssessments, $lowAssessments],
                ],
                'suppliers_by_regency' => [
                    'labels' => array_keys($suppliersByRegency),
                    'data' => array_map('intval', array_values($suppliersByRegency)),
                ],
                'harvest_volume' => $harvestMetrics['chart'],
                'traceability_stages' => $traceabilityMetrics['stages'],
            ],
            'tables' => [
                'top_suppliers' => $topSuppliers,
                'attention_suppliers' => $attentionSuppliers,
                'expiring_documents' => $expiringDocuments,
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

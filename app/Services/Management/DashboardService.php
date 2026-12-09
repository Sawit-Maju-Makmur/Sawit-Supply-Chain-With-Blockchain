<?php

namespace App\Services\Management;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Hitung seluruh metrik dashboard secara agregat.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getMetrics(array $filters = []): array
    {
        $period = $filters['period'] ?? 'all';
        $type = $filters['type'] ?? 'all';

        $startDate = $this->resolveStartDate($period);

        // 1. Base Query Supplier
        $supplierQuery = Supplier::query();
        if ($type !== 'all' && in_array($type, ['mandiri', 'plasma', 'perusahaan'], true)) {
            $supplierQuery->where('type', $type);
        }
        if ($startDate !== null) {
            $supplierQuery->where('created_at', '>=', $startDate);
        }

        // Hitung status supplier
        $supplierCounts = (clone $supplierQuery)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft
            ")
            ->first();

        $totalSuppliers = (int) ($supplierCounts->total ?? 0);
        $activeSuppliers = (int) ($supplierCounts->active ?? 0);
        $inactiveSuppliers = (int) ($supplierCounts->inactive ?? 0);
        $draftSuppliers = (int) ($supplierCounts->draft ?? 0);

        // Sebaran per tipe supplier
        $suppliersByType = (clone $supplierQuery)
            ->selectRaw('type, count(*) as count')
            ->groupBy('type')
            ->pluck('count', 'type')
            ->toArray();

        // Sebaran per kabupaten (top 7)
        $suppliersByRegency = (clone $supplierQuery)
            ->selectRaw("COALESCE(NULLIF(regency, ''), 'Belum ditentukan') as regency_name, count(*) as count")
            ->groupBy('regency_name')
            ->orderByDesc('count')
            ->limit(7)
            ->pluck('count', 'regency_name')
            ->toArray();

        // 2. Base Query Lahan (terkait supplier filter)
        $lahanQuery = Lahan::query()
            ->whereHas('supplier', function ($q) use ($type, $startDate) {
                if ($type !== 'all' && in_array($type, ['mandiri', 'plasma', 'perusahaan'], true)) {
                    $q->where('type', $type);
                }
                if ($startDate !== null) {
                    $q->where('created_at', '>=', $startDate);
                }
            });

        $lahanStats = (clone $lahanQuery)
            ->selectRaw("
                COUNT(*) as total_count,
                COALESCE(SUM(luas_ha), 0) as total_area,
                SUM(CASE WHEN polygon_coordinates IS NOT NULL AND polygon_coordinates != '' AND polygon_coordinates != '[]' THEN 1 ELSE 0 END) as mapped_count
            ")
            ->first();

        $totalLahan = (int) ($lahanStats->total_count ?? 0);
        $totalLuasHa = round((float) ($lahanStats->total_area ?? 0), 2);
        $mappedLahan = (int) ($lahanStats->mapped_count ?? 0);
        $mappedPercentage = $totalLahan > 0 ? round(($mappedLahan / $totalLahan) * 100, 1) : 0;

        // 3. Status Dokumen Legalitas
        $documentQuery = Document::query()
            ->whereHas('lahan.supplier', function ($q) use ($type, $startDate) {
                if ($type !== 'all' && in_array($type, ['mandiri', 'plasma', 'perusahaan'], true)) {
                    $q->where('type', $type);
                }
                if ($startDate !== null) {
                    $q->where('created_at', '>=', $startDate);
                }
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

        // Dokumen kedaluwarsa dalam 90 hari ke depan
        $expiringSoonDocs = (clone $documentQuery)
            ->where('status', 'approved')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), now()->addDays(90)])
            ->count();

        // 4. Self Assessment Metrics (Tinggi, Sedang, Rendah)
        $assessmentQuery = SelfAssessment::query()
            ->whereHas('supplier', function ($q) use ($type, $startDate) {
                if ($type !== 'all' && in_array($type, ['mandiri', 'plasma', 'perusahaan'], true)) {
                    $q->where('type', $type);
                }
                if ($startDate !== null) {
                    $q->where('created_at', '>=', $startDate);
                }
            });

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

        // 5. Tabel Pemasok Terbaik (Maks 5)
        // Kriteria:
        // 1. Status 'active'
        // 2. Memiliki riwayat self-assessment dengan level 'Tinggi' atau skor persentase tertinggi
        // 3. Urutkan berdasarkan persentase skor self assessment dan jumlah lahan
        $topSuppliers = (clone $supplierQuery)
            ->withCount('lahans')
            ->with(['selfAssessments' => fn($q) => $q->latest()->limit(1)])
            ->where('status', 'active')
            ->get()
            ->sortByDesc(function ($s) {
                $assessment = $s->selfAssessments->first();
                $score = $assessment ? (float) $assessment->percentage : 0;
                return ($score * 1000) + $s->lahans_count;
            })
            ->take(5)
            ->values();

        // 6. Tabel Pemasok Perlu Perhatian (Maks 5)
        // Kriteria:
        // 1. Pemasok yang memiliki dokumen berstatus 'rejected'
        // 2. Pemasok yang memiliki dokumen approved hampir kedaluwarsa (<= 90 hari)
        // 3. Pemasok yang lahannya belum dipetakan (polygon_coordinates kosong / null)
        // 4. Pemasok berstatus 'inactive' atau 'draft'
        $attentionSuppliers = (clone $supplierQuery)
            ->withCount('lahans')
            ->with([
                'lahans.documents',
                'selfAssessments' => fn($q) => $q->latest()->limit(1)
            ])
            ->where(function ($q) {
                $q->where('status', '!=', 'active')
                  ->orWhereHas('lahans.documents', fn($dq) => $dq->where('status', 'rejected'))
                  ->orWhereHas('lahans', fn($lq) => $lq->whereNull('polygon_coordinates')->orWhere('polygon_coordinates', '')->orWhere('polygon_coordinates', '[]'));
            })
            ->get()
            ->map(function ($s) {
                $issues = [];
                if ($s->status === 'inactive') {
                    $issues[] = 'Pemasok nonaktif';
                } elseif ($s->status === 'draft') {
                    $issues[] = 'Status draft';
                }

                $hasRejected = $s->lahans->flatMap->documents->contains(fn($d) => $d->status === 'rejected');
                if ($hasRejected) {
                    $issues[] = 'Dokumen ditolak';
                }

                $hasUnmapped = $s->lahans->contains(fn($l) => empty($l->polygon_coordinates) || $l->polygon_coordinates === '[]');
                if ($hasUnmapped && $s->lahans->isNotEmpty()) {
                    $issues[] = 'Lahan belum dipetakan';
                }

                $s->attention_reason = !empty($issues) ? implode(' · ', $issues) : 'Perlu peninjauan berkas';
                return $s;
            })
            ->take(5)
            ->values();

        return [
            'filters' => [
                'period' => $period,
                'type' => $type,
            ],
            'kpi' => [
                'total_suppliers' => $totalSuppliers,
                'active_suppliers' => $activeSuppliers,
                'inactive_suppliers' => $inactiveSuppliers,
                'draft_suppliers' => $draftSuppliers,
                'total_lahan' => $totalLahan,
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
                        $suppliersByType['mandiri'] ?? 0,
                        $suppliersByType['plasma'] ?? 0,
                        $suppliersByType['perusahaan'] ?? 0,
                    ],
                ],
                'assessment_levels' => [
                    'labels' => ['Tinggi (Hijau)', 'Sedang (Kuning)', 'Rendah (Merah)'],
                    'data' => [$highAssessments, $mediumAssessments, $lowAssessments],
                ],
                'suppliers_by_regency' => [
                    'labels' => array_keys($suppliersByRegency),
                    'data' => array_values($suppliersByRegency),
                ],
            ],
            'tables' => [
                'top_suppliers' => $topSuppliers,
                'attention_suppliers' => $attentionSuppliers,
            ],
            // Metrik yang belum ada di database repo
            'unavailable' => [
                'harvest_volume' => 'Belum tersedia (Menunggu PBI 12: Pencatatan Transaksi & Panen)',
                'blockchain_ledger' => 'Belum tersedia (Menunggu PBI 13: Verifikasi Integritas Ledger)',
            ],
        ];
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

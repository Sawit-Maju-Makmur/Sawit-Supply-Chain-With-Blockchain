<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\Plot;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SustainabilityDashboardService
{
    /**
     * Hitung ringkasan KPI untuk Dashboard Sustainability Officer.
     * Dapat digunakan ulang untuk Dashboard Management dan Laporan Audit.
     *
     * @return array<string, mixed>
     */
    public function getSummaryMetrics(): array
    {
        $totalSuppliers = Supplier::query()->count();
        $activeSuppliers = Supplier::operable()->count();

        // Hitung total lahan dan plot
        $lahanCount = Lahan::query()->count();
        if ($lahanCount === 0) {
            $lahanCount = Plot::query()->count();
        }

        // Rekap dokumen legalitas
        $totalDocuments = Document::query()->count();
        $pendingDocuments = Document::query()->where('status', 'pending')->count();
        $approvedDocuments = Document::query()->where('status', 'approved')->count();
        $rejectedDocuments = Document::query()->where('status', 'rejected')->count();
        $expiredDocuments = Document::query()
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', today())
            ->count();

        // Persentase status dokumen
        $pendingDocPercent = $totalDocuments > 0 ? round(($pendingDocuments / $totalDocuments) * 100, 1) : 0;
        $approvedDocPercent = $totalDocuments > 0 ? round(($approvedDocuments / $totalDocuments) * 100, 1) : 0;
        $rejectedDocPercent = $totalDocuments > 0 ? round(($rejectedDocuments / $totalDocuments) * 100, 1) : 0;
        $expiredDocPercent = $totalDocuments > 0 ? round(($expiredDocuments / $totalDocuments) * 100, 1) : 0;

        // Rata-rata skor sustainability dari penilaian mandiri (Self-Assessment)
        $avgScoreQuery = SelfAssessment::query();
        $averageScore = $avgScoreQuery->count() > 0 ? round((float) $avgScoreQuery->avg('percentage'), 1) : 0;

        // Distribusi kategori skor sustainability berdasarkan asesmen terakhir tiap pemasok
        $latestAssessments = SelfAssessment::query()
            ->select('supplier_id', DB::raw('MAX(id) as max_id'))
            ->groupBy('supplier_id');

        $scores = SelfAssessment::query()
            ->joinSub($latestAssessments, 'latest', function ($join) {
                $join->on('self_assessments.id', '=', 'latest.max_id');
            })
            ->pluck('percentage');

        $layakCount = $scores->filter(fn ($p) => (float) $p >= 80)->count();
        $perluPerbaikanCount = $scores->filter(fn ($p) => (float) $p >= 60 && (float) $p < 80)->count();
        $belumMemenuhiCount = $scores->filter(fn ($p) => (float) $p < 60)->count();
        $assessedSuppliersCount = $scores->count();
        $belumDinilaiCount = max(0, $totalSuppliers - $assessedSuppliersCount);

        // Proporsi distribusi skor
        $layakPercent = $totalSuppliers > 0 ? round(($layakCount / $totalSuppliers) * 100, 1) : 0;
        $perluPerbaikanPercent = $totalSuppliers > 0 ? round(($perluPerbaikanCount / $totalSuppliers) * 100, 1) : 0;
        $belumMemenuhiPercent = $totalSuppliers > 0 ? round(($belumMemenuhiCount / $totalSuppliers) * 100, 1) : 0;
        $belumDinilaiPercent = $totalSuppliers > 0 ? round(($belumDinilaiCount / $totalSuppliers) * 100, 1) : 0;

        // Pemasok yang memenuhi standar kelayakan (Skor >= 80 atau bersertifikasi valid)
        $compliantSuppliersCount = $layakCount;

        return [
            'total_suppliers' => $totalSuppliers,
            'active_suppliers' => $activeSuppliers,
            'lahan_count' => $lahanCount,
            'documents' => [
                'total' => $totalDocuments,
                'pending' => $pendingDocuments,
                'approved' => $approvedDocuments,
                'rejected' => $rejectedDocuments,
                'expired' => $expiredDocuments,
                'pending_percent' => $pendingDocPercent,
                'approved_percent' => $approvedDocPercent,
                'rejected_percent' => $rejectedDocPercent,
                'expired_percent' => $expiredDocPercent,
            ],
            'sustainability' => [
                'average_score' => $averageScore,
                'compliant_count' => $compliantSuppliersCount,
                'assessed_count' => $assessedSuppliersCount,
                'categories' => [
                    'layak' => [
                        'count' => $layakCount,
                        'percent' => $layakPercent,
                        'label' => 'Layak / Tersertifikasi (≥ 80%)',
                    ],
                    'perlu_perbaikan' => [
                        'count' => $perluPerbaikanCount,
                        'percent' => $perluPerbaikanPercent,
                        'label' => 'Perlu Perbaikan (60% - 79%)',
                    ],
                    'belum_memenuhi' => [
                        'count' => $belumMemenuhiCount,
                        'percent' => $belumMemenuhiPercent,
                        'label' => 'Belum Memenuhi Standar (< 60%)',
                    ],
                    'belum_dinilai' => [
                        'count' => $belumDinilaiCount,
                        'percent' => $belumDinilaiPercent,
                        'label' => 'Belum Dinilai',
                    ],
                ],
            ],
        ];
    }

    /**
     * Ambil daftar pemasok terpaginasi lengkap dengan relasi dokumen dan asesmen,
     * serta filter pencarian, status dokumen, dan kategori kelayakan.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getSuppliers(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Supplier::query()
            ->with([
                'lahans.documents',
                'plots.documents',
                'latestSelfAssessment',
                'user',
            ])
            ->withCount(['lahans', 'plots']);

        // 1. Filter Pencarian Nama Pemasok, Kabupaten, atau Email
        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('regency', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nib', 'like', "%{$search}%");
            });
        }

        // 2. Filter Status Dokumen
        if (! empty($filters['document_status'])) {
            $status = (string) $filters['document_status'];

            if ($status === 'expired') {
                $query->where(function (Builder $q) {
                    $q->whereHas('lahans.documents', fn ($d) => $d->whereNotNull('expires_at')->whereDate('expires_at', '<', today()))
                        ->orWhereHas('plots.documents', fn ($d) => $d->whereNotNull('expires_at')->whereDate('expires_at', '<', today()));
                });
            } elseif ($status === 'no_document') {
                $query->whereDoesntHave('lahans.documents')
                    ->whereDoesntHave('plots.documents');
            } elseif (in_array($status, ['pending', 'approved', 'rejected'], true)) {
                $query->where(function (Builder $q) use ($status) {
                    $q->whereHas('lahans.documents', fn ($d) => $d->where('status', $status))
                        ->orWhereHas('plots.documents', fn ($d) => $d->where('status', $status));
                });
            }
        }

        // 3. Filter Kategori Skor Sustainability
        if (! empty($filters['score_category'])) {
            $cat = (string) $filters['score_category'];

            if ($cat === 'layak') {
                $query->whereHas('latestSelfAssessment', fn ($s) => $s->where('percentage', '>=', 80));
            } elseif ($cat === 'perlu_perbaikan') {
                $query->whereHas('latestSelfAssessment', fn ($s) => $s->where('percentage', '>=', 60)->where('percentage', '<', 80));
            } elseif ($cat === 'belum_memenuhi') {
                $query->whereHas('latestSelfAssessment', fn ($s) => $s->where('percentage', '<', 60));
            } elseif ($cat === 'belum_dinilai') {
                $query->whereDoesntHave('latestSelfAssessment');
            }
        }

        $paginator = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();

        // Siapkan atribut kalkulasi untuk tiap supplier agar blade view bersih dan null-safe
        $paginator->getCollection()->transform(function (Supplier $supplier) {
            $lahanItems = $supplier->lahans->isNotEmpty() ? $supplier->lahans : $supplier->plots;
            $allDocs = $lahanItems->flatMap(fn ($l) => $l->documents);

            $pendingCount = $allDocs->where('status', 'pending')->count();
            $approvedCount = $allDocs->where('status', 'approved')->count();
            $rejectedCount = $allDocs->where('status', 'rejected')->count();
            $expiredCount = $allDocs->filter(fn ($d) => $d->expires_at && $d->expires_at->isPast())->count();

            // Status dokumen utama
            if ($allDocs->isEmpty()) {
                $docStatusLabel = 'Belum Ada';
                $docStatusBadge = 'bg-gray-100 text-gray-700 border-gray-300';
            } elseif ($pendingCount > 0) {
                $docStatusLabel = "Menunggu ({$pendingCount})";
                $docStatusBadge = 'bg-amber-100 text-amber-800 border-amber-300';
            } elseif ($rejectedCount > 0) {
                $docStatusLabel = "Ditolak ({$rejectedCount})";
                $docStatusBadge = 'bg-red-100 text-red-800 border-red-300';
            } else {
                $docStatusLabel = "Disetujui ({$approvedCount})";
                $docStatusBadge = 'bg-emerald-100 text-emerald-800 border-emerald-300';
            }

            // Skor sustainability
            $assessment = $supplier->latestSelfAssessment;
            $scoreValue = $assessment ? (float) $assessment->percentage : null;

            if ($scoreValue === null) {
                $complianceLabel = 'Belum Dinilai';
                $complianceBadge = 'bg-gray-100 text-gray-700 border-gray-300';
                $scoreFormatted = '-';
            } elseif ($scoreValue >= 80) {
                $complianceLabel = 'Layak / Tersertifikasi';
                $complianceBadge = 'bg-emerald-100 text-emerald-800 border-emerald-300';
                $scoreFormatted = number_format($scoreValue, 1) . '%';
            } elseif ($scoreValue >= 60) {
                $complianceLabel = 'Perlu Perbaikan';
                $complianceBadge = 'bg-amber-100 text-amber-800 border-amber-300';
                $scoreFormatted = number_format($scoreValue, 1) . '%';
            } else {
                $complianceLabel = 'Belum Memenuhi';
                $complianceBadge = 'bg-red-100 text-red-800 border-red-300';
                $scoreFormatted = number_format($scoreValue, 1) . '%';
            }

            $totalArea = $lahanItems->sum(fn ($l) => (float) ($l->luas_ha ?? $l->area_ha ?? 0));

            $supplier->setAttribute('calculated_total_area', round($totalArea, 2));
            $supplier->setAttribute('calculated_lahan_count', $lahanItems->count());
            $supplier->setAttribute('calculated_doc_counts', [
                'total' => $allDocs->count(),
                'pending' => $pendingCount,
                'approved' => $approvedCount,
                'rejected' => $rejectedCount,
                'expired' => $expiredCount,
            ]);
            $supplier->setAttribute('calculated_doc_status_label', $docStatusLabel);
            $supplier->setAttribute('calculated_doc_status_badge', $docStatusBadge);
            $supplier->setAttribute('calculated_score_formatted', $scoreFormatted);
            $supplier->setAttribute('calculated_compliance_label', $complianceLabel);
            $supplier->setAttribute('calculated_compliance_badge', $complianceBadge);

            return $supplier;
        });

        return $paginator;
    }
}

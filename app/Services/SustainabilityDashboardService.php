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

        $this->applySearchFilter($query, $filters);
        $this->applyDocumentStatusFilter($query, $filters);
        $this->applyScoreCategoryFilter($query, $filters);

        $paginator = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();

        $paginator->getCollection()->transform(
            fn (Supplier $supplier): Supplier => $this->addCalculatedAttributes($supplier)
        );

        return $paginator;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applySearchFilter(Builder $query, array $filters): void
    {
        if (empty($filters['search'])) {
            return;
        }

        $search = trim((string) $filters['search']);
        $query->where(function (Builder $q) use ($search): void {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('regency', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('nik', 'like', "%{$search}%")
                ->orWhere('nib', 'like', "%{$search}%");
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyDocumentStatusFilter(Builder $query, array $filters): void
    {
        $status = (string) ($filters['document_status'] ?? '');
        if ($status === '') {
            return;
        }

        if ($status === 'expired') {
            $query->where(function (Builder $q): void {
                $q->whereHas('lahans.documents', fn ($documents) => $documents
                    ->whereNotNull('expires_at')
                    ->whereDate('expires_at', '<', today()))
                    ->orWhereHas('plots.documents', fn ($documents) => $documents
                        ->whereNotNull('expires_at')
                        ->whereDate('expires_at', '<', today()));
            });

            return;
        }

        if ($status === 'no_document') {
            $query->whereDoesntHave('lahans.documents')
                ->whereDoesntHave('plots.documents');

            return;
        }

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where(function (Builder $q) use ($status): void {
                $q->whereHas('lahans.documents', fn ($documents) => $documents->where('status', $status))
                    ->orWhereHas('plots.documents', fn ($documents) => $documents->where('status', $status));
            });
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyScoreCategoryFilter(Builder $query, array $filters): void
    {
        $category = (string) ($filters['score_category'] ?? '');

        match ($category) {
            'layak' => $query->whereHas('latestSelfAssessment', fn ($assessment) => $assessment->where('percentage', '>=', 80)),
            'perlu_perbaikan' => $query->whereHas('latestSelfAssessment', fn ($assessment) => $assessment
                ->where('percentage', '>=', 60)
                ->where('percentage', '<', 80)),
            'belum_memenuhi' => $query->whereHas('latestSelfAssessment', fn ($assessment) => $assessment->where('percentage', '<', 60)),
            'belum_dinilai' => $query->whereDoesntHave('latestSelfAssessment'),
            default => null,
        };
    }

    private function addCalculatedAttributes(Supplier $supplier): Supplier
    {
        $lahanItems = $supplier->lahans->isNotEmpty() ? $supplier->lahans : $supplier->plots;
        $allDocuments = $lahanItems->flatMap(fn ($lahan) => $lahan->documents);
        $documentCounts = [
            'total' => $allDocuments->count(),
            'pending' => $allDocuments->where('status', 'pending')->count(),
            'approved' => $allDocuments->where('status', 'approved')->count(),
            'rejected' => $allDocuments->where('status', 'rejected')->count(),
            'expired' => $allDocuments->filter(fn ($document) => $document->expires_at && $document->expires_at->isPast())->count(),
        ];
        [$documentStatusLabel, $documentStatusBadge] = $this->documentStatusPresentation($documentCounts);
        [$scoreFormatted, $complianceLabel, $complianceBadge] = $this->scorePresentation(
            $supplier->latestSelfAssessment?->percentage
        );
        $totalArea = $lahanItems->sum(fn ($lahan) => (float) ($lahan->luas_ha ?? $lahan->area_ha ?? 0));

        $supplier->setAttribute('calculated_total_area', round($totalArea, 2));
        $supplier->setAttribute('calculated_lahan_count', $lahanItems->count());
        $supplier->setAttribute('calculated_doc_counts', $documentCounts);
        $supplier->setAttribute('calculated_doc_status_label', $documentStatusLabel);
        $supplier->setAttribute('calculated_doc_status_badge', $documentStatusBadge);
        $supplier->setAttribute('calculated_score_formatted', $scoreFormatted);
        $supplier->setAttribute('calculated_compliance_label', $complianceLabel);
        $supplier->setAttribute('calculated_compliance_badge', $complianceBadge);

        return $supplier;
    }

    /**
     * @param  array{total: int, pending: int, approved: int, rejected: int, expired: int}  $counts
     * @return array{string, string}
     */
    private function documentStatusPresentation(array $counts): array
    {
        if ($counts['total'] === 0) {
            return ['Belum Ada', 'bg-gray-100 text-gray-700 border-gray-300'];
        }

        if ($counts['pending'] > 0) {
            return ["Menunggu ({$counts['pending']})", 'bg-amber-100 text-amber-800 border-amber-300'];
        }

        if ($counts['rejected'] > 0) {
            return ["Ditolak ({$counts['rejected']})", 'bg-red-100 text-red-800 border-red-300'];
        }

        return ["Disetujui ({$counts['approved']})", 'bg-emerald-100 text-emerald-800 border-emerald-300'];
    }

    /**
     * @return array{string, string, string}
     */
    private function scorePresentation(mixed $percentage): array
    {
        if ($percentage === null) {
            return ['-', 'Belum Dinilai', 'bg-gray-100 text-gray-700 border-gray-300'];
        }

        $score = (float) $percentage;
        $formatted = number_format($score, 1).'%';

        if ($score >= 80) {
            return [$formatted, 'Layak / Tersertifikasi', 'bg-emerald-100 text-emerald-800 border-emerald-300'];
        }

        if ($score >= 60) {
            return [$formatted, 'Perlu Perbaikan', 'bg-amber-100 text-amber-800 border-amber-300'];
        }

        return [$formatted, 'Belum Memenuhi', 'bg-red-100 text-red-800 border-red-300'];
    }
}

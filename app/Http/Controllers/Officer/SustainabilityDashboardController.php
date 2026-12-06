<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Lahan;
use App\Models\Plot;
use App\Models\Supplier;
use App\Services\SustainabilityDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SustainabilityDashboardController extends Controller
{
    public function __construct(
        protected SustainabilityDashboardService $dashboardService
    ) {}

    /**
     * Tampilkan Dashboard Sustainability Officer dengan ringkasan KPI,
     * visualisasi status evaluasi, dan tabel monitoring pemasok terfilter.
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'document_status', 'score_category']);

        $metrics = $this->dashboardService->getSummaryMetrics();
        $suppliers = $this->dashboardService->getSuppliers($filters, 10);

        // Data pendukung untuk kompatibilitas riwayat dan widget ringkas
        $lahanCount = Lahan::query()->count();
        if ($lahanCount === 0) {
            $lahanCount = Plot::query()->count();
        }

        $recentSuppliers = Supplier::query()->latest()->take(5)->get();
        $recentDocuments = Document::query()
            ->with(['lahan.supplier', 'plot.supplier'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboards.officer', [
            'metrics' => $metrics,
            'suppliers' => $suppliers,
            'filters' => $filters,
            // Kompatibilitas dengan DashboardTest dan widget Sprint 1
            'supplierCount' => $metrics['total_suppliers'],
            'activeSupplierCount' => $metrics['active_suppliers'],
            'plotCount' => $lahanCount,
            'lahanCount' => $lahanCount,
            'documentCount' => $metrics['documents']['total'],
            'pendingDocumentCount' => $metrics['documents']['pending'],
            'rejectedDocumentCount' => $metrics['documents']['rejected'],
            'recentSuppliers' => $recentSuppliers,
            'recentDocuments' => $recentDocuments,
            'officerExtras' => $this->officerExtras(),
        ]);
    }

    /**
     * Data tambahan untuk membedakan pemasok aktif vs beroperasi serta
     * rekap status dokumen versi terbaru per (lahan_id, type).
     *
     * @return array<string, mixed>
     */
    public function officerExtras(): array
    {
        $totalSuppliers = Supplier::query()->count();
        $activeStatusSuppliers = Supplier::active()->count();
        $operableSuppliers = Supplier::operable()->count();

        $currentStatusCounts = Document::current()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $currentApproved = (int) ($currentStatusCounts['approved'] ?? 0);
        $currentPending = (int) ($currentStatusCounts['pending'] ?? 0);
        $currentRejected = (int) ($currentStatusCounts['rejected'] ?? 0);
        $currentTotal = (int) $currentStatusCounts->sum();
        $currentExpired = Document::current()
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', today())
            ->count();

        return [
            'suppliers' => [
                'total' => $totalSuppliers,
                'active_status' => $activeStatusSuppliers,
                'operable' => $operableSuppliers,
            ],
            'documents' => [
                'total' => $currentTotal,
                'approved' => $currentApproved,
                'pending' => $currentPending,
                'rejected' => $currentRejected,
                'expired' => $currentExpired,
            ],
        ];
    }
}

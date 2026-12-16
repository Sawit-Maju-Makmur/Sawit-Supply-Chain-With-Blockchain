<?php

namespace App\Services;

use App\Models\Document;
use App\Models\BatchIssue;
use App\Models\Lahan;
use App\Models\LandArea;
use App\Models\PengirimanTbs;
use App\Models\Plot;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Shared dashboard summaries. System-wide summaries are cached; operational
 * shipment data is loaded fresh so exporters can act on current statuses.
 */
class DashboardService
{
    public function systemSummary(): array
    {
        return Cache::remember('dashboard.system_summary', 300, function () {
            $lahanCount = Lahan::query()->count();
            $plotCount = Plot::query()->count();

            return [
                'supplierCount' => Supplier::query()->count(),
                'activeSupplierCount' => Supplier::operable()->count(),
                'lahanCount' => $lahanCount,
                'plotCount' => $plotCount,
                'documentCount' => Document::query()->count(),
                'pendingDocumentCount' => Document::query()->where('status', 'pending')->count(),
                'rejectedDocumentCount' => Document::query()->where('status', 'rejected')->count(),
                'recentSuppliers' => Supplier::query()->latest()->take(5)->get(),
                'recentDocuments' => Document::query()->with(['lahan.supplier', 'plot.supplier'])->latest()->take(5)->get(),
            ];
        });
    }

    public function supplierSummary(User $user): array
    {
        $supplier = $user->ensureSupplier();
        $lahanQuery = $supplier->lahans();
        $documents = Document::query()
            ->where(function ($query) use ($supplier): void {
                $query->whereHas('lahan', fn ($q) => $q->where('supplier_id', $supplier->id))
                    ->orWhereHas('plot', fn ($q) => $q->where('supplier_id', $supplier->id));
            });

        return [
            'supplier' => $supplier,
            'lahanCount' => $lahanQuery->count(),
            'plotCount' => $lahanQuery->count(),
            'landAreaCount' => LandArea::query()->where('user_id', $user->id)->count(),
            'documentCount' => (clone $documents)->count(),
            'pendingDocumentCount' => (clone $documents)->where('status', 'pending')->count(),
            'openBatchIssueCount' => $supplier->batchIssues()->where('status', 'open')->count(),
            'recentDocuments' => (clone $documents)->with(['lahan', 'plot'])->latest()->take(5)->get(),
            'recentLahans' => $lahanQuery->latest()->take(3)->get(),
            'recentPlots' => $lahanQuery->latest()->take(3)->get(),
            'recentLandAreas' => LandArea::query()->where('user_id', $user->id)->latest()->take(3)->get(),
        ];
    }

    public function exporterSummary(User $user): array
    {
        $statusCounts = PengirimanTbs::query()
            ->selectRaw('status_pengiriman, COUNT(*) as aggregate')
            ->groupBy('status_pengiriman')
            ->pluck('aggregate', 'status_pengiriman');

        $shipmentsNeedingAttention = PengirimanTbs::query()
            ->whereIn('status_pengiriman', ['dalam_perjalanan', 'tiba_di_mill'])
            ->with(['supplier', 'lahan.supplier'])
            ->latest('updated_at')
            ->take(8)
            ->get();

        $supplierIds = $shipmentsNeedingAttention
            ->map(fn (PengirimanTbs $shipment) => $shipment->supplier_id ?? $shipment->lahan?->supplier_id)
            ->filter()
            ->unique()
            ->values();

        $operableSupplierIds = Supplier::query()
            ->whereKey($supplierIds->all())
            ->operable()
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $shipmentsNeedingAttention->each(function (PengirimanTbs $shipment) use ($operableSupplierIds): void {
            $supplierId = $shipment->supplier_id ?? $shipment->lahan?->supplier_id;
            $shipment->setAttribute(
                'supplier_operable',
                $supplierId !== null && in_array((int) $supplierId, $operableSupplierIds, true)
            );
        });

        return [
            'waitingDepartureCount' => (int) ($statusCounts['dipanen'] ?? 0),
            'inTransitCount' => (int) ($statusCounts['dalam_perjalanan'] ?? 0),
            'awaitingVerificationCount' => (int) ($statusCounts['tiba_di_mill'] ?? 0),
            'readyForExportCount' => (int) ($statusCounts['terverifikasi'] ?? 0),
            'readyForExportWeightKg' => (float) PengirimanTbs::query()
                ->where('status_pengiriman', 'terverifikasi')
                ->sum('berat_tbs_kg'),
            'myBatchIssueCount' => BatchIssue::query()->where('reported_by', $user->id)->count(),
            'shipmentsNeedingAttention' => $shipmentsNeedingAttention,
            'readyShipments' => PengirimanTbs::query()
                ->where('status_pengiriman', 'terverifikasi')
                ->with(['supplier', 'lahan.supplier'])
                ->latest('updated_at')
                ->take(5)
                ->get(),
        ];
    }

    public function clearCache(): void
    {
        Cache::forget('dashboard.system_summary');
    }
}

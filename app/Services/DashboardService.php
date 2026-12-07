<?php

namespace App\Services;

use App\Models\Document;
use App\Models\LandArea;
use App\Models\Lahan;
use App\Models\Plot;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Centralised dashboard statistics.
 *
 * Previously each dashboard method (supplier/officer/management/exporter)
 * built its own ad-hoc queries. This service provides shared, cached stats
 * so all role dashboards are consistent and performant.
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
            'recentDocuments' => (clone $documents)->with(['lahan', 'plot'])->latest()->take(5)->get(),
            'recentLahans' => $lahanQuery->latest()->take(3)->get(),
            'recentPlots' => $lahanQuery->latest()->take(3)->get(),
            'recentLandAreas' => LandArea::query()->where('user_id', $user->id)->latest()->take(3)->get(),
        ];
    }

    public function clearCache(): void
    {
        Cache::forget('dashboard.system_summary');
    }
}
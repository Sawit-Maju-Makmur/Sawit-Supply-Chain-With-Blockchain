<?php

namespace App\Http\Controllers\Exporter;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Harvest;
use App\Models\PengirimanTbs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExporterController extends Controller
{
    public function traceability(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status_pengiriman' => ['nullable', Rule::in(array_keys(PengirimanTbs::STATUSES))],
        ]);

        $search = trim($filters['search'] ?? '');

        $query = PengirimanTbs::query()
            ->with(['lahan.supplier', 'supplier'])
            ->withCount(['issues as open_issues_count' => fn ($issues) => $issues->where('status', 'open')])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('kode_batch', 'like', '%'.$search.'%')
                        ->orWhereHas('lahan', fn ($lahans) => $lahans->where('nama_kebun', 'like', '%'.$search.'%'))
                        ->orWhereHas('supplier', fn ($suppliers) => $suppliers->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('lahan.supplier', fn ($suppliers) => $suppliers->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when(
                $filters['status_pengiriman'] ?? null,
                fn ($query, $status) => $query->where('status_pengiriman', $status)
            );

        $pengirimanTbs = $query->latest()->paginate(15)->withQueryString();

        $statistics = [
            'total' => PengirimanTbs::count(),
            'dipanen' => PengirimanTbs::where('status_pengiriman', 'dipanen')->count(),
            'dalam_perjalanan' => PengirimanTbs::where('status_pengiriman', 'dalam_perjalanan')->count(),
            'tiba_di_mill' => PengirimanTbs::where('status_pengiriman', 'tiba_di_mill')->count(),
            'terverifikasi' => PengirimanTbs::where('status_pengiriman', 'terverifikasi')->count(),
        ];

        return view('exporter.traceability.index', compact('pengirimanTbs', 'statistics', 'filters'));
    }

    public function show(PengirimanTbs $pengirimanTbs): View
    {
        $pengirimanTbs->load([
            'lahan.supplier',
            'supplier',
            'scanEvents.scanner',
            'harvest',
            'issues' => fn ($issues) => $issues->with('reporter')->latest(),
        ]);

        $supplier = $pengirimanTbs->supplier ?? $pengirimanTbs->lahan?->supplier;
        $supplierOperable = $supplier?->isActive() ?? false;

        $documents = Document::query()
            ->where(function ($query) use ($supplier): void {
                if ($supplier) {
                    $query->whereHas('lahan', fn ($q) => $q->where('supplier_id', $supplier->id))
                        ->orWhereHas('plot', fn ($q) => $q->where('supplier_id', $supplier->id));
                }
            })
            ->latest()
            ->take(5)
            ->get();

        return view('exporter.traceability.show', compact(
            'pengirimanTbs',
            'supplier',
            'supplierOperable',
            'documents'
        ));
    }

    public function receive(Request $request, PengirimanTbs $pengirimanTbs): RedirectResponse
    {
        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'accuracy_m' => ['nullable', 'numeric', 'min:0', 'max:100000', 'required_with:latitude,longitude'],
        ]);

        $result = DB::transaction(function () use ($pengirimanTbs, $request, $validated): string {
            $shipment = PengirimanTbs::query()
                ->whereKey($pengirimanTbs->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $supplier = $shipment->supplier ?? $shipment->lahan?->supplier;
            if (! $supplier || ! $supplier->isActive()) {
                return 'supplier_blocked';
            }

            if ($shipment->status_pengiriman !== 'dalam_perjalanan') {
                return 'shipment_not_ready';
            }

            $receivedAt = now(config('app.timezone'));
            $shipment->update([
                'status_pengiriman' => 'tiba_di_mill',
                'waktu_tiba_mill' => $receivedAt,
            ]);
            $shipment->scanEvents()->create([
                'user_id' => $request->user()->id,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'accuracy_m' => $validated['accuracy_m'] ?? null,
                'scanned_at' => $receivedAt,
            ]);

            return 'received';
        });

        if ($result !== 'received') {
            $message = match ($result) {
                'supplier_blocked' => 'Penerimaan diblokir sampai pemasok aktif dan dokumen legalitasnya disetujui serta masih berlaku.',
                'shipment_not_ready' => 'Hanya pengiriman dengan status Dalam Perjalanan yang dapat diterima di mill.',
            };

            return redirect()
                ->route('eksportir.traceability.show', $pengirimanTbs)
                ->with('error', $message);
        }

        return redirect()
            ->route('eksportir.traceability.show', $pengirimanTbs)
            ->with('success', 'Batch TBS telah diterima di mill dan scan penerimaan dicatat.');
    }

    public function verify(Request $request, PengirimanTbs $pengirimanTbs): RedirectResponse
    {
        $result = DB::transaction(function () use ($pengirimanTbs, $request): string {
            $shipment = PengirimanTbs::query()
                ->whereKey($pengirimanTbs->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $supplier = $shipment->supplier ?? $shipment->lahan?->supplier;
            if (! $supplier || ! $supplier->isActive()) {
                return 'supplier_blocked';
            }

            if ($shipment->status_pengiriman !== 'tiba_di_mill') {
                return 'shipment_not_ready';
            }

            $shipment->update([
                'status_pengiriman' => 'terverifikasi',
                'verified_by' => $request->user()->id,
            ]);

            return 'verified';
        });

        if ($result !== 'verified') {
            $message = match ($result) {
                'supplier_blocked' => 'Verifikasi diblokir sampai pemasok aktif dan dokumen legalitasnya disetujui serta masih berlaku.',
                'shipment_not_ready' => 'Hanya batch yang sudah tiba di mill yang dapat diverifikasi.',
            };

            return redirect()
                ->route('eksportir.traceability.show', $pengirimanTbs)
                ->with('error', $message);
        }

        return redirect()
            ->route('eksportir.traceability.show', $pengirimanTbs)
            ->with('success', 'Batch TBS telah terverifikasi dan siap untuk ekspor.');
    }

    public function scanForm(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        if (filled($validated['token'] ?? null)) {
            return redirect()->route('eksportir.scan.qr', ['token' => $validated['token']]);
        }

        return view('exporter.scan');
    }

    public function scanQr(string $token): View
    {
        $harvest = Harvest::where('qr_token', $token)
            ->with(['lahan', 'supplier', 'pengirimanTbs.scanEvents.scanner'])
            ->firstOrFail();

        $supplier = $harvest->supplier;
        $supplierOperable = $supplier?->isActive() ?? false;

        return view('exporter.verify', compact(
            'harvest',
            'supplierOperable'
        ));
    }
}

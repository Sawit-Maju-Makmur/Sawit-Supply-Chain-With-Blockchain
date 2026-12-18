<?php

namespace App\Http\Controllers\Exporter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exporter\StoreBatchIssueRequest;
use App\Models\BatchIssue;
use App\Models\PengirimanTbs;
use App\Notifications\BatchIssueReported;
use App\Services\BlockchainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BatchIssueController extends Controller
{
    public function index(Request $request): View
    {
        $issues = BatchIssue::query()
            ->where('reported_by', $request->user()->id)
            ->with(['pengirimanTbs', 'supplier'])
            ->latest()
            ->paginate(15);

        return view('exporter.issues.index', compact('issues'));
    }

    public function store(StoreBatchIssueRequest $request, PengirimanTbs $pengirimanTbs): RedirectResponse
    {
        $result = DB::transaction(function () use ($pengirimanTbs, $request): BatchIssue|string {
            $shipment = PengirimanTbs::query()
                ->whereKey($pengirimanTbs->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $shipment->load(['supplier', 'lahan.supplier']);

            if (! in_array($shipment->status_pengiriman, ['dalam_perjalanan', 'tiba_di_mill', 'terverifikasi'], true)) {
                return 'shipment_not_reportable';
            }

            $supplier = $shipment->supplier ?? $shipment->lahan?->supplier;
            if (! $supplier) {
                return 'supplier_missing';
            }

            $validated = $request->validated();
            $duplicate = BatchIssue::query()
                ->where('pengiriman_tbs_id', $shipment->id)
                ->where('reported_by', $request->user()->id)
                ->where('category', $validated['category'])
                ->where('status', 'open')
                ->exists();
            if ($duplicate) {
                return 'duplicate_issue';
            }

            $issue = BatchIssue::create([
                ...$validated,
                'pengiriman_tbs_id' => $shipment->id,
                'supplier_id' => $supplier->id,
                'reported_by' => $request->user()->id,
                'status' => 'open',
            ]);

            app(BlockchainService::class)->recordBatchIssue($issue);
            $supplier->user?->notify(new BatchIssueReported($issue));

            return $issue;
        });

        if (is_string($result)) {
            $message = match ($result) {
                'shipment_not_reportable' => 'Laporan hanya dapat dikirim untuk batch yang sudah dalam perjalanan.',
                'supplier_missing' => 'Laporan tidak dapat dikirim karena pemasok batch tidak tersedia.',
                'duplicate_issue' => 'Laporan terbuka dengan kategori ini sudah pernah dikirim untuk batch tersebut.',
            };

            return redirect()
                ->route('eksportir.traceability.show', $pengirimanTbs)
                ->with('error', $message);
        }

        return redirect()
            ->route('eksportir.traceability.show', $pengirimanTbs)
            ->with('success', 'Laporan masalah batch berhasil dikirim ke pemasok.');
    }
}

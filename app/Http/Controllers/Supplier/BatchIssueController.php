<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\RespondBatchIssueRequest;
use App\Models\BatchIssue;
use App\Notifications\BatchIssueResponded;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BatchIssueController extends Controller
{
    public function index(Request $request): View
    {
        $supplier = $request->user()->ensureSupplier();
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'in:open,diakui,ditindaklanjuti'],
        ]);

        $issues = BatchIssue::query()
            ->where('supplier_id', $supplier->id)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->with(['pengirimanTbs', 'reporter'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('supplier.issues.index', compact('issues', 'filters'));
    }

    public function show(Request $request, BatchIssue $batchIssue): View
    {
        $supplier = $request->user()->ensureSupplier();
        abort_unless($batchIssue->supplier_id === $supplier->id, 404);

        $batchIssue->load(['pengirimanTbs', 'reporter']);

        return view('supplier.issues.show', compact('batchIssue'));
    }

    public function respond(RespondBatchIssueRequest $request, BatchIssue $batchIssue): RedirectResponse
    {
        $supplier = $request->user()->ensureSupplier();

        $issue = DB::transaction(function () use ($batchIssue, $request, $supplier): BatchIssue {
            $issue = BatchIssue::query()
                ->whereKey($batchIssue->getKey())
                ->where('supplier_id', $supplier->id)
                ->lockForUpdate()
                ->firstOrFail();
            $issue->update([
                ...$request->validated(),
                'responded_at' => now(),
            ]);
            $issue->load(['pengirimanTbs', 'reporter']);
            $issue->reporter?->notify(new BatchIssueResponded($issue));

            return $issue;
        });

        return redirect()
            ->route('pemasok.issues.show', $issue)
            ->with('success', 'Tanggapan laporan berhasil dikirim.');
    }
}

<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Supplier;
use App\Notifications\DocumentRejected;
use App\Notifications\DocumentApproved;
use App\Notifications\SupplierStatusChanged;
use App\Services\SupplierStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentReviewController extends Controller
{
    public function index(): View
    {
        $documents = Document::query()
            ->with(['lahan.supplier', 'plot.supplier', 'reviewedBy'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(20);

        return view('officer.documents.index', compact('documents'));
    }

    public function review(Request $request, Document $document): RedirectResponse
    {
        $validated = $this->validateDecision($request);

        if ($document->status !== 'pending') {
            return back()->with('error', 'Hanya dokumen yang masih menunggu yang dapat diputuskan.');
        }

        if ($blocked = $this->approvalBlockedResponse($document, $validated)) {
            return $blocked;
        }

        $this->applyDecision($document, $validated, $request);

        return back()->with('success', $validated['status'] === 'approved'
            ? 'Dokumen legalitas disetujui.'
            : 'Dokumen legalitas ditolak dan status pemasok aktif dinonaktifkan.');
    }

    private function validateDecision(Request $request): array
    {
        return $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:2000', 'required_if:status,rejected'],
        ], [
            'review_notes.required_if' => 'Alasan wajib diisi saat dokumen ditolak.',
        ]);
    }

    private function approvalBlockedResponse(Document $document, array $validated): ?RedirectResponse
    {
        if ($validated['status'] !== 'approved') {
            return null;
        }

        if ($document->expires_at?->lt(today())) {
            return back()
                ->withErrors(['status' => 'Dokumen yang sudah kedaluwarsa tidak dapat disetujui.'])
                ->withInput();
        }

        if (! $document->file_path || ! Storage::disk('local')->exists($document->file_path)) {
            return back()
                ->withErrors(['status' => 'Berkas dokumen tidak tersedia sehingga tidak dapat disetujui.'])
                ->withInput();
        }

        return null;
    }

    private function applyDecision(Document $document, array $validated, Request $request): void
    {
        DB::transaction(function () use ($document, $validated, $request): void {
            $document->update([
                'status' => $validated['status'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => isset($validated['review_notes']) ? trim($validated['review_notes']) : null,
            ]);

            $document->loadMissing(['lahan.supplier.user', 'plot.supplier.user']);
            $supplier = $document->lahan?->supplier ?? $document->plot?->supplier;

            // Kirim notifikasi hasil peninjauan langsung, tanpa queue worker.
            $this->notifyDecision($supplier, $document, $validated['status']);

            if ($validated['status'] === 'rejected' && $supplier?->status === Supplier::STATUS_ACTIVE) {
                $reason = 'Dokumen '.$document->type.' ditolak: '.$validated['review_notes'];
                $this->deactivateAfterRejection($supplier, $request, $reason);
            }
        });
    }

    private function notifyDecision(?Supplier $supplier, Document $document, string $status): void
    {
        if (! $supplier?->user) {
            return;
        }

        $notification = $status === 'rejected'
            ? new DocumentRejected($document)
            : new DocumentApproved($document);

        $supplier->user->notify($notification);
    }

    private function deactivateAfterRejection(Supplier $supplier, Request $request, string $reason): void
    {
        $fromStatus = $supplier->status;

        (new SupplierStatusService())->deactivate($supplier, $request, $reason);

        // ── Kirim notifikasi perubahan status ke pemasok ─────────────────────
        if ($supplier->user) {
            $supplier->user->notify(new SupplierStatusChanged(
                fromStatus: $fromStatus,
                toStatus: Supplier::STATUS_INACTIVE,
                reason: $reason,
            ));
        }
    }

    public function download(Document $document): StreamedResponse
    {
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download(
            $document->file_path,
            basename($document->original_filename ?: $document->file_path),
        );
    }
}

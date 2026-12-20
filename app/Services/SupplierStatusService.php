<?php

namespace App\Services;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Centralised supplier status transitions.
 *
 * Previously split between:
 *   - DocumentReviewController::review() (rejection deactivates supplier)
 *   - SupplierController::updateStatus() (management activate/deactivate)
 *
 * Both callers now delegate here so status changes, reasons, and audit logs
 * are always consistent.
 */
class SupplierStatusService
{
    public function activate(Supplier $supplier, Request $request, ?string $reason = null): void
    {
        if ($supplier->status === Supplier::STATUS_ACTIVE) {
            return;
        }

        if (! $supplier->hasValidCertification()) {
            throw new \DomainException(
                'Pemasok belum dapat diaktifkan karena semua dokumen legalitas harus disetujui dan belum kedaluwarsa.'
            );
        }

        $context = new SupplierStatusTransition(
            actorId: $request->user()->id,
            reason: null,
        );

        $this->transition($supplier, Supplier::STATUS_ACTIVE, $context);
    }

    public function deactivate(Supplier $supplier, Request $request, string $reason): void
    {
        if ($supplier->status === Supplier::STATUS_INACTIVE) {
            return;
        }

        $context = new SupplierStatusTransition(
            actorId: $request->user()->id,
            reason: $reason,
        );

        $this->transition($supplier, Supplier::STATUS_INACTIVE, $context);
    }

    private function transition(
        Supplier $supplier,
        string $newStatus,
        SupplierStatusTransition $context,
    ): void {
        $from = $supplier->status;

        $supplier->update([
            'status' => $newStatus,
            'deactivation_reason' => $newStatus === Supplier::STATUS_INACTIVE ? $context->reason : null,
            'deactivated_at' => $newStatus === Supplier::STATUS_INACTIVE ? now() : null,
        ]);

        $supplier->statusLogs()->create([
            'user_id' => $context->actorId,
            'from_status' => $from,
            'to_status' => $newStatus,
            'reason' => $context->reason,
        ]);
    }

    /**
     * Apply status filter to a supplier query (reused by index/export).
     */
    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        return $query->when($status, fn ($q) => $q->where('status', $status));
    }
}

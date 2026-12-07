<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Centralised document-eligibility logic.
 *
 * Previously this logic was scattered across:
 *   - Supplier::isActive() / hasValidCertification()
 *   - Supplier::scopeOperable()
 *   - HarvestController::startShipment()
 *   - TraceabilityController::index()/show()/updateStatus()
 *   - DocumentReviewController::review()
 *
 * All consumers below delegate to this single source of truth.
 */
class DocumentEligibilityService
{
    /**
     * The most recent document per (owner_type, owner_id, type).
     *
     * @param  Builder  $query  Document query already scoped to a supplier's lahan/plot
     * @param  string  $ownerColumn  'lahan_id' or 'plot_id'
     * @return void
     */
    private function scopeCurrentDocument(Builder $query, string $ownerColumn): void
    {
        $query->whereNotExists(function (QueryBuilder $newer) use ($ownerColumn): void {
            $newer->selectRaw('1')
                ->from('documents as newer_documents')
                ->whereColumn('newer_documents.type', 'documents.type')
                ->whereColumn('newer_documents.'.$ownerColumn, 'documents.'.$ownerColumn)
                ->whereColumn('newer_documents.id', '>', 'documents.id');
        });
    }

    /**
     * Determine whether a supplier is "operable" (active + all required docs valid).
     *
     * Mirrors Supplier::scopeOperable() but works on a single model instance
     * without re-querying the entire supplier table.
     */
    public function isSupplierOperable(Supplier $supplier): bool
    {
        if ($supplier->status !== Supplier::STATUS_ACTIVE) {
            return false;
        }

        return $this->hasValidCertification($supplier);
    }

    /**
     * Check whether every current document for a supplier is approved, has a file,
     * and is not expired.
     */
    public function hasValidCertification(Supplier $supplier): bool
    {
        $documents = Document::query()
            ->where(function (Builder $query) use ($supplier): void {
                $query->whereHas('lahan', fn ($q) => $q->where('supplier_id', $supplier->getKey()))
                    ->orWhereHas('plot', fn ($q) => $q->where('supplier_id', $supplier->getKey()));
            })
            ->orderByDesc('documents.id')
            ->get()
            ->unique(function (Document $document): string {
                $owner = $document->lahan_id !== null
                    ? 'lahan:'.$document->lahan_id
                    : 'plot:'.$document->plot_id;

                return $owner.':'.$document->type;
            })
            ->values();

        return $documents->isNotEmpty()
            && $documents->every(fn (Document $document): bool => $document->status === 'approved'
                && filled($document->file_path)
                && ($document->expires_at === null || ! $document->expires_at->lt(today())));
    }

    /**
     * Apply the "operable" scope to a supplier query (used for indexes/dashboards).
     */
    public function scopeOperable(Builder $query): Builder
    {
        $currentDocument = function (Builder $documents, string $ownerColumn): void {
            $this->scopeCurrentDocument($documents, $ownerColumn);
        };

        return $query
            ->where('status', Supplier::STATUS_ACTIVE)
            ->where(function (Builder $q) use ($currentDocument): void {
                $q->whereHas('lahans.documents', function (Builder $documents) use ($currentDocument): void {
                    $currentDocument($documents, 'lahan_id');
                    $documents->where('status', 'approved')
                        ->whereNotNull('file_path')
                        ->where(function (Builder $expiry): void {
                            $expiry->whereNull('expires_at')
                                ->orWhereDate('expires_at', '>=', today());
                        });
                })->orWhereHas('plots.documents', function (Builder $documents) use ($currentDocument): void {
                    $documents->whereNull('documents.lahan_id');
                    $currentDocument($documents, 'plot_id');
                    $documents->where('status', 'approved')
                        ->whereNotNull('file_path')
                        ->where(function (Builder $expiry): void {
                            $expiry->whereNull('expires_at')
                                ->orWhereDate('expires_at', '>=', today());
                        });
                });
            })
            ->whereDoesntHave('lahans.documents', function (Builder $documents) use ($currentDocument): void {
                $currentDocument($documents, 'lahan_id');
                $documents->where(function (Builder $invalid): void {
                    $invalid->where('status', '!=', 'approved')
                        ->orWhereNull('file_path')
                        ->orWhereDate('expires_at', '<', today());
                });
            })
            ->whereDoesntHave('plots.documents', function (Builder $documents) use ($currentDocument): void {
                $documents->whereNull('documents.lahan_id');
                $currentDocument($documents, 'plot_id');
                $documents->where(function (Builder $invalid): void {
                    $invalid->where('status', '!=', 'approved')
                        ->orWhereNull('file_path')
                        ->orWhereDate('expires_at', '<', today());
                });
            });
    }
}

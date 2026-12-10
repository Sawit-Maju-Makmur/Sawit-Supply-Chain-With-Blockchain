<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\AssessmentCriterion;
use App\Models\Document;
use App\Models\PengirimanTbs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TraceabilityController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status_pengiriman' => ['nullable', Rule::in(array_keys(PengirimanTbs::STATUSES))],
        ]);
        $search = trim($filters['search'] ?? '');

        $query = PengirimanTbs::query()
            ->with(['lahan.supplier', 'supplier'])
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
        $criteria = AssessmentCriterion::query()
            ->where('category', AssessmentCriterion::CATEGORY_TRACEABILITY)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
        $pengirimanTbs->getCollection()->each(function (PengirimanTbs $pengiriman) use ($criteria): void {
            $supplier = $pengiriman->supplier ?? $pengiriman->lahan?->supplier;
            $supplierOperable = $supplier?->isActive() ?? false;
            $pengiriman->setAttribute('supplier_operable', $supplierOperable);
            $pengiriman->setAttribute(
                'traceability_evaluation',
                $pengiriman->traceabilityEvaluation($criteria, $supplierOperable)
            );
        });

        $statistics = [
            'total' => PengirimanTbs::count(),
            'dalam_perjalanan' => PengirimanTbs::where('status_pengiriman', 'dalam_perjalanan')->count(),
            'tiba_di_mill' => PengirimanTbs::where('status_pengiriman', 'tiba_di_mill')->count(),
            'terverifikasi' => PengirimanTbs::where('status_pengiriman', 'terverifikasi')->count(),
        ];

        return view('officer.traceability.index', compact('pengirimanTbs', 'statistics', 'filters'));
    }

    public function show(PengirimanTbs $pengirimanTbs): View
    {
        $pengirimanTbs->load([
            'lahan.documents',
            'lahan.supplier.latestSelfAssessment',
            'lahan.supplier',
            'supplier',
            'supplier.latestSelfAssessment',
            'scanEvents.scanner',
            'verifier',
        ]);

        $supplier = $pengirimanTbs->supplier ?? $pengirimanTbs->lahan?->supplier;
        $supplierOperable = $supplier?->isActive() ?? false;
        $traceabilityCriteria = AssessmentCriterion::query()
            ->where('category', AssessmentCriterion::CATEGORY_TRACEABILITY)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
        $traceabilityEvaluation = $pengirimanTbs->traceabilityEvaluation($traceabilityCriteria, $supplierOperable);

        return view('officer.traceability.show', compact(
            'pengirimanTbs',
            'supplier',
            'supplierOperable',
            'traceabilityCriteria',
            'traceabilityEvaluation',
        ));
    }

    public function downloadDocument(Document $document): StreamedResponse
    {
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download(
            $document->file_path,
            basename($document->original_filename ?: $document->file_path),
        );
    }

    public function updateStatus(Request $request, PengirimanTbs $pengirimanTbs): RedirectResponse
    {
        $validated = $request->validate([
            'status_pengiriman' => ['required', Rule::in(array_keys(PengirimanTbs::STATUSES))],
            'catatan_officer' => ['nullable', 'string', 'max:2000'],
        ]);

        $supplier = $pengirimanTbs->supplier ?? $pengirimanTbs->lahan?->supplier;
        if (! $supplier || ! $supplier->isActive()) {
            return redirect()
                ->route('officer.traceability.show', $pengirimanTbs)
                ->with('error', 'Aksi operasional diblokir sampai pemasok aktif dan seluruh dokumen legalitas disetujui serta masih berlaku.');
        }

        $status = $validated['status_pengiriman'];
        $attributes = [
            'status_pengiriman' => $status,
            'catatan_officer' => isset($validated['catatan_officer'])
                ? trim($validated['catatan_officer'])
                : null,
            'verified_by' => $status === 'terverifikasi' ? $request->user()->id : null,
        ];
        $timestamp = now(config('app.timezone'));

        if ($status === 'dalam_perjalanan') {
            $attributes['waktu_berangkat'] = $pengirimanTbs->waktu_berangkat ?? $timestamp;
        }

        if (in_array($status, ['tiba_di_mill', 'terverifikasi'], true)) {
            $attributes['waktu_tiba_mill'] = $pengirimanTbs->waktu_tiba_mill ?? $timestamp;
        }

        $pengirimanTbs->update($attributes);

        return redirect()
            ->route('officer.traceability.show', $pengirimanTbs)
            ->with('success', 'Status pengiriman TBS berhasil diperbarui.');
    }
}

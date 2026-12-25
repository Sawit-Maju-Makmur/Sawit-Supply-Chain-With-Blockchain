<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Lahan;
use App\Models\Plot;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SupplierDocumentController extends Controller
{
    public function index(Request $request): View
    {
        $supplier = $request->user()->ensureSupplier();
        $lahans = $supplier->lahans()->with('documents')->latest()->get();

        return view('supplier.documents.index', compact('supplier', 'lahans'));
    }

    public function store(Request $request, Lahan $lahan): RedirectResponse
    {
        $supplier = $request->user()->ensureSupplier();
        abort_unless($lahan->supplier_id === $supplier->id, 404);

        $documents = $request->all()['documents'] ?? null;
        if ($documents === null && $request->hasFile('file')) {
            $documents = [[
                'type' => $request->input('type'),
                'expires_at' => $request->input('expires_at'),
                'file' => $request->file('file'),
            ]];
        }

        $validated = Validator::make(
            ['documents' => $documents],
            [
                'documents' => ['required', 'array', 'min:1'],
                'documents.*.type' => ['required', 'string', Rule::in(array_keys(Document::TYPES))],
                'documents.*.expires_at' => ['nullable', 'date'],
                'documents.*.file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            ],
        )->validate();

        $storedDocuments = [];

        try {
            foreach ($validated['documents'] as $document) {
                $file = $document['file'];
                $path = $file->store('legal-documents/'.$supplier->id, 'local');
                if (! $path) {
                    throw new RuntimeException('Berkas legalitas gagal disimpan.');
                }

                $storedDocuments[] = [
                    'type' => $document['type'],
                    'expires_at' => $document['expires_at'] ?? null,
                    'file_path' => $path,
                    'original_filename' => $file->getClientOriginalName(),
                    'status' => 'pending',
                ];
            }

            DB::transaction(function () use ($lahan, $storedDocuments): void {
                foreach ($storedDocuments as $document) {
                    $lahan->documents()->create($document);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_column($storedDocuments, 'file_path'));
            throw $exception;
        }

        return redirect()->route('pemasok.documents.index')
            ->with('success', count($storedDocuments).' dokumen berhasil dikirim dan menunggu pemeriksaan.');
    }

    public function download(Request $request, Document $document): StreamedResponse
    {
        $supplier = $request->user()->ensureSupplier();
        abort_unless(
            ($document->lahan && $document->lahan->supplier_id === $supplier->id) ||
            ($document->plot && $document->plot->supplier_id === $supplier->id),
            404
        );

        return $this->downloadDocument($document);
    }

    private function supplierFor(User $user): Supplier
    {
        return Supplier::query()->where('user_id', $user->id)->first()
            ?? Supplier::query()->where('email', $user->email)->firstOrFail();
    }

    private function downloadDocument(Document $document): StreamedResponse
    {
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download(
            $document->file_path,
            basename($document->original_filename ?: $document->file_path),
        );
    }
}

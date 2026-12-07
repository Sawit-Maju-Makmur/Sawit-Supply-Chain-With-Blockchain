<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSelfAssessmentRequest;
use App\Models\Lahan;
use App\Models\AssessmentQuestion;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SelfAssessmentController extends Controller
{
    public function index(Request $request): View
    {
        $supplier = $request->user()->ensureSupplier();
        $assessments = $supplier->selfAssessments()->with('lahan')->latest()->paginate(10);

        return view('assessments.index', compact('assessments', 'supplier'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $supplier = $request->user()->ensureSupplier();

        if ($redirect = $this->incompleteProfileRedirect($supplier)) {
            return $redirect;
        }

        $lahans = Lahan::query()
            ->where('supplier_id', $supplier->id)
            ->orderBy('nama_kebun')
            ->get();

        if ($lahans->isEmpty()) {
            return redirect()
                ->route('lahan.create')
                ->with('error', 'Tambahkan data lahan terlebih dahulu sebelum mengisi self-assessment.');
        }

        return view('assessments.create', [
            'supplier'   => $supplier,
            'lahans'     => $lahans,
            'supplier' => $supplier,
            'supplierOperable' => $supplier->isActive(),
            'lahans' => $lahans,
            'categories' => config('assessment.categories'),
            'options' => config('assessment.options'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $supplier = $request->user()->ensureSupplier();

        if ($redirect = $this->incompleteProfileRedirect($supplier)) {
            return $redirect;
        }

        if (! Lahan::query()->where('supplier_id', $supplier->id)->exists()) {
            return redirect()
                ->route('lahan.create')
                ->with('error', 'Tambahkan data lahan terlebih dahulu sebelum mengisi self-assessment.');
        }

        $validatedRequest = app(StoreSelfAssessmentRequest::class);
        $data = $validatedRequest->validated();
        $lahan = Lahan::query()->findOrFail($data['lahan_id']);
        abort_unless((int) $lahan->supplier_id === (int) $supplier->id, 403, 'Anda tidak berhak menggunakan lahan ini.');

        $result = SelfAssessment::calculate($data['answers']);

        $data['supplier_id'] = $supplier->id;
        $data['user_id']     = $request->user()->id;
        $data['lahan_id']    = $lahan->id;
        $data['nama_petani'] = mb_substr((string) $supplier->name, 0, 100);
        $data['nama_kebun']  = mb_substr((string) $lahan->nama_kebun, 0, 100);
        $data['luas_lahan']  = $lahan->luas_ha;
        $data['lokasi']      = mb_substr((string) $lahan->lokasi, 0, 255);
        $data = $request->validated();
        $answers = $data['answers'];
        unset($data['answers']);

        $data['supplier_id'] = $supplier->id;
        $data['user_id'] = $request->user()->id;
        $data['nama_petani'] = mb_substr((string) $supplier->name, 0, 100);
        $data['nama_kebun'] = mb_substr((string) $lahan->nama_kebun, 0, 100);
        $data['lokasi'] = mb_substr((string) $lahan->lokasi, 0, 255);
        $data['luas_lahan'] = $lahan->luas_ha;

        $assessment = SelfAssessment::create($data + $result);

        return redirect()
            ->route('assessments.show', $assessment)
            ->with('success', 'Formulir self-assessment berhasil disimpan dan dievaluasi.');
    }

    private function incompleteProfileRedirect(Supplier $supplier): ?RedirectResponse
    {
        if ($supplier->isProfileComplete()) {
            return null;
        }

        $missing = implode(', ', $supplier->missingProfileFields());

        return redirect()
            ->route('pemasok.profile.edit')
            ->with('error', "Lengkapi Profil Usaha terlebih dahulu: {$missing}.");
    }

    public function show(Request $request, SelfAssessment $assessment): View
    {
        $supplier = $request->user()->ensureSupplier();
        abort_unless($assessment->supplier_id === $supplier->id, 404);

        $assessment->load(['supplier', 'lahan']);

        return view('assessments.show', [
            'assessment' => $assessment,
            'categories' => config('assessment.categories'),
            'options' => config('assessment.options'),
        ]);
    }

    public function destroy(Request $request, SelfAssessment $assessment): RedirectResponse
    {
        $supplier = $request->user()->ensureSupplier();
        abort_unless($assessment->supplier_id === $supplier->id, 404);

        $assessment->delete();

        return redirect()
            ->route('assessments.index')
            ->with('success', 'Data self-assessment berhasil dihapus.');
    }
}

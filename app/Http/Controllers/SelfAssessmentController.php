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
            'supplier' => $supplier,
            'lahans' => $lahans,
            'questions' => AssessmentQuestion::active()->ordered()->get()->groupBy('category'),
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

        $validated = $request->validated();
        $lahan = Lahan::query()->findOrFail($validated['lahan_id']);
        abort_unless((int) $lahan->supplier_id === (int) $supplier->id, 403, 'Anda tidak berhak menggunakan lahan ini.');

        $answers = $validated['answers'];
        unset($validated['answers']);

        $result = SelfAssessment::calculate($answers);

        $validated['supplier_id'] = $supplier->id;
        $validated['user_id'] = $request->user()->id;
        $validated['lahan_id'] = $lahan->id;
        $validated['answers'] = $answers;

        $assessment = SelfAssessment::create($validated + $result);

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
            'answersByCategory' => $assessment->answersByCategory(),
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

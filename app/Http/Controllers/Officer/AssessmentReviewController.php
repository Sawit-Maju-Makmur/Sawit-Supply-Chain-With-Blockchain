<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\SelfAssessment;
use Illuminate\Http\Request;

/**
 * Sustainability Officer: melihat seluruh self-assessment dari semua pemasok (hanya baca).
 */
class AssessmentReviewController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $level = $request->query('level');
        $levels = array_column(config('assessment.levels'), 'label');

        $assessments = SelfAssessment::query()
            ->with(['supplier', 'lahan'])
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$q}%"));
            })
            ->when(in_array($level, $levels, true), fn ($query) => $query->where('level', $level))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('officer.self-assessments.index', [
            'assessments'  => $assessments,
            'levels'       => $levels,
            'levelTotals'  => SelfAssessment::query()->selectRaw('level, COUNT(*) as total')->groupBy('level')->pluck('total', 'level'),
            'filters'      => ['q' => $q, 'level' => $level],
        ]);
    }

    public function show(SelfAssessment $assessment)
    {
        $assessment->load(['supplier', 'lahan']);

        return view('officer.self-assessments.show', [
            'assessment'        => $assessment,
            'answersByCategory' => $assessment->answersByCategory(),
            'categories'        => config('assessment.categories'),
            'options'           => config('assessment.options'),
        ]);
    }
}

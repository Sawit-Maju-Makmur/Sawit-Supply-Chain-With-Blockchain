<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Officer\StoreAssessmentVersionRequest;
use App\Models\AssessmentCriterion;
use App\Models\AssessmentVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssessmentCriteriaVersionController extends Controller
{
    public function index(Request $request): View
    {
        $versions = AssessmentVersion::with(['criteria', 'creator'])
            ->orderByDesc('version_number')
            ->get();
        $activeVersion = $versions
            ->firstWhere('is_active', true);
        $displayVersion = $request->integer('version')
            ? $versions->firstWhere('id', $request->integer('version'))
            : $activeVersion;
        $displayVersion ??= $activeVersion;
        $isReadOnly = (bool) $displayVersion && $displayVersion->id !== $activeVersion?->id;

        return view('assessment-criteria.index', [
            'activeVersion' => $activeVersion,
            'versions' => $versions,
            'displayVersion' => $displayVersion,
            'isReadOnly' => $isReadOnly,
            'categories' => AssessmentCriterion::CATEGORIES,
        ]);
    }

    public function store(StoreAssessmentVersionRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $latestNumber = AssessmentVersion::query()->lockForUpdate()->max('version_number') ?? 0;

            AssessmentVersion::query()->where('is_active', true)->update(['is_active' => false]);

            $version = AssessmentVersion::create([
                'version_number' => $latestNumber + 1,
                'is_active' => true,
                'notes' => $request->validated('notes'),
                'created_by' => $request->user()->id,
            ]);

            $version->criteria()->createMany($request->validated('criteria'));

            foreach (AssessmentCriterion::CATEGORIES as $category => $label) {
                AssessmentCriterion::query()
                    ->where('category', $category)
                    ->update(['is_active' => false]);

                foreach ($version->criteria()->where('category', $category)->get() as $criterion) {
                    AssessmentCriterion::create([
                        'category' => $category,
                        'name' => $criterion->name,
                        'description' => $criterion->question_text,
                        'weight' => $criterion->weight_percentage,
                        'is_active' => true,
                        'updated_by' => $request->user()->id,
                    ]);
                }
            }
        });

        return to_route('officer.criteria.versions.index')
            ->with('success', 'Kriteria berhasil disimpan sebagai versi berikutnya.');
    }
}

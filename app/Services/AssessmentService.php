<?php

namespace App\Services;

use App\Models\AssessmentCriterion;
use Illuminate\Database\Eloquent\Collection;

/**
 * Bridges the two assessment silos:
 *
 *   1. Config-based SelfAssessment (config/assessment.php) — static questions
 *   2. DB-based AssessmentCriterion — officer-managed weighted criteria
 *
 * Config categories: traceability, lingkungan, sosial
 * DB categories:     traceability, sustainability
 *
 * The service provides unified scoring so both systems can be used together
 * without contradicting each other.
 */
class AssessmentService
{
    public const SCORE_YA = 2;
    public const SCORE_SEBAGIAN = 1;
    public const SCORE_TIDAK = 0;

    /**
     * Legacy config-based calculation (unchanged behaviour).
     */
    public static function calculateFromConfig(array $answers): array
    {
        $options = config('assessment.options');
        $total = 0;
        $count = 0;

        foreach (config('assessment.categories') as $category) {
            foreach (array_keys($category['questions']) as $key) {
                $count++;
                $total += $options[$answers[$key] ?? 'tidak']['score'] ?? 0;
            }
        }

        $max = $count * max(array_column($options, 'score'));
        $percentage = $max > 0 ? round($total / $max * 100, 2) : 0;

        return [
            'total_score' => $total,
            'max_score' => $max,
            'percentage' => $percentage,
            'level' => \App\Models\SelfAssessment::levelFor($percentage)['label'],
        ];
    }

    /**
     * DB-criteria-based calculation for traceability.
     * Used by PengirimanTbs::traceabilityEvaluation() and can be reused
     * by SelfAssessment when officers have defined active criteria.
     *
     * @param  Collection<int, AssessmentCriterion>  $criteria
     * @param  float  $progress  0-100 shipment progress
     * @return array{score:float, max_score:float, percentage:float, criteria:array}
     */
    public static function calculateFromCriteria(Collection $criteria, float $progress): array
    {
        $activeCriteria = $criteria->filter(fn ($c) => $c->is_active);
        $totalWeight = (float) $activeCriteria->sum('weight');

        $weightedScores = $activeCriteria->map(function ($criterion) use ($progress): array {
            return [
                'id' => $criterion->id,
                'name' => $criterion->name,
                'weight' => (float) $criterion->weight,
                'score' => round((float) $criterion->weight * $progress / 100, 2),
            ];
        });

        $earned = $weightedScores->sum('score');

        return [
            'score' => $totalWeight > 0 ? round($earned / $totalWeight * 100, 2) : 0,
            'max_score' => $totalWeight,
            'percentage' => $totalWeight > 0 ? round($earned / $totalWeight * 100, 2) : 0,
            'criteria' => $weightedScores->values()->all(),
        ];
    }

    /**
     * Map config-based assessment categories to DB criterion categories where they overlap.
     */
    public static function mapConfigCategoryToDb(string $configCategory): ?string
    {
        return match ($configCategory) {
            'traceability' => AssessmentCriterion::CATEGORY_TRACEABILITY,
            'lingkungan', 'sosial' => AssessmentCriterion::CATEGORY_SUSTAINABILITY,
            default => null,
        };
    }

    /**
     * Get active traceability criteria from DB (used by traceability views).
     */
    public static function activeTraceabilityCriteria(): Collection
    {
        return AssessmentCriterion::query()
            ->where('category', AssessmentCriterion::CATEGORY_TRACEABILITY)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
    }
}

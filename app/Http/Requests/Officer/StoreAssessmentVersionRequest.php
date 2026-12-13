<?php

namespace App\Http\Requests\Officer;

use App\Models\AssessmentCriterion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAssessmentVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:255'],
            'criteria' => ['required', 'array', 'min:1'],
            'criteria.*.category' => ['required', Rule::in(array_keys(AssessmentCriterion::CATEGORIES))],
            'criteria.*.name' => ['required', 'string', 'max:160'],
            'criteria.*.question_text' => ['required', 'string', 'max:255'],
            'criteria.*.regulatory_reference' => ['nullable', 'string', 'max:255'],
            'criteria.*.weight_percentage' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $criteria = $this->input('criteria', []);
                if (! is_array($criteria)) {
                    return;
                }

                foreach (AssessmentCriterion::CATEGORIES as $category => $label) {
                    $totalInHundredths = collect($criteria)
                        ->filter(fn ($criterion): bool => is_array($criterion) && ($criterion['category'] ?? null) === $category)
                        ->sum(fn (array $criterion): int => is_numeric($criterion['weight_percentage'] ?? null)
                            ? (int) round((float) $criterion['weight_percentage'] * 100)
                            : 0);

                    if ($totalInHundredths !== 10000) {
                        $validator->errors()->add(
                            'criteria',
                            "Total bobot kategori {$label} harus tepat 100%."
                        );
                    }
                }
            },
        ];
    }
}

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
            'criteria.*.weight_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $criteria = collect($this->input('criteria', []))
                    ->filter(fn ($criterion): bool => is_array($criterion));

                foreach (AssessmentCriterion::CATEGORIES as $category => $label) {
                    $total = $criteria
                        ->where('category', $category)
                        ->sum(fn (array $criterion): float => (float) ($criterion['weight_percentage'] ?? 0));

                    if (abs($total - 100) > 0.001) {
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

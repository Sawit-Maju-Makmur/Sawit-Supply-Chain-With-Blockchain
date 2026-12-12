<?php

namespace App\Http\Requests;

use App\Models\AssessmentQuestion;
use App\Models\Lahan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSelfAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $supplier = $this->user()?->supplier()->first();
        if (
            ! $supplier
            || ! $supplier->isProfileComplete()
            || ! Lahan::query()->where('supplier_id', $supplier->id)->exists()
        ) {
            return [];
        }

        $rules = [
            'lahan_id'    => ['required', 'integer'],
            'tahun_tanam' => ['nullable', 'integer', 'between:1980,' . date('Y')],
            'catatan'     => ['nullable', 'string', 'max:1000'],
        ];

        $allowed = array_keys(config('assessment.options'));

        // Setiap pertanyaan aktif di tabel assessment_questions wajib dijawab.
        foreach (AssessmentQuestion::active()->pluck('question_key') as $key) {
            $rules["answers.$key"] = ['required', Rule::in($allowed)];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attributes = [
            'lahan_id'    => 'kebun',
            'tahun_tanam' => 'tahun tanam',
        ];

        foreach (AssessmentQuestion::active()->pluck('question', 'question_key') as $key => $text) {
            $attributes["answers.$key"] = 'jawaban "' . mb_strimwidth($text, 0, 40, '…') . '"';
        }

        return $attributes;
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'numeric'  => ':attribute harus berupa angka.',
            'integer'  => ':attribute harus berupa angka bulat.',
            'in'       => ':attribute tidak valid.',
            'exists'   => ':attribute tidak valid atau bukan milik Anda.',
            'max'      => ':attribute terlalu panjang/besar.',
        ];
    }
}

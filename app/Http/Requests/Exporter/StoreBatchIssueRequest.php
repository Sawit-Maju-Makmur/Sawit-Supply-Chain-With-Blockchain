<?php

namespace App\Http\Requests\Exporter;

use App\Models\BatchIssue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBatchIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(array_keys(BatchIssue::CATEGORIES))],
            'severity' => ['required', Rule::in(array_keys(BatchIssue::SEVERITIES))],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Kategori masalah wajib dipilih.',
            'category.in' => 'Kategori masalah tidak valid.',
            'severity.required' => 'Tingkat keparahan wajib dipilih.',
            'severity.in' => 'Tingkat keparahan tidak valid.',
            'title.required' => 'Judul laporan wajib diisi.',
            'title.max' => 'Judul laporan maksimal 150 karakter.',
            'description.required' => 'Deskripsi masalah wajib diisi.',
            'description.min' => 'Deskripsi masalah minimal 10 karakter.',
            'description.max' => 'Deskripsi masalah maksimal 2.000 karakter.',
        ];
    }
}

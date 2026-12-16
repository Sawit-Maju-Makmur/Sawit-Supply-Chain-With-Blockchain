<?php

namespace App\Http\Requests\Supplier;

use App\Models\BatchIssue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RespondBatchIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'supplier_response' => ['required', 'string', 'min:10', 'max:2000'],
            'status' => ['required', Rule::in(['diakui', 'ditindaklanjuti'])],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_response.required' => 'Tanggapan wajib diisi.',
            'supplier_response.min' => 'Tanggapan minimal 10 karakter.',
            'supplier_response.max' => 'Tanggapan maksimal 2.000 karakter.',
            'status.required' => 'Status tindak lanjut wajib dipilih.',
            'status.in' => 'Status tindak lanjut tidak valid.',
        ];
    }
}

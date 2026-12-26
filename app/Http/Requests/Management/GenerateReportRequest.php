<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;

class GenerateReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'report_type' => ['required', 'string', 'in:supplier_report,sustainability_report,compliance_report'],
            'format'      => ['required', 'string', 'in:pdf,xlsx'],
            'type'        => ['nullable', 'string', 'in:all,mandiri,plasma,perusahaan'],
            'status'      => ['nullable', 'string', 'in:all,draft,active,inactive'],
            'start_date'  => ['nullable', 'date', 'before_or_equal:today'],
            'end_date'    => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'report_type.required'     => 'Jenis laporan wajib dipilih.',
            'format.required'          => 'Format ekspor (PDF atau Excel) wajib dipilih.',
            'start_date.before_or_equal' => 'Tanggal awal tidak boleh berada di masa depan.',
            'end_date.before_or_equal'   => 'Tanggal akhir tidak boleh berada di masa depan.',
            'end_date.after_or_equal'    => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }
}

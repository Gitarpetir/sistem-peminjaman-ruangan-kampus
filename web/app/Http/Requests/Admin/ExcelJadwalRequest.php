<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ExcelJadwalRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->routeIs('admin.jadwal.template')) {
            return ['semester_id' => ['nullable', 'integer', 'exists:semester,id']];
        }

        return [
            'semester_id' => ['required', 'integer', 'exists:semester,id'],
            'file' => ['bail', 'required', 'file', 'max:2048', 'extensions:xlsx'],
        ];
    }

    public function messages(): array
    {
        return [
            'semester_id.required' => 'Pilih semester tujuan impor.',
            'semester_id.*' => 'Semester yang dipilih tidak ditemukan.',
            'file.*' => 'Pilih file .xlsx berukuran maksimal 2 MiB.',
        ];
    }
}

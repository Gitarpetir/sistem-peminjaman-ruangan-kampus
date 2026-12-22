<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ExcelMahasiswaRequest extends FormRequest
{
    public function rules(): array
    {
        return $this->routeIs('admin.mahasiswa.impor')
            ? ['file' => ['bail', 'required', 'file', 'max:2048', 'extensions:xlsx']]
            : ['angkatan' => ['required', 'integer', 'between:0,65535']];
    }

    public function messages(): array
    {
        return ['file.*' => 'Pilih file .xlsx berukuran maksimal 2 MiB.'];
    }
}

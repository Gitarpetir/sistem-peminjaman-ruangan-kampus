<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KelasRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->routeIs('admin.kelas.index')) {
            return [
                'q' => ['nullable', 'string', 'max:150'],
                'semester_id' => ['nullable', 'integer', 'exists:semester,id'],
                'mata_kuliah_id' => ['nullable', 'integer', 'exists:mata_kuliah,id'],
                'tanpa_pj' => ['nullable', 'boolean'],
                'page' => ['integer', 'min:1'],
            ];
        }

        $kelasId = $this->route('kelas');

        return [
            'semester_id' => ['required', 'integer', 'exists:semester,id'],
            'mata_kuliah_id' => ['required', 'integer', 'exists:mata_kuliah,id'],
            'nama' => [
                'required',
                'string',
                'max:30',
                Rule::unique('kelas', 'nama')
                    ->where('semester_id', $this->input('semester_id'))
                    ->where('mata_kuliah_id', $this->input('mata_kuliah_id'))
                    ->ignore($kelasId),
            ],
        ];
    }

    public function messages(): array
    {
        if ($this->expectsJson()) {
            return [];
        }

        return [
            'required' => 'Kolom ini wajib diisi.',
            'semester_id.exists' => 'Semester yang dipilih tidak ditemukan.',
            'mata_kuliah_id.exists' => 'Mata kuliah yang dipilih tidak ditemukan.',
            'nama.max' => 'Nama kelas atau paralel maksimal 30 karakter.',
            'nama.unique' => 'Nama kelas atau paralel sudah digunakan pada mata kuliah dan semester yang sama.',
            'q.max' => 'Pencarian maksimal 150 karakter.',
        ];
    }
}

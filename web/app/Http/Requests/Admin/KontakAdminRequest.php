<?php

namespace App\Http\Requests\Admin;

use App\Models\KontakAdmin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KontakAdminRequest extends FormRequest
{
    public function rules(): array
    {
        return $this->isMethod('PATCH')
            ? ['balasan' => ['required', 'string', 'max:2000']]
            : [
                'q' => ['nullable', 'string', 'max:100'],
                'status' => ['nullable', Rule::in(array_keys(KontakAdmin::STATUS))],
                'topik' => ['nullable', Rule::in(array_keys(KontakAdmin::TOPIK))],
                'page' => ['integer', 'min:1'],
            ];
    }

    public function messages(): array
    {
        return [
            'balasan.required' => 'Tulis balasannya dulu.',
            'balasan.*' => 'Balasan paling panjang 2.000 karakter.',
            'q.max' => 'Pencarian paling panjang 100 karakter.',
            'in' => 'Pilihan tidak ditemukan.',
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use App\Models\PengajuanJadwalPermanen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerubahanPermanenRequest extends FormRequest
{
    public function rules(): array
    {
        return $this->isMethod('PATCH')
            ? ['alasan' => ['required', 'string', 'max:1000']]
            : [
                'q' => ['nullable', 'string', 'max:100'],
                'status' => ['nullable', Rule::in(PengajuanJadwalPermanen::STATUS)],
                'page' => ['integer', 'min:1'],
            ];
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Tulis alasannya supaya PJ tahu.',
            'alasan.*' => 'Alasan paling panjang 1.000 karakter.',
            'q.max' => 'Pencarian paling panjang 100 karakter.',
            'in' => 'Pilihan tidak ditemukan.',
        ];
    }
}

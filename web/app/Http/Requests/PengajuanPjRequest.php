<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PengajuanPjRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', 'in:saya'],
            'page' => ['integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.*' => 'Pencarian paling panjang 100 karakter.',
            'tab.*' => 'Pilihan tidak ditemukan.',
        ];
    }
}

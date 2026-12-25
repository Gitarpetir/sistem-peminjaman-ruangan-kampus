<?php

namespace App\Http\Requests\Admin;

use App\Models\Peminjaman;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeminjamanRequest extends FormRequest
{
    public function rules(): array
    {
        return match ($this->route()->getName()) {
            'admin.peminjaman.setujui' => ['bersurat' => ['nullable', 'boolean']],
            'admin.peminjaman.surat' => ['bersurat' => ['required', 'boolean']],
            'admin.peminjaman.tolak', 'admin.peminjaman.batalkan' => ['alasan' => ['required', 'string', 'max:1000']],
            default => [
                'q' => ['nullable', 'string', 'max:100'],
                'status' => ['nullable', Rule::in(Peminjaman::STATUS)],
                'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
                'buka' => ['nullable', 'integer'],
                'page' => ['integer', 'min:1'],
            ],
        };
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Tulis alasannya supaya pemohon tahu.',
            'alasan.*' => 'Alasan paling panjang 1.000 karakter.',
            'bersurat.*' => 'Status surat tidak valid.',
            'q.max' => 'Pencarian paling panjang 100 karakter.',
            'exists' => 'Pilihan tidak ditemukan.',
            'in' => 'Pilihan tidak ditemukan.',
        ];
    }
}

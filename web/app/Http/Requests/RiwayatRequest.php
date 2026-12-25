<?php

namespace App\Http\Requests;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RiwayatRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => $this->user()->role === User::ROLE_ADMIN ? ['nullable', 'string', 'max:100'] : ['exclude'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'jenis' => ['nullable', Rule::in(array_keys(LogAktivitas::JENIS))],
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semester,id'],
            'page' => ['integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.max' => 'Pencarian paling panjang 100 karakter.',
            'tanggal.date_format' => 'Tanggalnya tidak dikenali.',
            'in' => 'Pilihan tidak ditemukan.',
            'exists' => 'Pilihan tidak ditemukan.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->url();
    }
}

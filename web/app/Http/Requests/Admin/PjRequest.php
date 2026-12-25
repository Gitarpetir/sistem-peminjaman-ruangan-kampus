<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PjRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->isMethod('patch')) {
            return [
                'alasan' => match ($this->route()->getName()) {
                    'admin.pj.tolak' => ['required', 'string', 'max:1000'],
                    'admin.pj.cabut' => [$this->expectsJson() ? 'nullable' : 'required', 'string', 'max:1000'],
                    default => 'missing',
                },
                'mahasiswa_id' => 'missing',
                'kelas_id' => 'missing',
                'status' => 'missing',
            ];
        }

        $rules = [
            'page' => ['integer', 'min:1'],
            'semester_id' => ['nullable', 'integer', 'exists:semester,id'],
            'q' => ['nullable', 'string', 'max:150'],
        ];
        if ($this->routeIs('admin.pj.riwayat')) {
            return $rules + [
                'mahasiswa_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'mahasiswa')],
            ];
        }

        return $rules + [
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'status' => $this->routeIs('admin.pj.pengajuan')
                ? ['nullable', Rule::in(['menunggu', 'disetujui', 'ditolak', 'dibatalkan'])]
                : 'missing',
        ];
    }

    public function messages(): array
    {
        return $this->expectsJson() ? [] : [
            'alasan.required' => 'Masukkan alasan keputusan.',
            'alasan.max' => 'Alasan maksimal 1.000 karakter.',
            'q.max' => 'Pencarian maksimal 150 karakter.',
            'exists' => 'Pilihan tidak ditemukan.',
        ];
    }
}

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
                    'admin.pj.cabut' => ['nullable', 'string', 'max:1000'],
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
        ];
        if ($this->routeIs('admin.pj.riwayat')) {
            return $rules + [
                'mahasiswa_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'mahasiswa')],
            ];
        }

        return $rules + [
            'q' => ['nullable', 'string', 'max:150'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'status' => $this->routeIs('admin.pj.pengajuan')
                ? ['nullable', Rule::in(['menunggu', 'disetujui', 'ditolak', 'dibatalkan'])]
                : 'missing',
        ];
    }
}

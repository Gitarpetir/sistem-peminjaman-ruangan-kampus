<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MahasiswaRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->routeIs('admin.mahasiswa.index')) {
            return [
                'q' => ['nullable', 'string'],
                'angkatan' => ['nullable', 'integer', 'between:0,65535'],
                'status' => ['nullable', Rule::in(['aktif', 'nonaktif', 'belum_aktivasi'])],
                'page' => ['integer', 'min:1'],
            ];
        }

        $protected = ['role' => 'missing', 'password' => 'missing', 'username' => 'missing'];
        if ($this->routeIs('admin.mahasiswa.status')) {
            return [...$protected, 'is_active' => ['required', 'boolean']];
        }

        return [
            ...$protected,
            'is_active' => 'missing',
            ...self::aturanIdentitas($this->route('mahasiswa')),
            'profil' => ['nullable', 'string', 'max:65535'],
        ];
    }

    public static function aturanIdentitas(?int $id = null): array
    {
        return [
            'nim' => ['required', 'string', 'max:30', Rule::unique('users', 'username')->ignore($id)],
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'angkatan' => ['required', 'integer', 'between:0,65535'],
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DosenRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->routeIs('admin.dosen.index')) {
            return [
                'q' => ['nullable', 'string'],
                'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
                'page' => ['integer', 'min:1'],
            ];
        }

        $rules = ['role' => 'missing', 'username' => 'missing'];
        if ($this->routeIs('admin.dosen.store', 'admin.dosen.update')) {
            $id = $this->route('dosen');
            $rules['nip'] = ['required', 'string', 'max:30', Rule::unique('users', 'username')->ignore($id)];
            $rules['nama'] = ['required', 'string', 'max:150'];
            $rules['email'] = ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)];
        } else {
            $rules += ['nip' => 'missing', 'nama' => 'missing', 'email' => 'missing'];
        }

        $rules['is_active'] = $this->routeIs('admin.dosen.status') ? ['required', 'boolean'] : 'missing';
        if ($this->routeIs('admin.dosen.store', 'admin.dosen.password')) {
            $rules['password'] = ['bail', 'required', 'string', 'min:15', 'confirmed'];
        } else {
            $rules += ['password' => 'missing', 'password_confirmation' => 'missing'];
        }

        return $rules;
    }
}

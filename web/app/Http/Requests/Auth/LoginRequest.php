<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Masukkan username, NIM, atau NIP.',
            'username.string' => 'Identitas login harus berupa teks.',
            'username.max' => 'Identitas login maksimal 30 karakter.',
            'password.required' => 'Masukkan kata sandi.',
            'password.string' => 'Kata sandi harus berupa teks.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KataSandiRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['bail', 'required', 'string'],
            'password' => ['bail', 'required', 'string', 'min:8', 'different:current_password', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.*' => 'Isi kata sandi sekarang dulu.',
            'password.required' => 'Isi kata sandi baru dulu.',
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang sekarang.',
            'password.confirmed' => 'Ulangan kata sandinya belum sama.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('profil.index');
    }
}

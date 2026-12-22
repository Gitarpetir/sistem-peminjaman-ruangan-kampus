<?php

namespace App\Http\Requests\Auth;

use App\Services\TautanKataSandiService;
use Illuminate\Foundation\Http\FormRequest;

class SetupPasswordRequest extends FormRequest
{
    private const TOKEN_PATTERN = '/\A[a-f0-9]{64}\z/';

    public function rules(): array
    {
        return [
            'token' => ['bail', 'required', 'string', 'regex:'.self::TOKEN_PATTERN],
            'password' => ['bail', 'required', 'string', 'min:15', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.*' => 'Tautan aktivasi tidak berlaku.',
            'password.required' => 'Masukkan kata sandi.',
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.min' => 'Kata sandi minimal 15 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi harus sama.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        $token = $this->input('token');

        return is_string($token) && preg_match(self::TOKEN_PATTERN, $token)
            ? TautanKataSandiService::urlAktivasi($token)
            : route('login');
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterRuanganRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in(['kelas', 'laboratorium'])],
            'kapasitas_min' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*' => ['bail', 'integer', 'distinct', 'exists:fasilitas,id'],
            'komputer' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->url();
    }
}

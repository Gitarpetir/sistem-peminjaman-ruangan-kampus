<?php

namespace App\Http\Requests;

use App\Models\KontakAdmin;
use App\Services\KontakAdminService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KontakAdminRequest extends FormRequest
{
    public function rules(KontakAdminService $kontak): array
    {
        return [
            'topik' => ['required', Rule::in(array_keys(KontakAdmin::TOPIK))],
            'penugasan_id' => [
                'exclude_unless:topik,pj',
                Rule::requiredIf(fn () => $kontak->penugasanAktif()->exists()),
                'nullable',
                'integer',
                fn (string $kolom, mixed $nilai, callable $gagal) => $kontak->penugasanAktif()->whereKey($nilai)->exists() || $gagal('PJ kelas itu sudah berganti. Pilih lagi kelasnya.'),
            ],
            'pesan' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'topik.*' => 'Pilih topiknya dulu.',
            'penugasan_id.required' => 'Pilih kelasnya dulu.',
            'penugasan_id.integer' => 'Pilih kelasnya dulu.',
            'pesan.required' => 'Tulis pesanmu dulu.',
            'pesan.*' => 'Pesan paling panjang 2.000 karakter.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('mahasiswa.kontak-admin.index');
    }
}

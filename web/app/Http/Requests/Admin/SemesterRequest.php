<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SemesterRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->routeIs('admin.semester.index')) {
            return [
                'page' => ['integer', 'min:1'],
            ];
        }

        if ($this->routeIs('admin.semester.aktifkan')) {
            return [
                'semester_aktif_id' => ['nullable', 'integer', 'exists:semester,id'],
                'aktif' => 'missing',
                'tahun_akademik' => 'missing',
                'jenis' => 'missing',
            ];
        }

        $semesterId = $this->route('semester');

        return [
            'aktif' => 'missing',
            'tahun_akademik' => [
                'required',
                'string',
                'max:9',
                'regex:/^\d{4}\/\d{4}$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || ! preg_match('/^(\d{4})\/(\d{4})$/', $value, $matches)) {
                        return;
                    }
                    if ((int) $matches[2] !== ((int) $matches[1] + 1)) {
                        $fail('Tahun akademik harus berurutan satu tahun, misalnya 2026/2027.');
                    }
                },
                Rule::unique('semester', 'tahun_akademik')
                    ->where('jenis', $this->input('jenis'))
                    ->ignore($semesterId),
            ],
            'jenis' => ['required', Rule::in(['ganjil', 'genap'])],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'aktifkan' => $this->routeIs('admin.semester.store') ? ['nullable', 'boolean'] : 'missing',
        ];
    }

    public function messages(): array
    {
        if ($this->expectsJson()) {
            return [];
        }

        return [
            'required' => 'Kolom ini wajib diisi.',
            'tahun_akademik.regex' => 'Gunakan format tahun akademik YYYY/YYYY, misalnya 2026/2027.',
            'tahun_akademik.max' => 'Tahun akademik maksimal 9 karakter.',
            'tahun_akademik.unique' => 'Kombinasi tahun akademik dan jenis semester sudah terdaftar.',
            'tahun_akademik.required' => 'Pilih tahun akademik.',
            'tanggal_mulai.required' => 'Pilih tanggal mulai.',
            'tanggal_selesai.required' => 'Pilih tanggal selesai.',
            'jenis.in' => 'Pilih jenis semester Ganjil atau Genap.',
            'date' => 'Masukkan tanggal yang valid.',
            'tanggal_selesai.after' => 'Tanggal selesai harus lebih akhir dari tanggal mulai.',
            'semester_aktif_id.exists' => 'Semester aktif sebelumnya tidak ditemukan.',
        ];
    }
}

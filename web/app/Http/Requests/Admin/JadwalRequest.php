<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JadwalRequest extends FormRequest
{
    private const JENIS_KEGIATAN = ['kuliah', 'praktikum'];

    public function rules(): array
    {
        return $this->routeIs('admin.jadwal.index') ? $this->aturanFilter() : $this->aturanFormulir();
    }

    public function messages(): array
    {
        if ($this->expectsJson()) {
            return [];
        }

        return [
            'required' => 'Kolom ini wajib diisi.',
            'jam_selesai.required_if' => 'Jam selesai praktikum wajib diisi.',
            'date_format' => 'Gunakan format jam 24 jam, misalnya 08:00.',
            'hari.between' => 'Pilih hari Senin sampai Sabtu.',
            'jenis_kegiatan.in' => 'Pilih kuliah atau praktikum.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'mata_kuliah_id.exists' => 'Praktikum yang dipilih tidak ditemukan.',
            'ruangan_id.exists' => 'Ruangan yang dipilih tidak ditemukan.',
            'semester_id.exists' => 'Semester yang dipilih tidak ditemukan.',
            'q.max' => 'Pencarian maksimal 150 karakter.',
        ];
    }

    private function aturanFilter(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:150'],
            'semester_id' => ['nullable', 'integer', 'exists:semester,id'],
            'hari' => ['nullable', 'integer', 'between:1,6'],
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'jenis_kegiatan' => ['nullable', Rule::in(self::JENIS_KEGIATAN)],
            'page' => ['integer', 'min:1'],
        ];
    }

    private function aturanFormulir(): array
    {
        return [
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'jenis_kegiatan' => ['required', Rule::in(self::JENIS_KEGIATAN)],
            'mata_kuliah_id' => ['nullable', 'integer', 'exists:mata_kuliah,id'],
            'ruangan_id' => ['required', 'integer', 'exists:ruangan,id'],
            'hari' => ['required', 'integer', 'between:1,6'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['exclude_if:jenis_kegiatan,kuliah', 'required_if:jenis_kegiatan,praktikum', 'date_format:H:i'],
        ];
    }
}

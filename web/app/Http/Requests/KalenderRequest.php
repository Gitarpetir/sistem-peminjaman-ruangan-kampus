<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class KalenderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'view' => ['nullable', Rule::in(['harian', 'mingguan', 'bulanan'])],
            'tanggal' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'ruangan_id' => ['bail', 'nullable', 'integer', 'exists:ruangan,id'],
            'mata_kuliah_id' => ['bail', 'nullable', 'integer', 'exists:mata_kuliah,id'],
            'jenis' => ['nullable', Rule::in(['kuliah', 'praktikum', 'perubahan_sementara', 'peminjaman'])],
            'mata_kuliah_saya' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'view.*' => 'Pilih tampilan harian, mingguan, atau bulanan.',
            'tanggal.*' => 'Pilih tanggal yang valid.',
            'ruangan_id.*' => 'Ruangan yang dipilih tidak ditemukan.',
            'mata_kuliah_id.*' => 'Mata kuliah yang dipilih tidak ditemukan.',
            'jenis.*' => 'Jenis kegiatan yang dipilih tidak tersedia.',
            'mata_kuliah_saya.*' => 'Filter Mata Kuliah Saya tidak valid.',
        ];
    }

    public function tampilan(): string
    {
        return $this->validated('view') ?? 'harian';
    }

    public function tanggal(): Carbon
    {
        return Carbon::parse($this->validated('tanggal') ?? 'today', 'Asia/Makassar');
    }

    protected function getRedirectUrl(): string
    {
        return $this->url();
    }
}

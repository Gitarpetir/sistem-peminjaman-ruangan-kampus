<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\MemeriksaWaktu;
use Illuminate\Foundation\Http\FormRequest;

class PeminjamanRequest extends FormRequest
{
    use MemeriksaWaktu;

    public function rules(): array
    {
        $menyimpan = $this->isMethod('POST');

        return [
            'ruangan_id' => ['bail', $menyimpan ? 'required' : 'nullable', 'integer', 'exists:ruangan,id'],
            'tanggal' => ['bail', 'required', ...$this->aturanTanggal()],
            'jam_mulai' => ['bail', 'required', ...$this->aturanJamMulai()],
            'jam_selesai' => ['bail', 'required', ...$this->aturanJamSelesai()],
            ...($menyimpan ? ['keperluan' => ['bail', 'required', 'string', 'max:1000']] : []),
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->pesanWaktu(),
            'ruangan_id.required' => 'Pilih ruangan yang ingin dipinjam.',
            'ruangan_id.*' => 'Ruangan yang dipilih tidak ditemukan.',
            'keperluan.required' => 'Tulis keperluan peminjaman.',
            'keperluan.*' => 'Keperluan paling panjang 1.000 karakter.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('mahasiswa.peminjaman.create');
    }
}

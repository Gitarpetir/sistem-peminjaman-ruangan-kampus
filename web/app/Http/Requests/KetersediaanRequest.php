<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\MemeriksaWaktu;
use App\Services\KetersediaanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class KetersediaanRequest extends FormRequest
{
    use MemeriksaWaktu;

    public function rules(): array
    {
        return [
            'tanggal' => ['bail', 'nullable', 'required_with:jam_mulai', ...$this->aturanTanggal()],
            'jam_mulai' => ['bail', 'nullable', 'required_with:jam_selesai', ...$this->aturanJamMulai()],
            'jam_selesai' => ['bail', 'nullable', 'required_with:jam_mulai', ...$this->aturanJamSelesai()],
            'jenis' => ['nullable', Rule::in(['kelas', 'laboratorium'])],
            'kapasitas_min' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*' => ['bail', 'integer', 'distinct', 'exists:fasilitas,id'],
            'komputer' => ['nullable', 'boolean'],
            'ruangan_id' => ['bail', 'nullable', 'integer', 'exists:ruangan,id'],
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->pesanWaktu(),
            'jenis.*' => 'Jenis ruangan yang dipilih tidak tersedia.',
            'kapasitas_min.*' => 'Isi kapasitas minimal dengan angka yang valid.',
            'fasilitas.*' => 'Pilihan fasilitas tidak valid.',
            'fasilitas.*.*' => 'Fasilitas yang dipilih tidak ditemukan.',
            'komputer.*' => 'Filter komputer tidak valid.',
            'ruangan_id.*' => 'Ruangan yang dipilih tidak ditemukan.',
        ];
    }

    public function waktu(): array
    {
        $ketersediaan = app(KetersediaanService::class);
        $tanggal = $this->validated('tanggal')
            ? Carbon::parse($this->validated('tanggal'), 'Asia/Makassar')
            : $ketersediaan->tanggalAwal();

        return $this->validated('jam_mulai')
            ? [$tanggal, $this->validated('jam_mulai'), $this->validated('jam_selesai')]
            : [$tanggal, ...$ketersediaan->jamAwal($tanggal)];
    }

    protected function getRedirectUrl(): string
    {
        return $this->url();
    }
}

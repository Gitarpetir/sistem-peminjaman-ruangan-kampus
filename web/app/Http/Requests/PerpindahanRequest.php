<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\MemeriksaWaktu;
use App\Models\Pertemuan;
use App\Services\AksesPjService;
use Illuminate\Foundation\Http\FormRequest;

class PerpindahanRequest extends FormRequest
{
    use MemeriksaWaktu;

    private Pertemuan $pertemuan;

    public function authorize(AksesPjService $aksesPj): bool
    {
        $this->pertemuan = Pertemuan::query()->with('jadwal')->findOrFail($this->route('pertemuan'));

        return $aksesPj->bolehKelolaJadwal($this->pertemuan->jadwal_id);
    }

    public function rules(): array
    {
        $menyimpan = $this->isMethod('PATCH');

        return [
            'ruangan_id' => ['bail', $menyimpan ? 'required' : 'nullable', 'integer', 'exists:ruangan,id'],
            'tanggal' => ['bail', 'required', ...$this->aturanTanggal()],
            'jam_mulai' => ['bail', 'required', ...$this->aturanJamMulai()],
            'jam_selesai' => $this->pertemuan->jadwal->jenis_kegiatan === 'kuliah'
                ? ['exclude']
                : ['bail', 'required', ...$this->aturanJamSelesai()],
            ...($menyimpan ? [
                'alasan' => ['bail', 'required', 'string', 'max:1000'],
                'dialihkan' => ['nullable', 'string', 'regex:/^\d+(,\d+)*$/'],
            ] : []),
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->pesanWaktu(),
            'ruangan_id.required' => 'Pilih ruangan tujuannya.',
            'ruangan_id.*' => 'Ruangan yang dipilih tidak ditemukan.',
            'alasan.required' => 'Tulis alasan perpindahannya.',
            'alasan.*' => 'Alasan paling panjang 1.000 karakter.',
            'dialihkan.*' => 'Konfirmasinya tidak valid. Coba lagi.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('mahasiswa.pj.pertemuan.pindah', $this->route('pertemuan'));
    }
}

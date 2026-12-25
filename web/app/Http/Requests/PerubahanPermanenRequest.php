<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\MemeriksaWaktu;
use App\Models\Pertemuan;
use App\Services\AksesPjService;
use Illuminate\Foundation\Http\FormRequest;

class PerubahanPermanenRequest extends FormRequest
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
        $menyimpan = $this->isMethod('POST');

        return [
            'ruangan_id' => ['bail', $menyimpan ? 'required' : 'nullable', 'integer', 'exists:ruangan,id'],
            'hari' => ['bail', 'required', 'integer', 'between:1,6'],
            'tanggal_efektif' => ['bail', 'required', ...$this->aturanTanggal()],
            'jam_mulai' => ['bail', 'required', ...$this->aturanJamMulai()],
            'jam_selesai' => $this->pertemuan->jadwal->jenis_kegiatan === 'kuliah'
                ? ['exclude']
                : ['bail', 'required', ...$this->aturanJamSelesai()],
            ...($menyimpan ? ['alasan' => ['bail', 'required', 'string', 'max:1000']] : []),
        ];
    }

    public function after(): array
    {
        return [];
    }

    public function messages(): array
    {
        return [
            ...$this->pesanWaktu(),
            'tanggal_efektif.after_or_equal' => 'Pilih tanggal mulai hari ini atau setelahnya.',
            'tanggal_efektif.*' => 'Pilih tanggal mulai yang valid.',
            'hari.*' => 'Pilih hari Senin sampai Sabtu.',
            'ruangan_id.required' => 'Pilih ruangan barunya.',
            'ruangan_id.*' => 'Ruangan yang dipilih tidak ditemukan.',
            'alasan.required' => 'Tulis alasan perubahannya.',
            'alasan.*' => 'Alasan paling panjang 1.000 karakter.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('mahasiswa.pj.pertemuan.permanen', $this->route('pertemuan'));
    }
}

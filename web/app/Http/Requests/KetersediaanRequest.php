<?php

namespace App\Http\Requests;

use App\Services\KetersediaanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KetersediaanRequest extends FormRequest
{
    private const JAM_AWAL = ['08:00', '10:00'];

    public function rules(): array
    {
        return [
            'tanggal' => ['bail', 'nullable', 'required_with:jam_mulai', 'date_format:Y-m-d', 'after_or_equal:today', 'before:2100-01-01'],
            'jam_mulai' => ['bail', 'nullable', 'required_with:jam_selesai', 'date_format:H:i', 'after_or_equal:06:00', 'before:18:00'],
            'jam_selesai' => ['bail', 'nullable', 'required_with:jam_mulai', 'date_format:H:i', 'after:jam_mulai', 'before_or_equal:18:00'],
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
            'tanggal.after_or_equal' => 'Pilih tanggal hari ini atau setelahnya.',
            'tanggal.*' => 'Pilih tanggal yang valid.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'jam_mulai.*' => 'Pilih jam mulai antara 06.00 dan 18.00 WITA.',
            'jam_selesai.*' => 'Pilih jam selesai paling lambat 18.00 WITA.',
            'jenis.*' => 'Jenis ruangan yang dipilih tidak tersedia.',
            'kapasitas_min.*' => 'Isi kapasitas minimal dengan angka yang valid.',
            'fasilitas.*' => 'Pilihan fasilitas tidak valid.',
            'fasilitas.*.*' => 'Fasilitas yang dipilih tidak ditemukan.',
            'komputer.*' => 'Filter komputer tidak valid.',
            'ruangan_id.*' => 'Ruangan yang dipilih tidak ditemukan.',
        ];
    }

    public function after(KetersediaanService $ketersediaan): array
    {
        return [function (Validator $validator) use ($ketersediaan) {
            if ($validator->errors()->isEmpty() && $this->filled('jam_mulai')
                && $ketersediaan->sudahLewat(Carbon::parse($this->input('tanggal'), 'Asia/Makassar'), $this->input('jam_mulai'))) {
                $validator->errors()->add('jam_mulai', 'Jam mulai sudah lewat. Pilih jam berikutnya.');
            }
        }];
    }

    public function waktu(): array
    {
        $sekarang = now('Asia/Makassar');
        $tanggal = $this->validated('tanggal')
            ? Carbon::parse($this->validated('tanggal'), 'Asia/Makassar')
            : $this->tanggalAwal($sekarang);

        if ($this->validated('jam_mulai')) {
            return [$tanggal, $this->validated('jam_mulai'), $this->validated('jam_selesai')];
        }

        $jamBerikutnya = $sekarang->copy()->subMinute()->startOfHour()->addHour()->hour;

        return $tanggal->isToday() && $jamBerikutnya > 8
            ? [$tanggal, sprintf('%02d:00', min($jamBerikutnya, 17)), sprintf('%02d:00', min($jamBerikutnya + 2, 18))]
            : [$tanggal, ...self::JAM_AWAL];
    }

    protected function getRedirectUrl(): string
    {
        return $this->url();
    }

    private function tanggalAwal(Carbon $sekarang): Carbon
    {
        $tanggal = $sekarang->copy()->startOfDay();
        if ($sekarang->format('H:i') > '17:00') {
            $tanggal->addDay();
        }

        return $tanggal->isSunday() ? $tanggal->addDay() : $tanggal;
    }
}

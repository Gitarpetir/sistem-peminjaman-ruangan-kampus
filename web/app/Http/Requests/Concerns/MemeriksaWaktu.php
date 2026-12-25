<?php

namespace App\Http\Requests\Concerns;

use App\Services\KetersediaanService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

trait MemeriksaWaktu
{
    use MerapikanJam;

    public function after(KetersediaanService $ketersediaan): array
    {
        return [function (Validator $validator) use ($ketersediaan) {
            if ($validator->errors()->isEmpty() && $this->filled('jam_mulai')
                && $ketersediaan->sudahLewat(Carbon::parse($this->input('tanggal'), 'Asia/Makassar'), $this->input('jam_mulai'))) {
                $validator->errors()->add('jam_mulai', KetersediaanService::JAM_LEWAT);
            }
        }];
    }

    protected function aturanTanggal(): array
    {
        return ['date_format:Y-m-d', 'after_or_equal:today', 'before:2100-01-01'];
    }

    protected function aturanJamMulai(): array
    {
        return ['date_format:H:i', 'after_or_equal:06:00', 'before:18:00'];
    }

    protected function aturanJamSelesai(): array
    {
        return ['date_format:H:i', 'after:jam_mulai', 'before_or_equal:18:00'];
    }

    protected function pesanWaktu(): array
    {
        return [
            'tanggal.after_or_equal' => 'Pilih tanggal hari ini atau setelahnya.',
            'tanggal.*' => 'Pilih tanggal yang valid.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'jam_mulai.*' => 'Pilih jam mulai antara 06.00 dan 18.00 WITA.',
            'jam_selesai.*' => 'Pilih jam selesai paling lambat 18.00 WITA.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->rapikanJam(['jam_mulai', 'jam_selesai']);
    }
}

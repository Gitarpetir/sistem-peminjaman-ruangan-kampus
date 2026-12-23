<?php

namespace App\Services;

use App\Models\Ruangan;
use Carbon\CarbonInterface;

class AturanOperasionalService
{
    public const JAM_BUKA = '06:00:00';

    public const JAM_TUTUP = '18:00:00';

    public const MENIT_PER_SKS = 50;

    public function pelanggaran(Ruangan $ruangan, int $hari, string $jamMulai, string $jamSelesai): array
    {
        return array_filter([
            'ruangan_id' => $ruangan->is_aktif ? null : 'Ruangan sedang nonaktif.',
            'hari' => $this->pelanggaranHari($ruangan, $hari),
            'jam_mulai' => $this->pelanggaranJam($jamMulai, $jamSelesai),
        ]);
    }

    public function jamSelesaiKuliah(string $jamMulai, int $sks): string
    {
        [$jam, $menit] = array_map('intval', explode(':', $jamMulai));
        $totalMenit = $jam * 60 + $menit + $sks * self::MENIT_PER_SKS;

        return sprintf('%02d:%02d:00', intdiv($totalMenit, 60), $totalMenit % 60);
    }

    private function pelanggaranHari(Ruangan $ruangan, int $hari): ?string
    {
        return match (true) {
            $hari === CarbonInterface::SUNDAY || $hari === 7 => 'Ruangan tutup pada hari Minggu.',
            $hari === CarbonInterface::SATURDAY && $ruangan->jenis === 'kelas' => 'Ruangan digunakan untuk perkuliahan mahasiswa magister.',
            default => null,
        };
    }

    private function pelanggaranJam(string $jamMulai, string $jamSelesai): ?string
    {
        return match (true) {
            $jamSelesai <= $jamMulai => 'Jam selesai harus lebih akhir dari jam mulai.',
            $jamMulai < self::JAM_BUKA || $jamSelesai > self::JAM_TUTUP => 'Ruangan hanya dapat digunakan pukul 06.00–18.00 WITA.',
            default => null,
        };
    }
}

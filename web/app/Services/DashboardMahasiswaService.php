<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\Semester;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardMahasiswaService
{
    private const HARI_KE_DEPAN = 14;

    private const JUMLAH_TERBARU = 3;

    public function __construct(
        private readonly KalenderService $kalender,
        private readonly KetersediaanService $ketersediaan,
        private readonly AksesPjService $aksesPj,
    ) {}

    public function ringkasan(User $mahasiswa, CarbonInterface $tanggal): array
    {
        return [
            'tanggal' => $tanggal->toDateString(),
            'denah' => $this->ketersediaan->denah($tanggal),
            'akhirSemester' => Semester::query()->where('aktif', 1)->first()?->tanggal_selesai->toDateString(),
            'kelasBerikutnya' => $this->kelasBerikutnya($mahasiswa),
            'pengajuanTerbaru' => $this->pengajuanTerbaru($mahasiswa),
        ];
    }

    private function kelasBerikutnya(User $mahasiswa): ?array
    {
        if (! $this->aksesPj->punyaPenugasanAktif()) {
            return null;
        }

        $sekarang = now('Asia/Makassar');
        $kelas = $this->kalender
            ->kegiatan($sekarang, $sekarang->copy()->addDays(self::HARI_KE_DEPAN), $mahasiswa, ['mata_kuliah_saya' => true])
            ->first(fn (array $kegiatan) => "{$kegiatan['tanggal']} {$kegiatan['jam_mulai']}" > $sekarang->format('Y-m-d H.i'));

        return $kelas ? [...$kelas, 'mulai_dalam' => $this->mulaiDalam($kelas, $sekarang)] : null;
    }

    private function pengajuanTerbaru(User $mahasiswa): Collection
    {
        return Peminjaman::query()
            ->where('pemohon_id', $mahasiswa->id)
            ->with('ruangan:id,nama')
            ->latest('id')
            ->limit(self::JUMLAH_TERBARU)
            ->get();
    }

    private function mulaiDalam(array $kelas, CarbonInterface $sekarang): string
    {
        $mulai = Carbon::createFromFormat('Y-m-d H.i', "{$kelas['tanggal']} {$kelas['jam_mulai']}", 'Asia/Makassar');

        if (! $mulai->isSameDay($sekarang)) {
            return $mulai->isSameDay($sekarang->copy()->addDay())
                ? 'Besok'
                : $mulai->locale('id')->translatedFormat('l, j F');
        }

        $sisa = (int) $sekarang->copy()->startOfMinute()->diffInMinutes($mulai);
        $teks = array_filter([
            $sisa >= 60 ? intdiv($sisa, 60).' jam' : null,
            $sisa % 60 ? ($sisa % 60).' menit' : null,
        ]);

        return implode(' ', $teks).' lagi';
    }
}

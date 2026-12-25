<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\PengajuanJadwalPermanen;
use App\Models\PenugasanPj;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardAdminService
{
    private const JUMLAH_TAMPIL = 5;

    private const HARI_KE_DEPAN = 7;

    public function __construct(
        private readonly DaftarPjService $daftarPj,
        private readonly PersetujuanPeminjamanService $persetujuan,
        private readonly PersetujuanPermanenService $permanen,
        private readonly KalenderService $kalender,
        private readonly KontakAdminService $kontak,
        private readonly RingkasanService $ringkasan,
    ) {}

    public function ringkasan(User $admin): array
    {
        return [
            'totalMenunggu' => array_sum($this->ringkasan->pengajuan()),
            'pesanBaru' => $this->kontak->jumlahBaru(),
            'antrean' => $this->antrean(),
            'kegiatan' => $this->kegiatanTerdekat($admin),
            'aktivitas' => LogAktivitas::query()->latest()->orderByDesc('id')->limit(self::JUMLAH_TAMPIL)->get(['jenis_tindakan', 'created_at']),
            'angka' => $this->angka(),
        ];
    }

    private function antrean(): Collection
    {
        $peminjaman = $this->persetujuan->antrean(self::JUMLAH_TAMPIL)->toBase()
            ->map(fn (Peminjaman $item) => ['jenis' => 'peminjaman', 'item' => $item, 'diajukan' => (string) $item->created_at]);
        $pj = $this->daftarPj->antrean(self::JUMLAH_TAMPIL)
            ->map(fn (object $item) => ['jenis' => 'pj', 'item' => $item, 'diajukan' => (string) $item->diajukan_pada]);

        $permanen = $this->permanen->antrean(self::JUMLAH_TAMPIL)->toBase()
            ->map(fn (PengajuanJadwalPermanen $item) => ['jenis' => 'permanen', 'item' => $item, 'diajukan' => (string) $item->created_at]);

        return $peminjaman->concat($pj)->concat($permanen)->sortBy('diajukan')->take(self::JUMLAH_TAMPIL)->values();
    }

    private function kegiatanTerdekat(User $admin): Collection
    {
        $sekarang = now('Asia/Makassar');
        $jam = $sekarang->format('H.i');

        $hariIni = $sekarang->toDateString();
        $kegiatan = $this->kalender->kegiatan($sekarang, $sekarang->copy()->addDays(self::HARI_KE_DEPAN), $admin)
            ->filter(fn (array $kegiatan) => $kegiatan['tanggal'] > $hariIni || $kegiatan['jam_selesai'] > $jam);

        return $kegiatan
            ->where('tanggal', $kegiatan->first()['tanggal'] ?? null)
            ->take(self::JUMLAH_TAMPIL)
            ->map(fn (array $kegiatan) => [
                ...$kegiatan,
                'berlangsung' => $kegiatan['tanggal'] === $hariIni && $kegiatan['jam_mulai'] <= $jam,
            ])
            ->values();
    }

    private function angka(): array
    {
        $akunAktif = User::query()->where('is_active', true)->toBase()->selectRaw('role, COUNT(*) AS jumlah')->groupBy('role')->pluck('jumlah', 'role');
        $pj = PenugasanPj::query()->where('aktif', 1)->whereRelation('kelas.semester', 'aktif', 1);

        return [
            'mahasiswa' => (int) $akunAktif->get(User::ROLE_MAHASISWA),
            'dosen' => (int) $akunAktif->get(User::ROLE_DOSEN),
            'kelas_ber_pj' => $pj->count(),
            'ruangan' => Ruangan::query()->where('is_aktif', true)->count(),
        ];
    }
}

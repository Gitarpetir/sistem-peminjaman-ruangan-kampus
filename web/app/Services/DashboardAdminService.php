<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\PengajuanJadwalPermanen;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardAdminService
{
    private const JUMLAH_TAMPIL = 5;

    public function __construct(
        private readonly DaftarPjService $daftarPj,
        private readonly PersetujuanPeminjamanService $persetujuan,
        private readonly PersetujuanPermanenService $permanen,
        private readonly KalenderService $kalender,
        private readonly KontakAdminService $kontak,
    ) {}

    public function ringkasan(User $admin): array
    {
        return [
            'totalMenunggu' => $this->persetujuan->jumlahMenunggu()
                + $this->permanen->jumlahMenunggu()
                + PengajuanPj::query()->where('status', 'menunggu')->whereRelation('kelas.semester', 'aktif', 1)->count(),
            'pesanBaru' => $this->kontak->jumlahBaru(),
            'antrean' => $this->antrean(),
            'kegiatan' => $this->kegiatanHariIni($admin),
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

    private function kegiatanHariIni(User $admin): Collection
    {
        $sekarang = now('Asia/Makassar');
        $jam = $sekarang->format('H.i');

        return $this->kalender->kegiatan($sekarang, $sekarang, $admin)
            ->filter(fn (array $kegiatan) => $kegiatan['jam_selesai'] > $jam)
            ->take(self::JUMLAH_TAMPIL)
            ->map(fn (array $kegiatan) => [...$kegiatan, 'berlangsung' => $kegiatan['jam_mulai'] <= $jam])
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

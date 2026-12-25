<?php

namespace App\Services;

use App\Models\JadwalUtama;
use App\Models\Peminjaman;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class RingkasanService
{
    public function __construct(
        private readonly PersetujuanPeminjamanService $persetujuan,
        private readonly PersetujuanPermanenService $permanen,
        private readonly DaftarPjService $daftarPj,
    ) {}

    public function pengajuan(): array
    {
        return [
            'peminjaman' => $this->persetujuan->jumlahMenunggu(),
            'permanen' => $this->permanen->jumlahMenunggu(),
            'pj' => $this->daftarPj->jumlahMenunggu(),
        ];
    }

    public function akun(string $peran): array
    {
        $jumlah = User::query()->where('role', $peran)->toBase()
            ->selectRaw('COUNT(CASE WHEN is_active = 1 AND password IS NOT NULL THEN 1 END) AS aktif')
            ->selectRaw('COUNT(CASE WHEN is_active = 1 AND password IS NULL THEN 1 END) AS belum_aktivasi')
            ->selectRaw('COUNT(CASE WHEN is_active = 0 THEN 1 END) AS nonaktif')
            ->first();

        return array_map(intval(...), (array) $jumlah);
    }

    public function semester(?int $id = null): ?array
    {
        $semester = Semester::query()
            ->when($id, fn (Builder $query) => $query->whereKey($id), fn (Builder $query) => $query->where('aktif', 1))
            ->withCount(['kelas', 'kelas as tanpa_pj_count' => fn (Builder $query) => $query->doesntHave('penugasanAktif')])
            ->first();

        return $semester ? [
            'nama' => $semester->nama,
            'rentang' => $semester->rentang,
            'kelas' => $semester->kelas_count,
            'tanpa_pj' => $semester->tanpa_pj_count,
            ...$this->perjalanan($semester),
        ] : null;
    }

    public function jadwalPerHari(?int $semesterId): array
    {
        $jumlah = JadwalUtama::query()->terbaru()
            ->when($semesterId, fn (Builder $query) => $query->whereRelation('kelas', 'semester_id', $semesterId))
            ->toBase()
            ->selectRaw('hari, COUNT(*) AS jumlah')
            ->groupBy('hari')
            ->pluck('jumlah', 'hari');

        return collect(TemplateExcelJadwal::HARI)->map(fn (string $nama, int $hari) => (int) $jumlah->get($hari))->all();
    }

    public function peminjamanTerdekat(User $mahasiswa): ?Peminjaman
    {
        return Peminjaman::query()
            ->where('pemohon_id', $mahasiswa->id)
            ->akanDatang()
            ->with('ruangan:id,nama')
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->first();
    }

    private function perjalanan(Semester $semester): array
    {
        $hariIni = today('Asia/Makassar')->toDateString();
        $mulai = $semester->tanggal_mulai->toDateString();
        $selesai = $semester->tanggal_selesai->toDateString();
        $minggu = fn (string $dari, string $sampai) => intdiv((int) date_diff(date_create($dari), date_create($sampai))->days, 7) + 1;
        $total = $minggu($mulai, $selesai);

        return ['total_minggu' => $total, 'minggu' => match (true) {
            $hariIni < $mulai => 0,
            $hariIni > $selesai => $total,
            default => $minggu($mulai, $hariIni),
        }];
    }
}

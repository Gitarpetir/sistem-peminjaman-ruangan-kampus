<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\Pertemuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BentrokService
{
    public function cari(int $ruanganId, array $tanggal, string $jamMulai, string $jamSelesai, array $abaikanPertemuan = [], ?int $kelasId = null): Collection
    {
        if ($tanggal === []) {
            return collect();
        }

        $pertemuan = $this->pertemuanBeririsan($tanggal, $jamMulai, $jamSelesai)
            ->where(fn (Builder $query) => $query
                ->where('ruangan_id', $ruanganId)
                ->when($kelasId, fn (Builder $query) => $query->orWhereRelation('jadwal', 'kelas_id', $kelasId)))
            ->whereKeyNot($abaikanPertemuan)
            ->with(['jadwal.kelas:id,nama', 'jadwal.mataKuliah:id,nama', 'ruangan:id,nama'])
            ->get()
            ->toBase()
            ->map(fn (Pertemuan $pertemuan) => $this->ringkasan(
                $pertemuan,
                $pertemuan->jadwal->jenis_kegiatan,
                "{$pertemuan->jadwal->mataKuliah->nama} ({$pertemuan->jadwal->kelas->nama})",
                $pertemuan->ruangan_id === $ruanganId ? 'ruangan' : 'kelas',
            ));

        $peminjaman = $this->peminjamanBeririsan($tanggal, $jamMulai, $jamSelesai)
            ->where('ruangan_id', $ruanganId)
            ->with('ruangan:id,nama')
            ->get()
            ->toBase()
            ->map(fn (Peminjaman $peminjaman) => $this->ringkasan($peminjaman, 'peminjaman', 'Peminjaman Ruangan', 'ruangan'));

        return $pertemuan
            ->concat($peminjaman)
            ->whereIn('tanggal', $tanggal)
            ->sortBy(['tanggal', 'jam_mulai'])
            ->values();
    }

    public function ruanganTerisi(array $tanggal, string $jamMulai, string $jamSelesai, array $abaikanPertemuan = [], bool $denganPeminjaman = true): array
    {
        if ($tanggal === []) {
            return [];
        }

        $kolom = ['id', 'ruangan_id', 'tanggal'];

        return $this->pertemuanBeririsan($tanggal, $jamMulai, $jamSelesai)
            ->whereKeyNot($abaikanPertemuan)
            ->get($kolom)
            ->toBase()
            ->concat($denganPeminjaman ? $this->peminjamanBeririsan($tanggal, $jamMulai, $jamSelesai)->get($kolom) : [])
            ->filter(fn (Pertemuan|Peminjaman $kegiatan) => in_array($kegiatan->tanggal->toDateString(), $tanggal, true))
            ->pluck('ruangan_id')
            ->unique()
            ->values()
            ->all();
    }

    public function peminjaman(array $tanggal, string $jamMulai, string $jamSelesai): Collection
    {
        return $this->peminjamanBeririsan($tanggal, $jamMulai, $jamSelesai)
            ->with(['verifikasiSurat', 'ruangan', 'pemohon'])
            ->orderBy('id')
            ->get()
            ->toBase();
    }

    public function waktuTerisi(string $tanggal): Collection
    {
        $sepanjangHari = [[$tanggal], '00:00:00', '24:00:00'];
        $kolom = ['id', 'ruangan_id', 'jam_mulai', 'jam_selesai'];

        return $this->pertemuanBeririsan(...$sepanjangHari)->get($kolom)->toBase()
            ->concat($this->peminjamanBeririsan(...$sepanjangHari)->get($kolom))
            ->sortBy('jam_mulai')
            ->groupBy('ruangan_id');
    }

    private function pertemuanBeririsan(array $tanggal, string $jamMulai, string $jamSelesai): Builder
    {
        return $this->beririsan(Pertemuan::query(), $tanggal, $jamMulai, $jamSelesai)
            ->whereHas('jadwal', fn (Builder $query) => $query->whereNull('deleted_at'));
    }

    private function peminjamanBeririsan(array $tanggal, string $jamMulai, string $jamSelesai): Builder
    {
        return $this->beririsan(Peminjaman::query(), $tanggal, $jamMulai, $jamSelesai)->where('status', 'disetujui');
    }

    private function beririsan(Builder $query, array $tanggal, string $jamMulai, string $jamSelesai): Builder
    {
        return $query
            ->whereDate('tanggal', '>=', min($tanggal))
            ->whereDate('tanggal', '<=', max($tanggal))
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai);
    }

    private function ringkasan(Pertemuan|Peminjaman $kegiatan, string $jenis, string $keterangan, string $penyebab): array
    {
        return [
            'tanggal' => $kegiatan->tanggal->format('Y-m-d'),
            'ruangan' => $kegiatan->ruangan->nama,
            'jam_mulai' => substr($kegiatan->jam_mulai, 0, 5),
            'jam_selesai' => substr($kegiatan->jam_selesai, 0, 5),
            'jenis' => $jenis,
            'keterangan' => $keterangan,
            'penyebab' => $penyebab,
        ];
    }
}

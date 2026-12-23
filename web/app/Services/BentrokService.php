<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\Pertemuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BentrokService
{
    public function cari(int $ruanganId, array $tanggal, string $jamMulai, string $jamSelesai, array $abaikanPertemuan = []): Collection
    {
        if ($tanggal === []) {
            return collect();
        }

        $pertemuan = $this->beririsan(Pertemuan::query(), $ruanganId, $tanggal, $jamMulai, $jamSelesai)
            ->whereKeyNot($abaikanPertemuan)
            ->whereHas('jadwal', fn (Builder $query) => $query->whereNull('deleted_at'))
            ->with(['jadwal.kelas:id,nama', 'jadwal.mataKuliah:id,nama', 'ruangan:id,nama'])
            ->get()
            ->toBase()
            ->map(fn (Pertemuan $pertemuan) => $this->ringkasan(
                $pertemuan,
                $pertemuan->jadwal->jenis_kegiatan,
                "{$pertemuan->jadwal->mataKuliah->nama} ({$pertemuan->jadwal->kelas->nama})",
            ));

        $peminjaman = $this->beririsan(Peminjaman::query(), $ruanganId, $tanggal, $jamMulai, $jamSelesai)
            ->where('status', 'disetujui')
            ->with('ruangan:id,nama')
            ->get()
            ->toBase()
            ->map(fn (Peminjaman $peminjaman) => $this->ringkasan($peminjaman, 'peminjaman', 'Peminjaman Ruangan'));

        return $pertemuan
            ->concat($peminjaman)
            ->whereIn('tanggal', $tanggal)
            ->sortBy(['tanggal', 'jam_mulai'])
            ->values();
    }

    private function beririsan(Builder $query, int $ruanganId, array $tanggal, string $jamMulai, string $jamSelesai): Builder
    {
        return $query
            ->where('ruangan_id', $ruanganId)
            ->whereDate('tanggal', '>=', min($tanggal))
            ->whereDate('tanggal', '<=', max($tanggal))
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai);
    }

    private function ringkasan(Pertemuan|Peminjaman $kegiatan, string $jenis, string $keterangan): array
    {
        return [
            'tanggal' => $kegiatan->tanggal->format('Y-m-d'),
            'ruangan' => $kegiatan->ruangan->nama,
            'jam_mulai' => substr($kegiatan->jam_mulai, 0, 5),
            'jam_selesai' => substr($kegiatan->jam_selesai, 0, 5),
            'jenis' => $jenis,
            'keterangan' => $keterangan,
        ];
    }
}

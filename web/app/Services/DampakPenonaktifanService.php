<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\Pertemuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DampakPenonaktifanService
{
    public function periksa(int $ruanganId): array
    {
        $pertemuan = $this->pertemuanMendatang($ruanganId);
        $disetujui = $this->peminjamanMendatang($ruanganId, 'disetujui');
        $menunggu = $this->peminjamanMendatang($ruanganId, 'menunggu');

        return [
            'pertemuan' => $pertemuan,
            'peminjaman_disetujui' => $disetujui,
            'peminjaman_menunggu' => $menunggu,
            'bisa_dinonaktifkan' => $pertemuan->isEmpty() && $disetujui->isEmpty(),
        ];
    }

    private function pertemuanMendatang(int $ruanganId): Collection
    {
        return $this->filterMendatang(Pertemuan::query(), $ruanganId)
            ->whereHas('jadwal', fn (Builder $query) => $query->whereNull('deleted_at'))
            ->with([
                'jadwal:id,kelas_id,mata_kuliah_id,jenis_kegiatan,deleted_at',
                'jadwal.kelas:id,nama',
                'jadwal.mataKuliah:id,kode,nama',
            ])
            ->get()
            ->toBase()
            ->map(fn (Pertemuan $pertemuan) => [
                'id' => $pertemuan->id,
                'jenis_kegiatan' => $pertemuan->jadwal->jenis_kegiatan,
                'kode_mata_kuliah' => $pertemuan->jadwal->mataKuliah->kode,
                'mata_kuliah' => $pertemuan->jadwal->mataKuliah->nama,
                'kelas' => $pertemuan->jadwal->kelas->nama,
                ...$this->waktu($pertemuan),
            ]);
    }

    private function peminjamanMendatang(int $ruanganId, string $status): Collection
    {
        return $this->filterMendatang(Peminjaman::query(), $ruanganId)
            ->where('status', $status)
            ->with('pemohon:id,username,name')
            ->get()
            ->toBase()
            ->map(fn (Peminjaman $peminjaman) => [
                'id' => $peminjaman->id,
                'nim' => $peminjaman->pemohon->username,
                'pemohon' => $peminjaman->pemohon->name,
                'keperluan' => $peminjaman->keperluan,
                ...$this->waktu($peminjaman),
            ]);
    }

    private function filterMendatang(Builder $query, int $ruanganId): Builder
    {
        $sekarang = now('Asia/Makassar');
        $hariIni = $sekarang->toDateString();
        $jamSekarang = $sekarang->format('H:i:s');

        return $query
            ->where('ruangan_id', $ruanganId)
            ->where(fn (Builder $query) => $query
                ->whereDate('tanggal', '>', $hariIni)
                ->orWhere(fn (Builder $query) => $query
                    ->whereDate('tanggal', $hariIni)
                    ->where('jam_selesai', '>', $jamSekarang)))
            ->orderBy('tanggal')
            ->orderBy('jam_mulai');
    }

    private function waktu(Pertemuan|Peminjaman $kegiatan): array
    {
        return [
            'tanggal' => $kegiatan->tanggal->format('Y-m-d'),
            'jam_mulai' => substr($kegiatan->jam_mulai, 0, 5),
            'jam_selesai' => substr($kegiatan->jam_selesai, 0, 5),
        ];
    }
}

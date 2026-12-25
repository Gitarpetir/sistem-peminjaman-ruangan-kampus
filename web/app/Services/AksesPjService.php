<?php

namespace App\Services;

use App\Models\JadwalUtama;
use App\Models\PenugasanPj;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class AksesPjService
{
    public function bolehKelolaJadwal(int $jadwalId): bool
    {
        // Kuliah dan praktikum memakai kelas yang sama. SoftDeletes menyaring jadwal terhapus.
        return JadwalUtama::whereKey($jadwalId)
            ->whereIn('kelas_id', $this->penugasanAktif()->select('kelas_id'))->exists();
    }

    public function bolehKelola(int $kelasId): bool
    {
        return $this->punyaPenugasanAktif($kelasId);
    }

    public function punyaPenugasanAktif(?int $kelasId = null): bool
    {
        return $this->penugasanAktif()
            ->when($kelasId !== null, fn (Builder $q) => $q->where('kelas_id', $kelasId))
            ->exists();
    }

    public function kelasDipegang(): array
    {
        return $this->penugasanAktif()->pluck('kelas_id')->all();
    }

    public function penugasan(): Collection
    {
        return $this->penugasanAktif()
            ->with(['kelas.mataKuliah:id,kode,nama,sks', 'kelas.semester'])
            ->get()
            ->sortBy(fn (PenugasanPj $penugasan) => "{$penugasan->kelas->mataKuliah->nama} {$penugasan->kelas->nama}")
            ->values();
    }

    private function penugasanAktif(): Builder
    {
        $user = Auth::user();
        if ($user?->role !== User::ROLE_MAHASISWA || ! $user->is_active) {
            return PenugasanPj::whereRaw('1 = 0');
        }

        return PenugasanPj::where('mahasiswa_id', $user->id)->where('aktif', 1)->whereNull('berakhir_pada')
            ->whereHas('mahasiswa', fn (Builder $q) => $q->where('role', User::ROLE_MAHASISWA)->where('is_active', true))
            ->whereRelation('kelas.semester', 'aktif', 1);
    }
}

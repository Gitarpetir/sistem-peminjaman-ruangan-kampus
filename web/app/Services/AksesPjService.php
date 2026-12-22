<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AksesPjService
{
    public function bolehKelolaJadwal(int $jadwalId): bool
    {
        // Jangan percaya kelas_id dari formulir saat memeriksa jadwal.
        $kelasId = DB::table('jadwal_utama')->whereNull('deleted_at')->where('id', $jadwalId)->value('kelas_id');

        return $kelasId !== null && $this->bolehKelola($kelasId);
    }

    public function bolehKelola(int $kelasId): bool
    {
        return $this->punyaPenugasanAktif($kelasId);
    }

    public function punyaPenugasanAktif(?int $kelasId = null): bool
    {
        $user = Auth::user();
        if ($user?->role !== 'mahasiswa' || ! $user->is_active) {
            return false;
        }

        return DB::table('penugasan_pj as pj')
            ->join('users as u', 'u.id', '=', 'pj.mahasiswa_id')
            ->join('kelas as k', 'k.id', '=', 'pj.kelas_id')
            ->join('semester as s', 's.id', '=', 'k.semester_id')
            ->where('u.id', $user->id)->where('u.role', 'mahasiswa')->where('u.is_active', true)
            ->when($kelasId !== null, fn ($query) => $query->where('pj.kelas_id', $kelasId))
            ->where('pj.aktif', 1)->whereNull('pj.berakhir_pada')
            ->where('s.aktif', 1)->exists();
    }
}

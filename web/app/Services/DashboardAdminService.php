<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class DashboardAdminService
{
    public function ringkasan(): array
    {
        $akun = User::query()
            ->selectRaw('COUNT(CASE WHEN role = ? THEN 1 END) AS mahasiswa', [User::ROLE_MAHASISWA])
            ->selectRaw('COUNT(CASE WHEN role = ? THEN 1 END) AS dosen', [User::ROLE_DOSEN])
            ->selectRaw('COUNT(CASE WHEN is_active = 1 THEN 1 END) AS aktif')
            ->selectRaw('COUNT(CASE WHEN is_active = 0 THEN 1 END) AS nonaktif')
            ->toBase()->first();

        $pj = PenugasanPj::query()->where('aktif', 1)->whereNull('berakhir_pada')
            ->whereRelation('kelas.semester', 'aktif', 1)
            ->selectRaw('COUNT(DISTINCT mahasiswa_id) AS mahasiswa, COUNT(*) AS kelas')
            ->toBase()->first();

        $menunggu = PengajuanPj::query()->where('status', 'menunggu')
            ->whereRelation('kelas.semester', 'aktif', 1);

        return [
            'akun' => $akun,
            'pj' => $pj,
            'totalMenunggu' => $menunggu->count(),
            'pengajuanTerbaru' => $menunggu->with([
                'mahasiswa:id,name,username', 'kelas.mataKuliah:id,nama', 'kelas.semester:id,tahun_akademik,jenis',
            ])->latest()->orderByDesc('id')->limit(5)->get(),
            'totalRuangan' => Schema::hasTable('ruangan') ? Ruangan::count() : null,
            'totalPeminjaman' => Schema::hasTable('peminjaman') ? Peminjaman::count() : null,
            'aktivitas' => $this->aktivitasTerbaru(),
        ];
    }

    private function aktivitasTerbaru(): ?Collection
    {
        if (! Schema::hasTable('log_aktivitas') || ! Schema::hasColumns('log_aktivitas', ['id', 'jenis_tindakan', 'created_at'])) {
            return null;
        }

        return LogAktivitas::query()->latest('created_at')->orderByDesc('id')->limit(5)
            ->get(['jenis_tindakan', 'created_at']);
    }
}

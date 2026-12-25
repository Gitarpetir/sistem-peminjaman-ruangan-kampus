<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\PengajuanPj;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DaftarPjService
{
    public function antrean(int $jumlah): Collection
    {
        return $this->daftarPengajuan([])
            ->where('p.status', 'menunggu')->where('s.aktif', 1)
            ->orderBy('p.created_at')->orderBy('p.id')->limit($jumlah)->get();
    }

    public function jumlahMenunggu(): int
    {
        return PengajuanPj::query()->where('status', 'menunggu')->whereRelation('kelas.semester', 'aktif', 1)->count();
    }

    public function pengajuan(array $filter): LengthAwarePaginator
    {
        $query = $this->daftarPengajuan($filter);
        if (isset($filter['status'])) {
            $query->where('p.status', $filter['status']);
        }

        return $query->orderByRaw("CASE WHEN p.status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('p.created_at')->orderByDesc('p.id')->paginate(15)->appends($filter);
    }

    public function aktif(array $filter): LengthAwarePaginator
    {
        return $this->daftar(DB::table('penugasan_pj as p'), $filter)
            ->addSelect('p.mulai_pada', 'p.pengajuan_id')
            ->where('p.aktif', 1)->whereNull('p.berakhir_pada')->where('s.aktif', 1)
            ->orderByDesc('p.mulai_pada')->orderByDesc('p.id')->paginate(15)->appends($filter);
    }

    public function pilihan(string $tab, ?LengthAwarePaginator $hasil): array
    {
        $semester = Semester::orderByDesc('tanggal_mulai')->get()->keyBy('id');
        if ($tab !== 'riwayat') {
            return compact('semester');
        }

        $catatan = collect($hasil?->items());
        $idKelas = $catatan->pluck('data')->map(fn (?string $data) => json_decode($data ?? '', true)['kelas_id'] ?? null);
        $pengguna = User::whereIn('id', $catatan->pluck('pelaku_id')->concat($catatan->pluck('pengguna_terkait_id'))->filter()->unique())
            ->get(['id', 'username', 'name'])->keyBy('id');
        $kelas = Kelas::with('mataKuliah:id,nama')->findMany($idKelas->filter()->unique())->keyBy('id');

        return compact('semester', 'pengguna', 'kelas');
    }

    private function daftarPengajuan(array $filter): Builder
    {
        $saingan = DB::table('pengajuan_pj as lain')->selectRaw('COUNT(*)')
            ->whereColumn('lain.kelas_id', 'p.kelas_id')->whereColumn('lain.id', '!=', 'p.id')
            ->where('lain.status', 'menunggu');

        return $this->daftar(DB::table('pengajuan_pj as p'), $filter)
            ->addSelect('p.status', 'p.alasan', 'p.created_at as diajukan_pada', 'p.diputuskan_pada')
            ->selectSub($saingan, 'saingan');
    }

    private function daftar(Builder $query, array $filter): Builder
    {
        $admin = Auth::user();
        abort_unless($admin?->role === User::ROLE_ADMIN && $admin->is_active, 403);

        $query->join('users as u', 'u.id', '=', 'p.mahasiswa_id')
            ->join('kelas as k', 'k.id', '=', 'p.kelas_id')
            ->join('semester as s', 's.id', '=', 'k.semester_id')
            ->join('mata_kuliah as m', 'm.id', '=', 'k.mata_kuliah_id')
            ->select('p.id', 'p.mahasiswa_id', 'u.name as nama', 'u.username as nim',
                'p.kelas_id', 'k.nama as kelas', 'k.mata_kuliah_id', 'm.kode', 'm.nama as mata_kuliah',
                'm.jenis as jenis_mata_kuliah', 'k.semester_id', 's.tahun_akademik', 's.jenis as semester', 's.aktif as semester_aktif');

        if (isset($filter['semester_id'])) {
            $query->where('k.semester_id', $filter['semester_id']);
        }
        if (isset($filter['kelas_id'])) {
            $query->where('p.kelas_id', $filter['kelas_id']);
        }
        if (isset($filter['q'])) {
            $term = '%'.strtr($filter['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $q) => $q->whereRaw("u.name LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("u.username LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("m.nama LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("m.kode LIKE ? ESCAPE '!'", [$term]));
        }

        return $query;
    }
}

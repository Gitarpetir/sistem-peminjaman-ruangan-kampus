<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DaftarPjService
{
    public function pengajuan(array $filter): LengthAwarePaginator
    {
        $query = $this->daftar(DB::table('pengajuan_pj as p'), $filter)
            ->addSelect('p.status', 'p.alasan', 'p.created_at as diajukan_pada', 'p.diputuskan_pada');
        if (isset($filter['status'])) {
            $query->where('p.status', $filter['status']);
        }

        return $query->orderByDesc('p.created_at')->orderByDesc('p.id')->paginate(15)->appends($filter);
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
            $kelas = Kelas::with('mataKuliah:id,nama')->orderByDesc('semester_id')->orderBy('nama')->get();

            return compact('semester', 'kelas');
        }

        $mahasiswa = User::where('role', User::ROLE_MAHASISWA)->orderBy('name')->get(['id', 'username', 'name'])->keyBy('id');
        $pelaku = User::whereIn('id', collect($hasil?->items())->pluck('pelaku_id')->filter()->unique())->pluck('name', 'id');

        return compact('semester', 'mahasiswa', 'pelaku');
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
                'm.jenis as jenis_mata_kuliah', 'k.semester_id', 's.tahun_akademik', 's.jenis as semester');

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

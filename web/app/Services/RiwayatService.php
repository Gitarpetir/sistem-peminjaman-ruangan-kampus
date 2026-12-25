<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class RiwayatService
{
    private const PER_HALAMAN = 20;

    public function __construct(private readonly RincianAktivitasService $rincian) {}

    public function daftar(User $pembaca, array $filter): LengthAwarePaginator
    {
        $admin = $pembaca->role === User::ROLE_ADMIN;
        $daftar = LogAktivitas::query()
            ->with(['pelaku:id,name,username,role', 'penggunaTerkait:id,name,username', 'ruangan:id,nama', 'semester:id,tahun_akademik,jenis'])
            ->unless($admin, fn (Builder $query) => $this->milik($query, $pembaca))
            ->when($admin && filled($filter['q'] ?? null), fn (Builder $query) => $this->cariPengguna($query, $filter['q']))
            ->when($filter['jenis'] ?? null, fn (Builder $query, string $jenis) => $query->whereIn('jenis_tindakan', $this->tindakan([$jenis])))
            ->when($filter['ruangan_id'] ?? null, fn (Builder $query, int $ruanganId) => $query->where('ruangan_id', $ruanganId))
            ->when($filter['semester_id'] ?? null, fn (Builder $query, int $semesterId) => $query->where('semester_id', $semesterId))
            ->when($filter['tanggal'] ?? null, fn (Builder $query, string $tanggal) => $query->whereBetween('created_at', [
                Carbon::parse($tanggal)->startOfDay(), Carbon::parse($tanggal)->endOfDay(),
            ]))
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->appends(array_filter($filter, filled(...)));

        return $daftar->setCollection($this->rincian->susun($daftar->getCollection(), $pembaca));
    }

    public function tujuhHari(User $pembaca): array
    {
        $jumlah = LogAktivitas::query()
            ->unless($pembaca->role === User::ROLE_ADMIN, fn (Builder $query) => $this->milik($query, $pembaca))
            ->where('created_at', '>=', today()->subDays(6))
            ->toBase()
            ->selectRaw('DATE(created_at) AS tanggal, COUNT(*) AS jumlah')
            ->groupByRaw('DATE(created_at)')
            ->pluck('jumlah', 'tanggal');

        return collect(range(0, 6))
            ->map(fn (int $mundur) => today()->subDays($mundur)->toDateString())
            ->mapWithKeys(fn (string $tanggal) => [$tanggal => (int) $jumlah->get($tanggal)])
            ->all();
    }

    public function pilihan(User $pembaca): array
    {
        $jenis = $pembaca->role === User::ROLE_ADMIN ? LogAktivitas::JENIS : array_intersect_key(LogAktivitas::JENIS, array_flip(LogAktivitas::JENIS_MAHASISWA));

        return [
            'jenis' => $jenis,
            'ruangan' => Ruangan::query()->orderBy('jenis')->orderBy('nama')->get(['id', 'nama'])->mapWithKeys(fn (Ruangan $ruangan) => [$ruangan->id => $ruangan->nama_singkat])->all(),
            'semester' => Semester::query()->latest('tanggal_mulai')->get(['id', 'tahun_akademik', 'jenis'])->pluck('nama', 'id')->all(),
        ];
    }

    private function milik(Builder $query, User $mahasiswa): void
    {
        $query->whereIn('jenis_tindakan', $this->tindakan(LogAktivitas::JENIS_MAHASISWA))->where(fn (Builder $milik) => $milik
            ->where('pengguna_terkait_id', $mahasiswa->id)
            ->orWhere(fn (Builder $sendiri) => $sendiri->where('pelaku_id', $mahasiswa->id)->whereNull('pengguna_terkait_id')));
    }

    private function tindakan(array $jenis): array
    {
        return collect(LogAktivitas::TINDAKAN)->only($jenis)->flatMap(fn (array $tindakan) => array_keys($tindakan))->all();
    }

    private function cariPengguna(Builder $query, string $cari): void
    {
        $pola = '%'.strtr($cari, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $pengguna = User::query()->select('id')->whereRaw("(name LIKE ? ESCAPE '!' OR username LIKE ? ESCAPE '!')", [$pola, $pola]);

        $query->where(fn (Builder $cocok) => $cocok->whereIn('pelaku_id', $pengguna)->orWhereIn('pengguna_terkait_id', $pengguna));
    }
}

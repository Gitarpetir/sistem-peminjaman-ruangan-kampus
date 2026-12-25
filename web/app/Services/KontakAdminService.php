<?php

namespace App\Services;

use App\Models\KontakAdmin;
use App\Models\LogAktivitas;
use App\Models\PenugasanPj;
use App\Models\User;
use App\Notifications\PesanDibalas;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KontakAdminService
{
    private const RELASI = ['penugasan.kelas.mataKuliah:id,nama', 'penugasan.kelas.semester'];

    public function __construct(private readonly TransaksiPeminjamanService $transaksi) {}

    public function milik(User $mahasiswa): LengthAwarePaginator
    {
        return KontakAdmin::query()
            ->where('pelapor_id', $mahasiswa->id)
            ->with(self::RELASI)
            ->latest('id')
            ->paginate(8);
    }

    public function daftar(array $filter): LengthAwarePaginator
    {
        return KontakAdmin::query()
            ->with([...self::RELASI, 'pelapor:id,name,username', 'penugasan.mahasiswa:id,name,username', 'penangan:id,name'])
            ->when($filter['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filter['topik'] ?? null, fn (Builder $query, string $topik) => $query->where('topik', $topik))
            ->when(filled($filter['q'] ?? null), fn (Builder $query) => $this->cari($query, $filter['q']))
            ->orderByRaw("CASE WHEN status = 'baru' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate(15)
            ->appends(array_filter($filter, filled(...)));
    }

    public function jumlahBaru(): int
    {
        return KontakAdmin::query()->where('status', 'baru')->count();
    }

    public function pilihanKelas(): array
    {
        return $this->penugasanAktif()
            ->with('kelas.mataKuliah:id,nama')
            ->get()
            ->mapWithKeys(fn (PenugasanPj $penugasan) => [$penugasan->id => "{$penugasan->kelas->mataKuliah->nama}, {$penugasan->kelas->nama}"])
            ->sort()
            ->all();
    }

    public function penugasanAktif(): Builder
    {
        return PenugasanPj::query()->where('aktif', 1)->whereRelation('kelas.semester', 'aktif', 1);
    }

    public function kirim(array $isian): KontakAdmin
    {
        return DB::transaction(function () use ($isian) {
            $mahasiswaId = $this->transaksi->kunciPelaku(User::ROLE_MAHASISWA);
            $pesan = KontakAdmin::create([...$isian, 'pelapor_id' => $mahasiswaId, 'status' => 'baru']);
            $this->catatLog($pesan, $mahasiswaId, 'pesan.dikirim', null);

            return $pesan;
        });
    }

    public function balas(int $id, string $balasan): void
    {
        DB::transaction(function () use ($id, $balasan) {
            $adminId = $this->transaksi->kunciPelaku(User::ROLE_ADMIN);
            $pesan = KontakAdmin::query()->lockForUpdate()->findOrFail($id);
            abort_unless($pesan->status === 'baru', 409, 'Pesan ini sudah dibalas.');

            abort_unless($pesan->fill([
                'status' => 'ditangani',
                'balasan' => $balasan,
                'ditangani_oleh' => $adminId,
                'ditangani_pada' => now(),
            ])->save(), 500);
            $this->catatLog($pesan, $adminId, 'pesan.dibalas', 'baru');

            DB::afterCommit(fn () => rescue(fn () => $pesan->pelapor->notify(new PesanDibalas($pesan))));
        });
    }

    private function cari(Builder $query, string $cari): void
    {
        $pola = '%'.strtr($cari, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $query->where(fn (Builder $cocok) => $cocok
            ->whereRaw("pesan LIKE ? ESCAPE '!'", [$pola])
            ->orWhereHas('pelapor', fn (Builder $pelapor) => $pelapor->whereRaw("(name LIKE ? ESCAPE '!' OR username LIKE ? ESCAPE '!')", [$pola, $pola])));
    }

    private function catatLog(KontakAdmin $pesan, int $pelakuId, string $tindakan, ?string $statusLama): void
    {
        $log = new LogAktivitas([
            'pelaku_id' => $pelakuId,
            'jenis_tindakan' => $tindakan,
            'subjek_type' => Relation::getMorphAlias(KontakAdmin::class),
            'subjek_id' => $pesan->id,
            'pengguna_terkait_id' => $pesan->pelapor_id,
            'semester_id' => $pesan->penugasan?->kelas->semester_id,
            'status_sebelum' => $statusLama,
            'status_sesudah' => $pesan->status,
            'data' => ['topik' => $pesan->nama_topik],
        ]);
        $log->created_at = now();

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan pesan gagal.');
        }
    }
}

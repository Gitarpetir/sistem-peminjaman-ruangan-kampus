<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataKuliah;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class KelasService
{
    public function daftar(array $filter): LengthAwarePaginator
    {
        $this->pastikanAdminAktif();

        $query = Kelas::query()
            ->with([
                'semester:id,tahun_akademik,jenis,aktif,tanggal_selesai',
                'mataKuliah:id,kode,nama,sks,jenis,kategori,semester_kurikulum,teori_id',
                'mataKuliah.teori:id,kode,nama',
                'mataKuliah.praktikum:id,kode,nama,teori_id',
                'penugasanAktif.mahasiswa:id,username,name',
                'jadwalTerbaru.ruangan:id,nama',
            ])
            ->withCount(['pengajuanPj', 'penugasanPj']);

        if (isset($filter['semester_id'])) {
            $query->where('semester_id', $filter['semester_id']);
        }

        if (isset($filter['mata_kuliah_id'])) {
            $query->where('mata_kuliah_id', $filter['mata_kuliah_id']);
        }

        if ($filter['tanpa_pj'] ?? false) {
            $query->doesntHave('penugasanAktif');
        }

        if (isset($filter['q'])) {
            $term = '%'.strtr($filter['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $q) => $q
                ->whereRaw("kelas.nama LIKE ? ESCAPE '!'", [$term])
                ->orWhereHas('mataKuliah', fn (Builder $mk) => $mk
                    ->whereRaw("kode LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("nama LIKE ? ESCAPE '!'", [$term])));
        }

        $paginator = $query
            ->orderByDesc('semester_id')
            ->orderBy('mata_kuliah_id')
            ->orderBy('nama')
            ->paginate(15)
            ->appends($filter);

        $kelasIds = $paginator->getCollection()->pluck('id');
        $jadwalCounts = $kelasIds->isEmpty()
            ? collect()
            : DB::table('jadwal_utama')
                ->whereIn('kelas_id', $kelasIds)
                ->groupBy('kelas_id')
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->pluck('total', 'kelas_id');

        $paginator->getCollection()->transform(function (Kelas $kelas) use ($jadwalCounts): Kelas {
            $jumlahJadwal = (int) ($jadwalCounts[$kelas->id] ?? 0);
            $kelas->setAttribute('jadwal_utama_count', $jumlahJadwal);
            $kelas->setAttribute('bisa_dihapus', $kelas->pengajuan_pj_count === 0 && $kelas->penugasan_pj_count === 0 && $jumlahJadwal === 0);

            return $kelas;
        });

        return $paginator;
    }

    public function detail(int $id): Kelas
    {
        $this->pastikanAdminAktif();

        $kelas = Kelas::query()
            ->with([
                'semester:id,tahun_akademik,jenis,aktif',
                'mataKuliah:id,kode,nama,sks,jenis,teori_id',
                'mataKuliah.teori:id,kode,nama',
                'mataKuliah.praktikum:id,kode,nama,teori_id',
                'penugasanAktif.mahasiswa:id,username,name',
            ])
            ->findOrFail($id);

        $kelas->setAttribute('riwayat_terkait', $this->riwayatTerkait($kelas->id));

        return $kelas;
    }

    /** @return array{semesters: Collection, mataKuliahs: Collection} */
    public function pilihan(): array
    {
        $this->pastikanAdminAktif();

        return [
            'semesters' => Semester::query()
                ->orderByDesc('aktif')
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id')
                ->get(['id', 'tahun_akademik', 'jenis', 'aktif']),
            'mataKuliahs' => MataKuliah::query()
                ->whereNull('teori_id')
                ->with(['teori:id,kode,nama', 'praktikum:id,kode,nama,teori_id'])
                ->orderBy('kode')
                ->get(['id', 'kode', 'nama', 'sks', 'jenis', 'kategori', 'teori_id']),
        ];
    }

    public function simpan(array $data, ?int $id = null): Kelas
    {
        $fields = [
            'semester_id' => (int) $data['semester_id'],
            'mata_kuliah_id' => (int) $data['mata_kuliah_id'],
            'nama' => trim((string) $data['nama']),
        ];

        try {
            return DB::transaction(function () use ($fields, $id) {
                $adminId = $this->kunciAdminAktif();
                $kelas = $id === null
                    ? new Kelas
                    : Kelas::query()->lockForUpdate()->findOrFail($id);

                if ($id !== null) {
                    $riwayat = $this->riwayatTerkait($kelas->id);
                    $ubahIdentitasUtama = $kelas->semester_id !== $fields['semester_id']
                        || $kelas->mata_kuliah_id !== $fields['mata_kuliah_id'];
                    if ($riwayat !== [] && $ubahIdentitasUtama) {
                        abort(409, 'Semester dan mata kuliah kelas yang sudah memiliki riwayat '.implode(', ', $riwayat).' tidak dapat diubah.');
                    }
                }

                $dataLama = $id === null ? null : [
                    'semester_id' => $kelas->semester_id,
                    'mata_kuliah_id' => $kelas->mata_kuliah_id,
                    'nama' => $kelas->nama,
                ];

                $kelas->fill($fields);
                $kolomBerubah = array_keys($kelas->getDirty());
                abort_unless($kelas->save(), 500);

                $kelas->load([
                    'semester:id,tahun_akademik,jenis,aktif',
                    'mataKuliah:id,kode,nama,sks,jenis,teori_id',
                    'mataKuliah.teori:id,kode,nama',
                    'mataKuliah.praktikum:id,kode,nama,teori_id',
                    'penugasanAktif.mahasiswa:id,username,name',
                ]);

                if ($kolomBerubah !== []) {
                    $this->catatLog(
                        pelakuId: $adminId,
                        tindakan: $id === null ? 'kelas.dibuat' : 'kelas.diubah',
                        kelas: $kelas,
                        sebelum: $id === null ? null : 'tersedia',
                        sesudah: 'tersedia',
                        data: [
                            'semester_id' => $kelas->semester_id,
                            'mata_kuliah_id' => $kelas->mata_kuliah_id,
                            'kode_mata_kuliah' => $kelas->mataKuliah->kode,
                            'nama_mata_kuliah' => $kelas->mataKuliah->nama,
                            'nama' => $kelas->nama,
                            'kolom_berubah' => $kolomBerubah,
                            ...($dataLama !== null ? ['sebelum' => $dataLama] : []),
                        ],
                    );
                }

                return $kelas;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'nama' => 'Nama kelas atau paralel sudah digunakan pada mata kuliah dan semester yang sama.',
            ]);
        }
    }

    public function hapus(int $id): void
    {
        DB::transaction(function () use ($id) {
            $adminId = $this->kunciAdminAktif();
            $kelas = Kelas::query()
                ->with('mataKuliah:id,kode,nama')
                ->lockForUpdate()
                ->findOrFail($id);

            $riwayat = $this->riwayatTerkait($kelas->id);
            abort_if(
                $riwayat !== [],
                409,
                'Kelas tidak dapat dihapus karena sudah memiliki riwayat '.implode(', ', $riwayat).'.',
            );

            $snapshot = [
                'semester_id' => $kelas->semester_id,
                'mata_kuliah_id' => $kelas->mata_kuliah_id,
                'kode_mata_kuliah' => $kelas->mataKuliah->kode,
                'nama_mata_kuliah' => $kelas->mataKuliah->nama,
                'nama' => $kelas->nama,
            ];

            abort_unless((bool) $kelas->delete(), 500);

            $this->catatLog(
                pelakuId: $adminId,
                tindakan: 'kelas.dihapus',
                kelas: $kelas,
                sebelum: 'tersedia',
                sesudah: 'dihapus',
                data: $snapshot,
            );
        });
    }

    /** @return list<string> */
    private function riwayatTerkait(int $kelasId): array
    {
        $riwayat = [];

        if (DB::table('pengajuan_pj')->where('kelas_id', $kelasId)->exists()) {
            $riwayat[] = 'pengajuan PJ';
        }
        if (DB::table('penugasan_pj')->where('kelas_id', $kelasId)->exists()) {
            $riwayat[] = 'penugasan PJ';
        }
        if (DB::table('jadwal_utama')->where('kelas_id', $kelasId)->exists()) {
            $riwayat[] = 'jadwal';
        }

        return $riwayat;
    }

    private function catatLog(
        int $pelakuId,
        string $tindakan,
        Kelas $kelas,
        ?string $sebelum,
        string $sesudah,
        array $data,
    ): void {
        $log = new LogAktivitas([
            'pelaku_id' => $pelakuId,
            'jenis_tindakan' => $tindakan,
            'subjek_type' => Relation::getMorphAlias(Kelas::class),
            'subjek_id' => $kelas->id,
            'semester_id' => $kelas->semester_id,
            'status_sebelum' => $sebelum,
            'status_sesudah' => $sesudah,
            'data' => $data,
        ]);
        $log->created_at = now();

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan aktivitas kelas gagal.');
        }
    }

    private function pastikanAdminAktif(): User
    {
        $admin = Auth::user();
        abort_unless($admin?->role === User::ROLE_ADMIN && $admin->is_active, 403);

        return $admin;
    }

    private function kunciAdminAktif(): int
    {
        $admin = $this->pastikanAdminAktif();
        $id = DB::table('users')
            ->where('id', $admin->id)
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->sharedLock()
            ->value('id');
        abort_unless($id, 403);

        return (int) $id;
    }
}

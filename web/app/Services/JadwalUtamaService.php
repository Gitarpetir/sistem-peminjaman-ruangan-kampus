<?php

namespace App\Services;

use App\Exceptions\JadwalBentrok;
use App\Models\JadwalUtama;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataKuliah;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class JadwalUtamaService
{
    private const RELASI = [
        'kelas:id,semester_id,mata_kuliah_id,nama',
        'kelas.semester:id,tahun_akademik,jenis,tanggal_mulai,tanggal_selesai,aktif',
        'kelas.mataKuliah:id,kode,nama',
        'kelas.penugasanAktif.mahasiswa:id,username,name',
        'mataKuliah:id,kode,nama,sks,jenis',
        'ruangan:id,kode,nama,jenis',
    ];

    public function __construct(
        private readonly AturanOperasionalService $aturan,
        private readonly RangkaianPertemuanService $rangkaian,
    ) {}

    public function daftar(array $filter = []): LengthAwarePaginator
    {
        return JadwalUtama::query()
            ->terbaru()
            ->with(self::RELASI)
            ->when($filter['semester_id'] ?? null, fn (Builder $query, $id) => $query->whereRelation('kelas', 'semester_id', $id))
            ->when($filter['hari'] ?? null, fn (Builder $query, $hari) => $query->where('hari', $hari))
            ->when($filter['ruangan_id'] ?? null, fn (Builder $query, $id) => $query->where('ruangan_id', $id))
            ->when($filter['jenis_kegiatan'] ?? null, fn (Builder $query, $jenis) => $query->where('jenis_kegiatan', $jenis))
            ->when(filled($filter['q'] ?? null), fn (Builder $query) => $this->cariMataKuliahAtauKelas($query, $filter['q']))
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->paginate(15)
            ->appends($filter);
    }

    public function detail(int $id): JadwalUtama
    {
        return JadwalUtama::query()->with(self::RELASI)->findOrFail($id);
    }

    public function versiTerbaru(int $id): JadwalUtama
    {
        return JadwalUtama::query()->findOrFail($id)->versiTerbaru();
    }

    public function pilihanFilter(): array
    {
        return [
            'semesters' => Semester::query()
                ->orderByDesc('aktif')
                ->orderByDesc('tanggal_mulai')
                ->get(['id', 'tahun_akademik', 'jenis', 'aktif']),
            'ruangans' => Ruangan::query()->orderBy('jenis')->orderBy('nama')->get(['id', 'kode', 'nama', 'jenis', 'is_aktif']),
        ];
    }

    public function pilihanFormulir(): array
    {
        return [
            'kelasList' => Kelas::query()
                ->with([
                    'semester:id,tahun_akademik,jenis,aktif,tanggal_mulai,tanggal_selesai',
                    'mataKuliah:id,kode,nama,sks,jenis',
                    'mataKuliah.praktikum:id,kode,nama,sks,teori_id',
                ])
                ->whereHas('semester', fn (Builder $query) => $query->whereDate('tanggal_selesai', '>=', today('Asia/Makassar')))
                ->orderBy('semester_id')
                ->orderBy('mata_kuliah_id')
                ->orderBy('nama')
                ->get(),
            'ruangans' => Ruangan::query()
                ->where('is_aktif', true)
                ->orderBy('jenis')
                ->orderBy('nama')
                ->get(['id', 'kode', 'nama', 'jenis', 'kapasitas']),
        ];
    }

    public function bisaGantiKelas(JadwalUtama $jadwal): bool
    {
        return $this->rangkaian->bisaDisusunUlang($jadwal);
    }

    public function pratinjau(array $data): array
    {
        $kelas = Kelas::query()->with(['semester', 'mataKuliah'])->findOrFail($data['kelas_id']);
        $jadwal = JadwalUtama::query()->findOr($data['jadwal_id'] ?? null, fn () => new JadwalUtama);
        $ruangans = Ruangan::query()->where('is_aktif', true)->orderBy('id')->get();
        $mataKuliah = $this->mataKuliah($data, $kelas);
        [$jamMulai, $jamSelesai] = $this->jam($data, $mataKuliah);

        $jadwal->fill([
            'kelas_id' => $kelas->id,
            'mata_kuliah_id' => $mataKuliah->id,
            'jenis_kegiatan' => $data['jenis_kegiatan'],
            'ruangan_id' => $data['ruangan_id'] ?? null,
            'hari' => (int) $data['hari'],
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'berlaku_mulai' => $jadwal->exists ? $this->mulaiBerlakuSetelahDiubah($jadwal, $kelas->semester) : $this->mulaiBerlaku($kelas->semester),
            'berlaku_sampai' => $kelas->semester->tanggal_selesai,
        ]);

        $hasil = $this->rangkaian->periksa($jadwal, $kelas->semester);
        $pelanggaran = $ruangans->mapWithKeys(fn (Ruangan $ruangan) => [
            $ruangan->id => $this->aturan->pelanggaran($ruangan, $jadwal->hari, $jamMulai, $jamSelesai),
        ]);

        $ruangan = $ruangans->find($jadwal->ruangan_id);

        return [
            'jadwal' => $jadwal->setRelation('mataKuliah', $mataKuliah)->setRelation('kelas', $kelas),
            'ruangan' => $ruangan,
            'bisa_disimpan' => $ruangan !== null
                && $pelanggaran->get($ruangan->id) === []
                && $hasil['tanggal'] !== []
                && $hasil['bentrok']->isEmpty(),
            'tanggal' => $hasil['tanggal'],
            'bentrok' => $hasil['bentrok'],
            'masalah' => Arr::first($pelanggaran->get($jadwal->ruangan_id) ?? Arr::only($pelanggaran->first() ?? [], 'jam_mulai')),
            'status' => $pelanggaran->map(fn (array $masalah, int $id) => match (true) {
                isset($masalah['jam_mulai']) => '',
                $masalah !== [] => 'Tutup',
                in_array($id, $hasil['ruangan_terisi'], true) => 'Terisi',
                default => 'Kosong',
            }),
        ];
    }

    public function tambah(array $data): JadwalUtama
    {
        $semesterIds = $this->semesterTerkait([(int) $data['kelas_id']]);

        return DB::transaction(function () use ($data, $semesterIds) {
            $adminId = $this->kunciAdminAktif();
            [$kelas, $semester] = $this->kunciKelas((int) $data['kelas_id'], $semesterIds);
            $ruangan = $this->kunciRuangan([(int) $data['ruangan_id']])->first();

            $jadwal = new JadwalUtama([
                ...$this->isian($data, $kelas, $ruangan),
                'berlaku_mulai' => $this->mulaiBerlaku($semester),
                'berlaku_sampai' => $semester->tanggal_selesai,
                'dibuat_oleh' => $adminId,
            ]);
            abort_unless($jadwal->save(), 500);

            $this->rangkaian->buat($jadwal, $semester);
            $jadwal->load(self::RELASI);
            $this->catatLog($adminId, 'jadwal.dibuat', $jadwal, null, 'aktif', $this->ringkasan($jadwal));

            return $jadwal;
        });
    }

    public function kunciUntukImpor(int $semesterId, array $kelasIds): int
    {
        $adminId = $this->kunciAdminAktif();
        Semester::query()->whereKey($semesterId)->sharedLock()->firstOrFail();
        Kelas::query()->whereKey($kelasIds)->orderBy('id')->lockForUpdate()->get('id');
        Ruangan::query()->orderBy('id')->lockForUpdate()->get('id');

        return $adminId;
    }

    public function ubah(int $id, array $data): JadwalUtama
    {
        $kelasLamaId = JadwalUtama::query()->findOrFail($id)->kelas_id;
        $semesterIds = $this->semesterTerkait([$kelasLamaId, (int) $data['kelas_id']]);

        return DB::transaction(function () use ($id, $data, $semesterIds) {
            $adminId = $this->kunciAdminAktif();
            [$kelas, $semester] = $this->kunciKelas((int) $data['kelas_id'], $semesterIds);
            $jadwal = JadwalUtama::query()->lockForUpdate()->findOrFail($id);
            $ruangan = $this->kunciRuangan([$jadwal->ruangan_id, (int) $data['ruangan_id']])->find($data['ruangan_id']);
            $this->pastikanVersiTerbaru($jadwal);

            $dataLama = $this->ringkasan($jadwal);
            $jadwal->fill([
                ...$this->isian($data, $kelas, $ruangan),
                'berlaku_mulai' => $this->mulaiBerlakuSetelahDiubah($jadwal, $semester),
                'berlaku_sampai' => $semester->tanggal_selesai,
            ]);

            if ($jadwal->isClean()) {
                return $jadwal->load(self::RELASI);
            }

            $kolomBerubah = array_keys($jadwal->getDirty());
            $this->pastikanIdentitasBolehDiubah($jadwal);
            abort_unless($jadwal->save(), 500);

            $this->rangkaian->perbarui($jadwal, $semester);
            $jadwal->load(self::RELASI);
            $this->catatLog($adminId, 'jadwal.diubah', $jadwal, 'aktif', 'aktif', [
                ...$this->ringkasan($jadwal),
                'kolom_berubah' => $kolomBerubah,
                'sebelum' => $dataLama,
            ]);

            return $jadwal;
        });
    }

    public function hapus(int $id): void
    {
        $kelasId = JadwalUtama::query()->findOrFail($id)->kelas_id;
        $semesterIds = $this->semesterTerkait([$kelasId]);

        DB::transaction(function () use ($id, $kelasId, $semesterIds) {
            $adminId = $this->kunciAdminAktif();
            $this->kunciKelas($kelasId, $semesterIds);
            $jadwal = JadwalUtama::query()->lockForUpdate()->findOrFail($id);
            $this->pastikanVersiTerbaru($jadwal);

            abort_unless(
                $this->rangkaian->punyaPertemuanMendatang($jadwal),
                409,
                'Jadwal yang seluruh pertemuannya sudah berlangsung tidak dapat dihapus.',
            );
            abort_if(
                $jadwal->pengajuanPerubahan()->where('status', 'menunggu')->exists(),
                409,
                'Jadwal masih memiliki pengajuan perubahan permanen yang menunggu keputusan.',
            );

            $jadwal->load(self::RELASI);
            $this->rangkaian->semuaVersi($jadwal)->each(fn (JadwalUtama $versi) => abort_unless((bool) $versi->delete(), 500));
            $this->catatLog($adminId, 'jadwal.dihapus', $jadwal, 'aktif', 'dihapus', $this->ringkasan($jadwal));
        });
    }

    public function sesuaikanDenganSemester(Semester $semester, int $adminId): int
    {
        $jadwals = JadwalUtama::query()
            ->whereRelation('kelas', 'semester_id', $semester->id)
            ->terbaru()
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        $ruangans = $this->kunciRuangan($jadwals->pluck('ruangan_id')->all());
        $jadwals->load(self::RELASI);

        $bentrok = collect();
        foreach ($jadwals as $jadwal) {
            try {
                $this->sesuaikanJadwal($jadwal, $semester, $ruangans->find($jadwal->ruangan_id), $adminId);
            } catch (JadwalBentrok $exception) {
                $bentrok->push(...$exception->bentrok);
            }
        }

        if ($bentrok->isNotEmpty()) {
            throw new JadwalBentrok(
                $bentrok->unique()->sortBy(['tanggal', 'jam_mulai'])->values(),
                'Tanggal semester tidak dapat diubah karena sebagian jadwal akan bentrok dengan kegiatan lain.',
            );
        }

        return $jadwals->count();
    }

    private function sesuaikanJadwal(JadwalUtama $jadwal, Semester $semester, Ruangan $ruangan, int $adminId): void
    {
        $dataLama = $this->ringkasan($jadwal);
        $jadwal->fill([
            'berlaku_mulai' => $this->mulaiBerlakuSetelahDiubah($jadwal, $semester),
            'berlaku_sampai' => $semester->tanggal_selesai,
        ]);
        $kolomBerubah = array_keys($jadwal->getDirty());
        abort_unless($jadwal->save(), 500);

        $this->rangkaian->susunUlang($jadwal, $semester);
        abort_if(
            ! $ruangan->is_aktif && $this->rangkaian->punyaPertemuanMendatang($jadwal),
            409,
            "Tanggal semester tidak dapat diubah karena {$ruangan->nama} sedang nonaktif dan masih dipakai jadwal {$jadwal->mataKuliah->nama} ({$jadwal->kelas->nama}).",
        );

        if ($kolomBerubah !== []) {
            $this->catatLog($adminId, 'jadwal.diubah', $jadwal, 'aktif', 'aktif', [
                ...$this->ringkasan($jadwal),
                'kolom_berubah' => $kolomBerubah,
                'sebelum' => $dataLama,
            ], 'Penyesuaian tanggal semester');
        }
    }

    private function cariMataKuliahAtauKelas(Builder $query, string $kataKunci): void
    {
        $pola = '%'.strtr($kataKunci, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $query->where(fn (Builder $query) => $query
            ->whereHas('kelas', fn (Builder $kelas) => $kelas->whereRaw("nama LIKE ? ESCAPE '!'", [$pola]))
            ->orWhereHas('mataKuliah', fn (Builder $mataKuliah) => $mataKuliah
                ->whereRaw("(kode LIKE ? ESCAPE '!' OR nama LIKE ? ESCAPE '!')", [$pola, $pola])));
    }

    private function semesterTerkait(array $kelasIds): array
    {
        return Kelas::query()->whereKey($kelasIds)->pluck('semester_id')->unique()->sort()->values()->all();
    }

    private function kunciKelas(int $kelasId, array $semesterIds): array
    {
        $semesters = Semester::query()->whereKey($semesterIds)->orderBy('id')->sharedLock()->get();
        $kelas = Kelas::query()->lockForUpdate()->findOrFail($kelasId);
        $semester = $semesters->find($kelas->semester_id);
        abort_unless($semester, 409, 'Data kelas baru saja berubah. Muat ulang halaman, lalu coba lagi.');

        return [$kelas, $semester];
    }

    private function kunciRuangan(array $ruanganIds): Collection
    {
        return Ruangan::query()->whereKey(array_unique($ruanganIds))->orderBy('id')->lockForUpdate()->get();
    }

    private function isian(array $data, Kelas $kelas, Ruangan $ruangan): array
    {
        $mataKuliah = $this->mataKuliah($data, $kelas);
        [$jamMulai, $jamSelesai] = $this->jam($data, $mataKuliah);

        $pelanggaran = $this->aturan->pelanggaran($ruangan, (int) $data['hari'], $jamMulai, $jamSelesai);
        if ($pelanggaran !== []) {
            throw ValidationException::withMessages($pelanggaran);
        }

        return [
            'kelas_id' => $kelas->id,
            'mata_kuliah_id' => $mataKuliah->id,
            'jenis_kegiatan' => $data['jenis_kegiatan'],
            'ruangan_id' => $ruangan->id,
            'hari' => (int) $data['hari'],
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
        ];
    }

    private function jam(array $data, MataKuliah $mataKuliah): array
    {
        $jamMulai = $data['jam_mulai'].':00';

        return [
            $jamMulai,
            $data['jenis_kegiatan'] === 'kuliah'
                ? $this->aturan->jamSelesaiKuliah($jamMulai, $mataKuliah->sks)
                : $data['jam_selesai'].':00',
        ];
    }

    private function mataKuliah(array $data, Kelas $kelas): MataKuliah
    {
        $mataKuliahKelas = $kelas->mataKuliah;

        if ($data['jenis_kegiatan'] === 'kuliah') {
            return $mataKuliahKelas->jenis === 'teori'
                ? $mataKuliahKelas
                : throw ValidationException::withMessages(['jenis_kegiatan' => 'Kelas ini hanya memiliki kegiatan praktikum.']);
        }

        $praktikum = $mataKuliahKelas->jenis === 'praktikum' ? collect([$mataKuliahKelas]) : $mataKuliahKelas->praktikum;
        if (filled($data['mata_kuliah_id'] ?? null)) {
            $praktikum = $praktikum->where('id', (int) $data['mata_kuliah_id']);
        }

        return match ($praktikum->count()) {
            1 => $praktikum->first(),
            0 => throw ValidationException::withMessages(['jenis_kegiatan' => 'Mata kuliah kelas ini tidak memiliki praktikum yang sesuai.']),
            default => throw ValidationException::withMessages(['mata_kuliah_id' => 'Pilih praktikum yang akan dijadwalkan.']),
        };
    }

    private function mulaiBerlaku(Semester $semester): string
    {
        return max($semester->tanggal_mulai->toDateString(), today('Asia/Makassar')->toDateString());
    }

    private function mulaiBerlakuSetelahDiubah(JadwalUtama $jadwal, Semester $semester): string
    {
        $mulaiLama = $jadwal->berlaku_mulai->toDateString();
        $mulaiSemester = $semester->tanggal_mulai->toDateString();
        $hariIni = today('Asia/Makassar')->toDateString();

        return match (true) {
            $jadwal->menggantikan_id !== null => max($mulaiLama, $mulaiSemester),
            $mulaiSemester > $hariIni => $mulaiSemester,
            $mulaiLama > $hariIni => $hariIni,
            default => max($mulaiLama, $mulaiSemester),
        };
    }

    private function pastikanIdentitasBolehDiubah(JadwalUtama $jadwal): void
    {
        abort_if(
            $jadwal->isDirty(['kelas_id', 'mata_kuliah_id', 'jenis_kegiatan']) && ! $this->rangkaian->bisaDisusunUlang($jadwal),
            409,
            'Kelas dan jenis kegiatan tidak dapat diubah karena jadwal sudah memiliki riwayat pertemuan.',
        );
    }

    private function pastikanVersiTerbaru(JadwalUtama $jadwal): void
    {
        abort_if(
            $jadwal->pengganti()->withTrashed()->exists(),
            409,
            'Jadwal ini sudah digantikan oleh perubahan permanen.',
        );
    }

    private function ringkasan(JadwalUtama $jadwal): array
    {
        return [
            'kelas_id' => $jadwal->kelas_id,
            'kelas' => $jadwal->kelas->nama,
            'kode_mata_kuliah' => $jadwal->mataKuliah->kode,
            'mata_kuliah' => $jadwal->mataKuliah->nama,
            'jenis_kegiatan' => $jadwal->jenis_kegiatan,
            'ruangan' => $jadwal->ruangan->nama,
            'hari' => $jadwal->hari,
            'jam_mulai' => $jadwal->jam_mulai,
            'jam_selesai' => $jadwal->jam_selesai,
            'berlaku_mulai' => $jadwal->berlaku_mulai->toDateString(),
            'berlaku_sampai' => $jadwal->berlaku_sampai->toDateString(),
        ];
    }

    private function catatLog(int $pelakuId, string $tindakan, JadwalUtama $jadwal, ?string $sebelum, string $sesudah, array $data, ?string $alasan = null): void
    {
        $log = new LogAktivitas([
            'pelaku_id' => $pelakuId,
            'jenis_tindakan' => $tindakan,
            'subjek_type' => Relation::getMorphAlias(JadwalUtama::class),
            'subjek_id' => $jadwal->id,
            'ruangan_id' => $jadwal->ruangan_id,
            'semester_id' => $jadwal->kelas->semester_id,
            'status_sebelum' => $sebelum,
            'status_sesudah' => $sesudah,
            'alasan' => $alasan,
            'data' => $data,
        ]);
        $log->created_at = now();

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan aktivitas jadwal gagal.');
        }
    }

    private function kunciAdminAktif(): int
    {
        $adminId = User::query()
            ->whereKey(Auth::id())
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->sharedLock()
            ->value('id');
        abort_unless($adminId, 403);

        return $adminId;
    }
}

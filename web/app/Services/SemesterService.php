<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SemesterService
{
    public function __construct(
        private readonly PenugasanPjService $pj,
        private readonly JadwalUtamaService $jadwal,
    ) {}

    public function daftar(): LengthAwarePaginator
    {
        $this->pastikanAdminAktif();

        return Semester::query()
            ->withCount('kelas')
            ->orderByDesc('aktif')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function aktif(): ?Semester
    {
        $this->pastikanAdminAktif();

        return Semester::query()->withCount('kelas')->where('aktif', 1)->first();
    }

    public function detail(int $id): Semester
    {
        $this->pastikanAdminAktif();

        return Semester::query()->withCount('kelas')->findOrFail($id);
    }

    public function dampakPergantian(?Semester $semesterAktif): array
    {
        $this->pastikanAdminAktif();
        if ($semesterAktif === null) {
            return ['pj_aktif' => 0, 'pengajuan_menunggu' => 0];
        }

        return [
            'pj_aktif' => PenugasanPj::query()
                ->where('aktif', 1)
                ->whereNull('berakhir_pada')
                ->whereRelation('kelas', 'semester_id', $semesterAktif->id)
                ->count(),
            'pengajuan_menunggu' => PengajuanPj::query()
                ->where('status', 'menunggu')
                ->whereRelation('kelas', 'semester_id', $semesterAktif->id)
                ->count(),
        ];
    }

    public function simpan(array $data, ?int $id = null): Semester
    {
        $aktifkan = (bool) ($data['aktifkan'] ?? false);
        $fields = [
            'tahun_akademik' => $data['tahun_akademik'],
            'jenis' => $data['jenis'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
        ];

        try {
            return DB::transaction(function () use ($fields, $id, $aktifkan) {
                $adminId = $this->kunciAdminAktif();
                $semester = $id === null
                    ? new Semester(['aktif' => null])
                    : Semester::query()->lockForUpdate()->findOrFail($id);

                $sebelum = $id === null ? null : $this->statusLabel($semester);
                $dataLama = $id === null ? null : [
                    'tahun_akademik' => $semester->tahun_akademik,
                    'jenis' => $semester->jenis,
                    'tanggal_mulai' => $semester->tanggal_mulai?->format('Y-m-d'),
                    'tanggal_selesai' => $semester->tanggal_selesai?->format('Y-m-d'),
                ];

                $semester->fill($fields);
                $kolomBerubah = array_keys($semester->getDirty());
                abort_unless($semester->save(), 500);

                $tanggalBerubah = $id !== null && array_intersect($kolomBerubah, ['tanggal_mulai', 'tanggal_selesai']) !== [];
                $jumlahJadwal = $tanggalBerubah ? $this->jadwal->sesuaikanDenganSemester($semester, $adminId) : 0;

                if ($kolomBerubah !== []) {
                    $this->catatLog(
                        pelakuId: $adminId,
                        tindakan: $id === null ? 'semester.dibuat' : 'semester.diubah',
                        semester: $semester,
                        sebelum: $sebelum,
                        sesudah: $this->statusLabel($semester),
                        data: [
                            'tahun_akademik' => $semester->tahun_akademik,
                            'jenis' => $semester->jenis,
                            'tanggal_mulai' => $semester->tanggal_mulai?->format('Y-m-d'),
                            'tanggal_selesai' => $semester->tanggal_selesai?->format('Y-m-d'),
                            'kolom_berubah' => $kolomBerubah,
                            ...($dataLama !== null ? ['sebelum' => $dataLama] : []),
                            ...($jumlahJadwal > 0 ? ['jadwal_disesuaikan' => $jumlahJadwal] : []),
                        ],
                    );
                }

                if ($id === null && $aktifkan) {
                    $this->jalankanAktivasi($semester->id, null, false, $adminId);
                    $semester->refresh();
                }

                return $semester->loadCount('kelas')->setAttribute('jadwal_disesuaikan', $jumlahJadwal);
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'tahun_akademik' => 'Kombinasi tahun akademik dan jenis semester sudah terdaftar.',
            ]);
        }
    }

    public function aktifkan(int $semesterId, ?int $semesterLamaId = null, bool $periksaSemesterLama = false): Semester
    {
        return DB::transaction(function () use ($semesterId, $semesterLamaId, $periksaSemesterLama) {
            $adminId = $this->kunciAdminAktif();
            $this->jalankanAktivasi($semesterId, $semesterLamaId, $periksaSemesterLama, $adminId);

            return Semester::query()->withCount('kelas')->findOrFail($semesterId);
        });
    }

    private function jalankanAktivasi(
        int $semesterId,
        ?int $semesterLamaId,
        bool $periksaSemesterLama,
        int $adminId,
    ): void {
        if ($periksaSemesterLama && $semesterLamaId !== null) {
            $semesters = DB::table('semester')
                ->whereIn('id', [$semesterLamaId, $semesterId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            abort_unless($semesters->has($semesterLamaId) && $semesters->has($semesterId), 404);
            if ($semesters[$semesterId]->aktif) {
                return;
            }

            $this->pj->gantiSemester($semesterLamaId, $semesterId);
            $this->catatAktivasi($adminId, $semesterId, $semesterLamaId);

            return;
        }

        $rows = DB::table('semester')
            ->where('id', $semesterId)
            ->orWhere('aktif', 1)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        abort_unless($rows->has($semesterId), 404);

        if ($rows[$semesterId]->aktif) {
            return;
        }

        $aktifSaatIni = $rows->first(fn (object $row): bool => (int) $row->aktif === 1);
        if ($aktifSaatIni !== null) {
            abort_if($periksaSemesterLama, 409, 'Semester aktif sudah berubah.');

            $this->pj->gantiSemester((int) $aktifSaatIni->id, $semesterId);
            $this->catatAktivasi($adminId, $semesterId, (int) $aktifSaatIni->id);

            return;
        }

        DB::table('semester')->where('id', $semesterId)->update([
            'aktif' => 1,
            'updated_at' => now(),
        ]);

        $this->catatAktivasi($adminId, $semesterId, null);
    }

    private function catatAktivasi(int $adminId, int $semesterId, ?int $semesterSebelumnyaId): void
    {
        $semester = Semester::findOrFail($semesterId);

        $this->catatLog(
            pelakuId: $adminId,
            tindakan: 'semester.diaktifkan',
            semester: $semester,
            sebelum: 'nonaktif',
            sesudah: 'aktif',
            data: [
                'tahun_akademik' => $semester->tahun_akademik,
                'jenis' => $semester->jenis,
                'semester_sebelumnya_id' => $semesterSebelumnyaId,
            ],
        );
    }

    private function catatLog(
        int $pelakuId,
        string $tindakan,
        Semester $semester,
        ?string $sebelum,
        string $sesudah,
        array $data,
    ): void {
        $log = new LogAktivitas([
            'pelaku_id' => $pelakuId,
            'jenis_tindakan' => $tindakan,
            'subjek_type' => Relation::getMorphAlias(Semester::class),
            'subjek_id' => $semester->id,
            'semester_id' => $semester->id,
            'status_sebelum' => $sebelum,
            'status_sesudah' => $sesudah,
            'data' => $data,
        ]);
        $log->created_at = now();

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan aktivitas semester gagal.');
        }
    }

    private function statusLabel(Semester $semester): string
    {
        return $semester->aktif === 1 ? 'aktif' : 'nonaktif';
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

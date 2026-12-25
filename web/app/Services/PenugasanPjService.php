<?php

namespace App\Services;

use App\Events\AktivitasPj;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PenugasanPjService
{
    public const LOG_BELUM_TERSEDIA = 'Pencatatan aktivitas belum tersedia. Perubahan penugasan dan riwayat PJ belum dapat digunakan.';

    public function __construct(private readonly TransaksiPermanenService $permanen) {}

    public function logTersedia(): bool
    {
        return Schema::hasColumns('log_aktivitas', [
            'id', 'pelaku_id', 'jenis_tindakan', 'subjek_type', 'subjek_id', 'pengguna_terkait_id',
            'semester_id', 'status_sebelum', 'status_sesudah', 'alasan', 'data', 'created_at',
        ]);
    }

    public function ajukan(int $kelasId): int
    {
        return DB::transaction(function () use ($kelasId) {
            $id = $this->pelaku('mahasiswa');
            $kelas = $this->kunciKelas($kelasId);
            $this->pastikanKelasBisaMenerimaPj($kelas);
            $duplikat = DB::table('pengajuan_pj')->where('kelas_id', $kelasId)
                ->where('mahasiswa_id', $id)->where('status', 'menunggu')->lockForUpdate()->first();
            abort_if($duplikat, 409, 'Pengajuan Anda masih menunggu.');

            $now = now();
            $pengajuan = DB::table('pengajuan_pj')->insertGetId([
                'mahasiswa_id' => $id, 'kelas_id' => $kelasId, 'status' => 'menunggu',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            event(new AktivitasPj('pj.diajukan', $id, $id, $kelasId, $kelas->semester_id,
                $pengajuan, null, null, 'menunggu', null, $now->toDateTimeString()));

            return $pengajuan;
        });
    }

    public function batalkan(int $pengajuanId): void
    {
        $this->proses($pengajuanId, 'dibatalkan');
    }

    public function tolak(int $pengajuanId, ?string $alasan = null): void
    {
        $this->proses($pengajuanId, 'ditolak', $alasan);
    }

    public function setujui(int $pengajuanId): void
    {
        $this->proses($pengajuanId, 'disetujui');
    }

    private function proses(int $id, string $status, ?string $alasan = null): void
    {
        DB::transaction(function () use ($id, $status, $alasan) {
            $batal = $status === 'dibatalkan';
            $pelaku = $this->pelaku($batal ? 'mahasiswa' : 'admin');
            $kelasId = DB::table('pengajuan_pj')->where('id', $id)->value('kelas_id');
            abort_unless($kelasId, 404);
            $kelas = $this->kunciKelas($kelasId);
            $menunggu = DB::table('pengajuan_pj')->where('kelas_id', $kelasId)
                ->where('status', 'menunggu')->orderBy('id')->lockForUpdate()->get();
            $pilihan = $menunggu->firstWhere('id', $id);
            abort_unless($pilihan, 409, 'Pengajuan tidak lagi menunggu.');
            abort_if($batal && $pilihan->mahasiswa_id !== $pelaku, 403);

            if ($status !== 'disetujui') {
                $this->ubahStatus($kelas, $pilihan, $status, $pelaku, $alasan);

                return;
            }

            $this->pastikanKelasBisaMenerimaPj($kelas);
            $calon = DB::table('users')->where('id', $pilihan->mahasiswa_id)
                ->where('role', 'mahasiswa')->where('is_active', true)->sharedLock()->first(['id']);
            abort_unless($calon, 409, 'Akun mahasiswa tidak aktif.');
            $now = now();
            $penugasan = DB::table('penugasan_pj')->insertGetId([
                'kelas_id' => $kelasId, 'mahasiswa_id' => $pilihan->mahasiswa_id,
                'pengajuan_id' => $id, 'mulai_pada' => $now, 'aktif' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->ubahStatus($kelas, $pilihan, $status, $pelaku, null, $penugasan);
            foreach ($menunggu as $lain) {
                if ($lain->id !== $id) {
                    $this->ubahStatus($kelas, $lain, 'ditolak', null, 'PJ lain sudah disetujui untuk kelas ini.');
                }
            }
        });
    }

    private function ubahStatus(object $kelas, object $pengajuan, string $status, ?int $pelaku,
        ?string $alasan, ?int $penugasan = null): void
    {
        $now = now();
        $batal = $status === 'dibatalkan';
        $jumlah = DB::table('pengajuan_pj')->where('id', $pengajuan->id)->where('status', 'menunggu')
            ->update([
                'status' => $status, 'alasan' => $alasan, 'updated_at' => $now,
                'diputuskan_oleh' => $batal ? null : $pelaku,
                'diputuskan_pada' => $batal ? null : $now,
            ]);
        abort_unless($jumlah === 1, 409);
        event(new AktivitasPj('pj.'.$status, $pelaku, $pengajuan->mahasiswa_id, $kelas->id,
            $kelas->semester_id, $pengajuan->id, $penugasan, 'menunggu', $status, $alasan, $now->toDateTimeString()));
    }

    public function mundur(int $penugasanId, bool $konfirmasi): void
    {
        if (! $konfirmasi) {
            throw ValidationException::withMessages(['konfirmasi' => 'Konfirmasikan pengunduran diri Anda.']);
        }
        $this->akhiri($penugasanId, 'mundur');
    }

    public function cabut(int $penugasanId, ?string $alasan = null): void
    {
        $this->akhiri($penugasanId, 'dicabut', $alasan);
    }

    private function akhiri(int $id, string $jenis, ?string $alasan = null): void
    {
        DB::transaction(function () use ($id, $jenis, $alasan) {
            $mundur = $jenis === 'mundur';
            $pelaku = $this->pelaku($mundur ? 'mahasiswa' : 'admin');
            $kelasId = DB::table('penugasan_pj')->where('id', $id)->value('kelas_id');
            abort_unless($kelasId, 404);
            $kelas = $this->kunciKelas($kelasId);
            $pj = DB::table('penugasan_pj')->where('kelas_id', $kelasId)->where('aktif', 1)
                ->lockForUpdate()->find($id);
            abort_unless($pj, 409, 'Penugasan sudah berakhir.');
            abort_if($mundur && $pj->mahasiswa_id !== $pelaku, 403);

            $this->tutupPenugasan($kelas, $pj, $jenis, $pelaku, $alasan);
        });
    }

    private function tutupPenugasan(object $kelas, object $pj, string $jenis, int $pelaku, ?string $alasan): void
    {
        $now = now();
        $jumlah = DB::table('penugasan_pj')->where('id', $pj->id)->where('aktif', 1)->update([
            'aktif' => null, 'berakhir_pada' => $now, 'alasan_berakhir' => $jenis,
            'diakhiri_oleh' => $pelaku, 'updated_at' => $now,
        ]);
        abort_unless($jumlah === 1, 409);
        $this->permanen->batalkanMilikPj($pj->mahasiswa_id, $kelas->id, $pelaku, 'Tugas PJ kelas ini sudah berakhir.');
        event(new AktivitasPj('pj.'.$jenis, $pelaku, $pj->mahasiswa_id, $kelas->id, $kelas->semester_id,
            $pj->pengajuan_id, $pj->id, 'aktif', $jenis, $alasan, $now->toDateTimeString()));
    }

    /** Issue #5 mengirim semester asal yang dilihat admin agar permintaan lama tidak mengaktifkan ulang semester. */
    public function gantiSemester(int $semesterLamaId, int $semesterBaruId): void
    {
        DB::transaction(function () use ($semesterLamaId, $semesterBaruId) {
            $admin = $this->pelaku('admin');
            $semester = DB::table('semester')->whereIn('id', [$semesterLamaId, $semesterBaruId])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($semester->has($semesterLamaId) && $semester->has($semesterBaruId), 404);
            if ($semester[$semesterBaruId]->aktif) {
                return;
            }
            abort_unless($semester[$semesterLamaId]->aktif, 409, 'Semester aktif sudah berubah.');

            $kelasLama = DB::table('kelas')->where('semester_id', $semesterLamaId)
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $alasan = 'Semester berganti.';
            $penugasan = DB::table('penugasan_pj')->whereIn('kelas_id', $kelasLama->keys())
                ->where('aktif', 1)->orderBy('id')->lockForUpdate()->get();
            foreach ($penugasan as $pj) {
                $this->tutupPenugasan($kelasLama[$pj->kelas_id], $pj, 'semester_berganti', $admin, $alasan);
            }

            $tertunda = DB::table('pengajuan_pj')->whereIn('kelas_id', $kelasLama->keys())
                ->where('status', 'menunggu')->orderBy('id')->lockForUpdate()->get();
            foreach ($tertunda as $pengajuan) {
                $this->ubahStatus($kelasLama[$pengajuan->kelas_id], $pengajuan, 'dibatalkan', $admin, $alasan);
            }

            // Lepaskan batas unik semester aktif sebelum mengaktifkan semester tujuan.
            $now = now();
            DB::table('semester')->where('id', $semesterLamaId)->update(['aktif' => null, 'updated_at' => $now]);
            DB::table('semester')->where('id', $semesterBaruId)->update(['aktif' => 1, 'updated_at' => $now]);
        });
    }

    public function riwayat(?int $semesterId = null, ?int $mahasiswaId = null, ?string $cari = null): LengthAwarePaginator
    {
        $role = Auth::user()?->role;
        abort_unless(in_array($role, ['admin', 'mahasiswa'], true), 403);
        $pelaku = $this->pelaku($role);
        if ($role === 'mahasiswa') {
            abort_if($mahasiswaId !== null && $mahasiswaId !== $pelaku, 403);
            $mahasiswaId = $pelaku;
        }

        return DB::table('log_aktivitas')->where('jenis_tindakan', 'like', 'pj.%')
            ->when($semesterId !== null, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($mahasiswaId !== null, fn ($q) => $q->where('pengguna_terkait_id', $mahasiswaId))
            ->when(filled($cari), fn ($q) => $q->whereIn('pengguna_terkait_id', DB::table('users')->select('id')
                ->whereRaw("(name LIKE ? ESCAPE '!' OR username LIKE ? ESCAPE '!')", array_fill(0, 2, $this->polaCari($cari)))))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(25);
    }

    private function polaCari(string $cari): string
    {
        return '%'.strtr($cari, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    private function pelaku(string $role): int
    {
        $user = Auth::user();
        abort_unless($user?->role === $role && $user->is_active, 403);
        $id = DB::table('users')->where('id', $user->id)->where('role', $role)
            ->where('is_active', true)->sharedLock()->value('id');
        abort_unless($id, 403);
        abort_unless($this->logTersedia(), 503, self::LOG_BELUM_TERSEDIA);

        return $id;
    }

    // Semua perubahan mengunci semester lalu kelas, termasuk saat belum ada baris PJ.
    private function kunciKelas(int $id): object
    {
        $semester = DB::table('kelas')->where('id', $id)->value('semester_id');
        abort_unless($semester, 404);
        $aktif = DB::table('semester')->where('id', $semester)->where('aktif', 1)->sharedLock()->first();
        abort_unless($aktif, 409, 'Semester tidak aktif.');
        $kelas = DB::table('kelas')->where('semester_id', $semester)->lockForUpdate()->find($id);
        abort_unless($kelas, 409, 'Kelas sudah berubah.');

        return $kelas;
    }

    private function pastikanKelasBisaMenerimaPj(object $kelas): void
    {
        $jenis = DB::table('mata_kuliah')->where('id', $kelas->mata_kuliah_id)
            ->sharedLock()->value('jenis');
        abort_unless($jenis === 'teori', 422, 'PJ praktikum mengikuti PJ kelas teori. Ajukan atau setujui PJ melalui kelas teori.');

        $pj = DB::table('penugasan_pj')->where('kelas_id', $kelas->id)->where('aktif', 1)
            ->lockForUpdate()->first();
        abort_if($pj, 409, 'Kelas sudah memiliki PJ aktif.');
    }
}

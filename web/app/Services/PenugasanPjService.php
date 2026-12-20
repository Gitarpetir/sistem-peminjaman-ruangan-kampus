<?php

namespace App\Services;

use App\Events\AktivitasPj;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenugasanPjService
{
    public function ajukan(int $kelasId): int
    {
        return DB::transaction(function () use ($kelasId) {
            $id = $this->pelaku('mahasiswa');
            $kelas = $this->kunciKelas($kelasId);
            $this->pastikanKosong($kelasId);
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

            $this->pastikanKosong($kelasId);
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

            $now = now();
            DB::table('penugasan_pj')->where('id', $id)->update([
                'aktif' => null, 'berakhir_pada' => $now, 'alasan_berakhir' => $jenis,
                'diakhiri_oleh' => $pelaku, 'updated_at' => $now,
            ]);
            event(new AktivitasPj('pj.'.$jenis, $pelaku, $pj->mahasiswa_id, $kelasId, $kelas->semester_id,
                $pj->pengajuan_id, $id, 'aktif', $jenis, $alasan, $now->toDateTimeString()));
        });
    }

    private function pelaku(string $role): int
    {
        $user = Auth::user();
        abort_unless($user?->role === $role && $user->is_active, 403);
        $id = DB::table('users')->where('id', $user->id)->where('role', $role)
            ->where('is_active', true)->sharedLock()->value('id');
        abort_unless($id, 403);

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

    private function pastikanKosong(int $kelasId): void
    {
        $pj = DB::table('penugasan_pj')->where('kelas_id', $kelasId)->where('aktif', 1)
            ->lockForUpdate()->first();
        abort_if($pj, 409, 'Kelas sudah memiliki PJ aktif.');
    }
}

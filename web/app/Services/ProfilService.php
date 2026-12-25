<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\PenugasanPj;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use SensitiveParameter;

class ProfilService
{
    private const BATAS_PERCOBAAN = 5;

    private const LABEL_USERNAME = [
        User::ROLE_ADMIN => 'Nama pengguna',
        User::ROLE_DOSEN => 'NIP',
        User::ROLE_MAHASISWA => 'NIM',
    ];

    public function __construct(private readonly AksesPjService $aksesPj) {}

    public function data(User $pengguna): array
    {
        $mahasiswa = $pengguna->role === User::ROLE_MAHASISWA;

        return array_filter([
            self::LABEL_USERNAME[$pengguna->role] => $pengguna->username,
            'Email' => $pengguna->email ?? 'Belum ada',
            'Angkatan' => $mahasiswa ? $pengguna->profilMahasiswa?->angkatan : null,
            'PJ untuk kelas' => $mahasiswa ? $this->kelasPj() : null,
        ]);
    }

    public function gantiKataSandi(User $pengguna, #[SensitiveParameter] string $lama, #[SensitiveParameter] string $baru): void
    {
        $kunci = "ganti-kata-sandi:{$pengguna->id}";
        $this->pastikanBelumDibatasi($kunci);

        DB::transaction(function () use ($pengguna, $lama, $baru, $kunci) {
            $tersimpan = User::query()->whereKey($pengguna->id)->where('is_active', true)->lockForUpdate()->value('password');
            abort_unless($tersimpan, 403);

            if (! Hash::check($lama, $tersimpan)) {
                RateLimiter::hit($kunci);
                $this->gagal('Kata sandi sekarang belum benar.');
            }

            abort_unless($pengguna->forceFill(['password' => $baru])->save(), 500);
            $this->catatLog($pengguna);
        });

        RateLimiter::clear($kunci);
    }

    private function kelasPj(): string
    {
        return $this->aksesPj->penugasan()
            ->map(fn (PenugasanPj $penugasan) => "{$penugasan->kelas->mataKuliah->nama}, {$penugasan->kelas->nama}")
            ->implode("\n");
    }

    private function pastikanBelumDibatasi(string $kunci): void
    {
        if (RateLimiter::tooManyAttempts($kunci, self::BATAS_PERCOBAAN)) {
            $this->gagal('Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');
        }
    }

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['current_password' => $pesan])->redirectTo(route('profil.index'));
    }

    private function catatLog(User $pengguna): void
    {
        $log = new LogAktivitas([
            'pelaku_id' => $pengguna->id,
            'jenis_tindakan' => 'akun.kata_sandi_diganti',
            'subjek_type' => Relation::getMorphAlias(User::class),
            'subjek_id' => $pengguna->id,
            'pengguna_terkait_id' => $pengguna->id,
        ]);
        $log->created_at = now();

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan aktivitas akun gagal.');
        }
    }
}

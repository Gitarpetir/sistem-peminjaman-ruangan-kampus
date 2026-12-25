<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

class TautanKataSandiService
{
    public static function urlAktivasi(#[SensitiveParameter] string $token): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $parts = parse_url($base);
        if (empty($parts['host']) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new \LogicException('Konfigurasi app.url harus berupa URL dasar HTTP atau HTTPS yang valid.');
        }

        return $base.route('password.setup', ['token' => $token], absolute: false);
    }

    public function terbitkan(int $mahasiswaId): array
    {
        return DB::transaction(function () use ($mahasiswaId) {
            $adminId = $this->adminAktif();
            $mahasiswa = $this->calonAktivasi()->lockForUpdate()->find($mahasiswaId);
            abort_unless($mahasiswa, 422, 'Akun tidak memenuhi syarat aktivasi.');

            return $this->buatTautan($mahasiswa, $adminId);
        });
    }

    /** Hanya akun yang memenuhi syarat yang masuk rekap penerbitan untuk Issue #5. */
    public function terbitkanAngkatan(int $angkatan): array
    {
        return DB::transaction(function () use ($angkatan) {
            $adminId = $this->adminAktif();
            $anggota = DB::table('profil_mahasiswa')->select('user_id')->where('angkatan', $angkatan);

            return $this->calonAktivasi()->whereIn('id', $anggota)
                ->orderBy('id')->lockForUpdate()->get()
                ->map(fn ($mahasiswa) => $this->buatTautan($mahasiswa, $adminId))
                ->all();
        });
    }

    private function adminAktif(): int
    {
        $admin = Auth::user();
        abort_unless($admin?->role === 'admin' && $admin->is_active, 403);

        $id = DB::table('users')->where('id', $admin->id)
            ->where('role', 'admin')->where('is_active', true)->sharedLock()->value('id');
        abort_unless($id, 403);

        return $id;
    }

    private function calonAktivasi(): Builder
    {
        return DB::table('users')->select('id', 'username', 'name')
            ->where('role', 'mahasiswa')->where('is_active', true)->whereNull('password');
    }

    /** Dipanggil setelah akun dikunci. Tautan lengkap hanya untuk ekspor saat penerbitan. */
    private function buatTautan(object $mahasiswa, int $adminId): array
    {
        $now = now();
        DB::table('tautan_kata_sandi')->where('user_id', $mahasiswa->id)
            ->whereNull('dicabut_pada')->whereNull('dipakai_pada')
            ->update(['dicabut_pada' => $now, 'updated_at' => $now]);

        $token = bin2hex(random_bytes(32));
        DB::table('tautan_kata_sandi')->insert([
            'user_id' => $mahasiswa->id,
            'dibuat_oleh' => $adminId,
            'token_hash' => hash('sha256', $token),
            'kedaluwarsa_pada' => $now->copy()->addHours(24),
            'maks_pemakaian' => 1,
            'jumlah_pemakaian' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'NIM' => $mahasiswa->username,
            'Nama' => $mahasiswa->name,
            'Tautan Atur Kata Sandi' => self::urlAktivasi($token),
            'Status' => 'Belum diaktivasi',
        ];
    }

    private function tautanValid(string $hash): Builder
    {
        return DB::table('tautan_kata_sandi')->where('token_hash', $hash)
            ->whereNull('dicabut_pada')->whereNull('dipakai_pada')
            ->where('maks_pemakaian', 1)->where('jumlah_pemakaian', 0)
            ->where('kedaluwarsa_pada', '>', now());
    }

    public function periksa(#[SensitiveParameter] string $token): object
    {
        $pemilik = $this->tautanValid(hash('sha256', $token))->select('user_id');
        $mahasiswa = $this->calonAktivasi()->whereIn('id', $pemilik)->first();
        abort_unless($mahasiswa, 410, 'Tautan aktivasi tidak berlaku.');

        return $mahasiswa;
    }

    public function aktifkan(#[SensitiveParameter] string $token, #[SensitiveParameter] string $password): void
    {
        $hash = hash('sha256', $token);
        $userId = $this->tautanValid($hash)->value('user_id');
        abort_unless($userId, 410, 'Tautan aktivasi tidak berlaku.');

        DB::transaction(function () use ($hash, $userId, $password) {
            // Urutan kunci sama dengan penerbitan ulang. Baca ulang setelah menunggu kunci.
            $akun = $this->calonAktivasi()->where('id', $userId);
            abort_unless((clone $akun)->lockForUpdate()->first(), 410, 'Tautan aktivasi tidak berlaku.');
            $tautan = $this->tautanValid($hash)->where('user_id', $userId)->lockForUpdate()->first();
            abort_unless($tautan, 410, 'Tautan aktivasi tidak berlaku.');

            $saved = $akun->update(['password' => Hash::make($password), 'updated_at' => now()]);
            abort_unless($saved === 1, 410, 'Tautan aktivasi tidak berlaku.');

            // Jika waktu habis selama hashing, batalkan juga penyimpanan kata sandi.
            $used = $this->tautanValid($hash)->where('user_id', $userId)->update([
                'jumlah_pemakaian' => 1,
                'dipakai_pada' => now(),
                'updated_at' => now(),
            ]);
            abort_unless($used === 1, 410, 'Tautan aktivasi tidak berlaku.');
        });
    }
}

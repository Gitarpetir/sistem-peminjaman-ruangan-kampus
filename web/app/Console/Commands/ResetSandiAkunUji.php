<?php

namespace App\Console\Commands;

use App\Console\Concerns\AkunUjiLokal;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SensitiveParameter;

final class ResetSandiAkunUji extends Command
{
    use AkunUjiLokal;

    protected $signature = 'lokal:reset-sandi-uji';

    protected $description = 'Ganti kata sandi empat akun fiktif AkunAutentikasiLokalSeeder';

    public function handle(): int
    {
        try {
            $this->pastikanLokal();
            $tujuan = $this->verifikasiTujuan();
            if (! $this->confirm("Ganti kata sandi empat akun uji di {$tujuan}?", false)) {
                $this->warn('Dibatalkan tanpa perubahan.');

                return self::SUCCESS;
            }

            $hash = $this->mintaKataSandi($this);
            if ($tujuan !== $this->verifikasiTujuan()) {
                throw new RuntimeException('Tujuan database berubah.');
            }
            $this->simpan($hash);
        } catch (QueryException) {
            // Pesan asli dapat memuat parameter SQL.
            $this->error('Operasi database gagal. Reset dibatalkan.');

            return self::FAILURE;
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Kata sandi keempat akun uji berhasil diubah.');

        return self::SUCCESS;
    }

    private function simpan(#[SensitiveParameter] array $hash): void
    {
        DB::transaction(function () use ($hash) {
            foreach (self::AKUN as $key => [$username, $nama, $role]) {
                $user = DB::table('users')->where('username', $username)->lockForUpdate()
                    ->first(['id', 'username', 'name', 'email', 'role']);
                if (! $user || $user->username !== $username || $user->name !== $nama
                    || $user->email !== $key.'.uji@example.test' || $user->role !== $role) {
                    throw new RuntimeException("Identitas {$nama} tidak sesuai. Seluruh reset dibatalkan.");
                }

                if (DB::table('users')->where('id', $user->id)->update(['password' => $hash[$key]]) !== 1) {
                    throw new RuntimeException('Perubahan tidak lengkap. Seluruh reset dibatalkan.');
                }
            }
        });
    }
}

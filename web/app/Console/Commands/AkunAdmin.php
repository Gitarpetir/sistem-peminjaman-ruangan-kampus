<?php

namespace App\Console\Commands;

use App\Console\Concerns\MintaKataSandi;
use App\Models\User;
use App\Services\AkunAdminService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

final class AkunAdmin extends Command
{
    use MintaKataSandi;

    protected $signature = 'admin:akun';

    protected $description = 'Buat akun Admin Prodi atau ganti kata sandinya';

    public function handle(AkunAdminService $akun): int
    {
        try {
            $username = trim((string) $this->ask('Nama pengguna admin'));
            $admin = $akun->cari($username);

            return $admin ? $this->gantiKataSandi($akun, $admin) : $this->buat($akun, $username);
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }
    }

    private function buat(AkunAdminService $akun, string $username): int
    {
        $akun->periksaIdentitas(['username' => $username]);
        $identitas = $akun->periksaIdentitas([
            'username' => $username,
            'name' => trim((string) $this->ask('Nama lengkap')),
            'email' => trim((string) $this->ask('Email (boleh kosong)')) ?: null,
        ]);
        $akun->buat([...$identitas, ...$this->kataSandi()]);
        $this->info("Akun admin {$username} berhasil dibuat.");

        return self::SUCCESS;
    }

    private function gantiKataSandi(AkunAdminService $akun, User $admin): int
    {
        if (! $this->confirm("Akun {$admin->username} ({$admin->name}) sudah ada. Ganti kata sandinya?", false)) {
            $this->warn('Dibatalkan tanpa perubahan.');

            return self::SUCCESS;
        }

        $akun->gantiKataSandi($admin, $this->kataSandi());
        $this->info("Kata sandi {$admin->username} berhasil diganti.");

        return self::SUCCESS;
    }

    private function kataSandi(): array
    {
        return [
            'password' => $this->rahasia($this, 'Kata sandi (minimal 8 karakter)'),
            'password_confirmation' => $this->rahasia($this, 'Ulangi kata sandi'),
        ];
    }
}

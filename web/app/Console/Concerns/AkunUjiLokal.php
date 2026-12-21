<?php

namespace App\Console\Concerns;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use SensitiveParameter;
use Symfony\Component\Console\Question\Question;

trait AkunUjiLokal
{
    private const DATABASE = 'peminjaman_ruangan';

    private const AKUN = [
        'admin' => ['admin_demo', 'Admin Uji', User::ROLE_ADMIN],
        'mahasiswa' => ['241081710001', 'Mahasiswa Uji', User::ROLE_MAHASISWA],
        'pj' => ['241081710002', 'PJ Uji', User::ROLE_MAHASISWA],
        'dosen' => ['198001012010011001', 'Dosen Uji', User::ROLE_DOSEN],
    ];

    private function pastikanLokal(): void
    {
        if (! app()->environment('local') || ! app()->runningInConsole()) {
            throw new RuntimeException('Perintah ini hanya tersedia melalui Artisan di lingkungan local.');
        }
    }

    private function mintaKataSandi(Command $command): array
    {
        $hash = [];
        foreach (self::AKUN as $key => [, $nama]) {
            $hash[$key] = $this->hashTerkonfirmasi(
                $this->rahasia($command, "Kata sandi {$nama} (minimal 15 karakter)"),
                $this->rahasia($command, "Konfirmasi kata sandi {$nama}"),
            );
        }

        return $hash;
    }

    private function verifikasiTujuan(): string
    {
        $db = DB::connection();
        $host = $db->getConfig('host');
        if (! in_array($db->getDriverName(), ['mysql', 'mariadb'], true)
            || ! in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || $db->getConfig('unix_socket') || $db->getConfig('read') || $db->getConfig('write')
            || $db->getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException('Gunakan koneksi MySQL/MariaDB lokal ke peminjaman_ruangan.');
        }

        // Gunakan koneksi tulis yang sama dengan transaksi.
        $aktual = $db->selectOne('SELECT DATABASE() AS nama', [], false)->nama;
        if ($aktual !== self::DATABASE) {
            throw new RuntimeException('Database aktual tidak sesuai. Proses dihentikan.');
        }

        return $host.':'.$db->getConfig('port').'/'.$aktual;
    }

    private function rahasia(Command $command, string $label): string
    {
        $pertanyaan = (new Question($label))->setHidden(true)->setHiddenFallback(false)->setTrimmable(false);

        return (string) $command->getOutput()->askQuestion($pertanyaan);
    }

    private function hashTerkonfirmasi(#[SensitiveParameter] string $sandi, #[SensitiveParameter] string $konfirmasi): string
    {
        // Helper terminal Windows dapat menyertakan akhir baris setelah Enter.
        $sandi = rtrim($sandi, "\r\n");
        $konfirmasi = rtrim($konfirmasi, "\r\n");
        if (trim($sandi) === '' || mb_strlen($sandi) < 15 || $sandi !== $konfirmasi) {
            throw new RuntimeException('Kata sandi harus minimal 15 karakter dan sama dengan konfirmasi.');
        }

        return Hash::make($sandi);
    }
}

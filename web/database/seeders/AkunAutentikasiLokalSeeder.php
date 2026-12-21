<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use SensitiveParameter;
use Symfony\Component\Console\Question\Question;

final class AkunAutentikasiLokalSeeder extends Seeder
{
    private const DATABASE = 'peminjaman_ruangan';

    private const AKUN = [
        'admin' => ['admin_demo', 'Admin Uji', User::ROLE_ADMIN],
        'mahasiswa' => ['241081710001', 'Mahasiswa Uji', User::ROLE_MAHASISWA],
        'pj' => ['241081710002', 'PJ Uji', User::ROLE_MAHASISWA],
        'dosen' => ['198001012010011001', 'Dosen Uji', User::ROLE_DOSEN],
    ];

    public function run(): void
    {
        if (! app()->environment('local') || ! app()->runningInConsole() || ! $this->command) {
            throw new RuntimeException('Seeder hanya boleh dijalankan melalui Artisan di lingkungan local.');
        }

        $tujuan = $this->verifikasiTujuan();
        if (! $this->command->confirm("Buat empat akun dan data akademik uji di {$tujuan}?", false)) {
            $this->command->warn('Dibatalkan tanpa perubahan.');

            return;
        }

        $hash = [];
        foreach (self::AKUN as $key => [, $nama]) {
            $hash[$key] = $this->hashTerkonfirmasi(
                $this->rahasia("Kata sandi {$nama} (minimal 15 karakter)"),
                $this->rahasia("Konfirmasi kata sandi {$nama}"),
            );
        }

        if ($tujuan !== $this->verifikasiTujuan()) {
            throw new RuntimeException('Tujuan database berubah.');
        }
        $this->simpan($hash);
        $this->command->info('Empat akun uji dan penugasan PJ berhasil dibuat.');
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

        // Gunakan koneksi tulis yang sama dengan transaksi seeder.
        $aktual = $db->selectOne('SELECT DATABASE() AS nama', [], false)->nama;
        if ($aktual !== self::DATABASE) {
            throw new RuntimeException('Database aktual tidak sesuai. Proses dihentikan.');
        }

        return $host.':'.$db->getConfig('port').'/'.$aktual;
    }

    private function rahasia(string $label): string
    {
        $pertanyaan = (new Question($label))->setHidden(true)->setHiddenFallback(false)->setTrimmable(false);

        return (string) $this->command->getOutput()->askQuestion($pertanyaan);
    }

    private function hashTerkonfirmasi(#[SensitiveParameter] string $sandi, #[SensitiveParameter] string $konfirmasi): string
    {
        if (trim($sandi) === '' || mb_strlen($sandi) < 15 || $sandi !== $konfirmasi) {
            throw new RuntimeException('Kata sandi harus minimal 15 karakter dan sama dengan konfirmasi.');
        }

        return Hash::make($sandi);
    }

    private function simpan(array $hash): void
    {
        DB::transaction(function () use ($hash) {
            $akun = [];
            foreach (self::AKUN as $key => [$username, $nama, $role]) {
                $email = $key.'.uji@example.test';
                if (User::where('username', $username)->orWhere('email', $email)->lockForUpdate()->first()) {
                    throw new RuntimeException("Username atau email {$nama} sudah digunakan. Seluruh proses dibatalkan.");
                }

                $akun[$key] = User::create([
                    'username' => $username, 'name' => $nama, 'email' => $email,
                    'role' => $role, 'password' => $hash[$key], 'is_active' => true,
                ]);
                if ($role === User::ROLE_MAHASISWA) {
                    $akun[$key]->profilMahasiswa()->create(['angkatan' => 2024]);
                }
            }

            $semester = Semester::where('aktif', 1)->lockForUpdate()->first();
            if (! $semester) {
                $semester = Semester::create([
                    'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil',
                    'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-01-31', 'aktif' => 1,
                ]);
            }

            $teori = MataKuliah::create([
                'kode' => 'UJI-P1', 'nama' => 'Pemrograman I', 'jenis' => 'teori',
                'kategori' => 'wajib', 'sks' => 3,
            ]);
            $kelas = Kelas::create([
                'semester_id' => $semester->id, 'mata_kuliah_id' => $teori->id, 'nama' => 'Paralel 1',
            ]);
            $waktu = now();
            $data = ['kelas_id' => $kelas->id, 'mahasiswa_id' => $akun['pj']->id];
            $pengajuan = PengajuanPj::create($data + [
                'status' => 'disetujui', 'diputuskan_oleh' => $akun['admin']->id, 'diputuskan_pada' => $waktu,
            ]);
            PenugasanPj::create($data + [
                'pengajuan_id' => $pengajuan->id, 'mulai_pada' => $waktu, 'aktif' => 1,
            ]);
        });
    }
}

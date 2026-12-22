<?php

namespace Database\Seeders;

use App\Console\Concerns\AkunUjiLokal;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SensitiveParameter;

final class AkunAutentikasiLokalSeeder extends Seeder
{
    use AkunUjiLokal;

    public function run(): void
    {
        $this->pastikanLokal();
        if (! $this->command) {
            throw new RuntimeException('Seeder hanya boleh dijalankan melalui Artisan di lingkungan local.');
        }

        $tujuan = $this->verifikasiTujuan();
        if (! $this->command->confirm("Buat empat akun dan data akademik uji di {$tujuan}?", false)) {
            $this->command->warn('Dibatalkan tanpa perubahan.');

            return;
        }

        $hash = $this->mintaKataSandi($this->command);

        if ($tujuan !== $this->verifikasiTujuan()) {
            throw new RuntimeException('Tujuan database berubah.');
        }
        $this->simpan($hash);
        $this->command->info('Empat akun uji dan penugasan PJ berhasil dibuat.');
    }

    private function simpan(#[SensitiveParameter] array $hash): void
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

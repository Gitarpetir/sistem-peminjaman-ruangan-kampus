<?php

namespace Tests\Feature\Auth;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\DataProvider;

class AkunAdminTest extends AuthDatabaseTestCase
{
    private const SANDI = ' sandi admin uji ';

    private function perintah(string $username): PendingCommand
    {
        return $this->artisan('admin:akun')->expectsQuestion('Nama pengguna admin', $username);
    }

    private function denganSandi(PendingCommand $perintah, string $sandi = self::SANDI, ?string $ulang = null): PendingCommand
    {
        return $perintah->expectsQuestion('Kata sandi (minimal 8 karakter)', $sandi)
            ->expectsQuestion('Ulangi kata sandi', $ulang ?? $sandi);
    }

    private function baru(string $username = 'prodi_ti', string $nama = 'Admin Prodi TI', string $email = ''): PendingCommand
    {
        return $this->perintah($username)
            ->expectsQuestion('Nama lengkap', $nama)
            ->expectsQuestion('Email (boleh kosong)', $email);
    }

    public function test_admin_pertama_dapat_dibuat_lalu_masuk(): void
    {
        $this->withoutVite();
        $this->denganSandi($this->baru())->expectsOutput('Akun admin prodi_ti berhasil dibuat.')
            ->doesntExpectOutputToContain(self::SANDI)->assertSuccessful()->run();

        $admin = User::sole();
        $this->assertSame(['admin', true, null], [$admin->role, $admin->is_active, $admin->email]);
        $this->post('/login', ['username' => 'prodi_ti', 'password' => self::SANDI])->assertRedirectToRoute('admin.dashboard');
        $this->get('/admin/riwayat?jenis=akun')->assertOk()->assertSee(['Akun admin ditambahkan', 'Sistem', 'Admin Prodi TI, prodi_ti']);
        $this->assertNull(LogAktivitas::sole()->data);
    }

    public function test_kata_sandi_admin_diganti_dan_akunnya_aktif_lagi(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => false]);
        $tanya = "Akun admin ({$admin->name}) sudah ada. Ganti kata sandinya?";

        $this->perintah('admin')->expectsConfirmation($tanya, 'no')->expectsOutput('Dibatalkan tanpa perubahan.')->assertSuccessful()->run();
        $this->assertSame($admin->password, $admin->fresh()->password);

        $this->denganSandi($this->perintah('admin')->expectsConfirmation($tanya, 'yes'))->assertSuccessful()->run();
        $this->assertTrue(Hash::check(self::SANDI, $admin->refresh()->password));
        $this->assertTrue($admin->is_active);
        $this->assertSame(['akun.admin.kata_sandi_diubah', 'nonaktif', 'aktif'], array_values(LogAktivitas::sole()->only(['jenis_tindakan', 'status_sebelum', 'status_sesudah'])));
    }

    public function test_akun_mahasiswa_dan_dosen_tidak_bisa_diubah(): void
    {
        foreach ([User::factory()->create(), User::factory()->dosen()->create()] as $pengguna) {
            $this->perintah($pengguna->username)->expectsOutput('Nama pengguna itu milik akun mahasiswa atau dosen.')->assertFailed()->run();
            $this->assertSame($pengguna->getAttributes()['password'], $pengguna->fresh()->password);
        }
        $this->assertDatabaseCount('log_aktivitas', 0);
    }

    public static function namaPenggunaSalah(): array
    {
        return [
            'kosong' => ['', 'Kolom nama pengguna wajib diisi.'],
            'memakai spasi' => ['admin prodi', 'Nama pengguna tidak boleh memakai spasi.'],
            'terlalu panjang' => [str_repeat('a', 31), 'Kolom nama pengguna maksimal 30 karakter.'],
        ];
    }

    #[DataProvider('namaPenggunaSalah')]
    public function test_nama_pengguna_yang_salah_ditolak_di_awal(string $username, string $pesan): void
    {
        $this->perintah($username)->expectsOutput($pesan)->assertFailed()->run();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_identitas_dan_kata_sandi_yang_salah_ditolak(): void
    {
        $lain = User::factory()->create();
        $this->baru(email: $lain->email)->expectsOutput('Kolom email sudah dipakai akun lain.')->assertFailed()->run();
        $this->baru(nama: '')->expectsOutput('Kolom nama lengkap wajib diisi.')->assertFailed()->run();
        $this->denganSandi($this->baru(), 'pendek7')->expectsOutput('Kata sandi minimal 8 karakter.')->assertFailed()->run();
        $this->denganSandi($this->baru(), self::SANDI, trim(self::SANDI))->expectsOutput('Konfirmasi kata sandi harus sama.')->assertFailed()->run();

        $this->assertSame(0, DB::table('users')->where('role', 'admin')->count());
        $this->assertDatabaseCount('log_aktivitas', 0);
    }

    public function test_gagal_mencatat_membatalkan_pembuatan(): void
    {
        LogAktivitas::creating(fn () => false);

        try {
            $this->denganSandi($this->baru())->run();
            $this->fail('Perintah seharusnya gagal.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Pencatatan aktivitas akun gagal.', $e->getMessage());
        }
        $this->assertDatabaseCount('users', 0);
    }
}

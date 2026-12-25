<?php

namespace Tests\Feature\Profil;

use App\Models\PenugasanPj;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Jadwal\JadwalTestCase;

class ProfilTest extends JadwalTestCase
{
    private const LAMA = 'sandi-lama-uji';

    private const BARU = 'sandi-baru-uji';

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mahasiswa = User::factory()->create(['name' => 'Pemilik Akun', 'username' => '2410003', 'email' => 'pemilik@contoh.test', 'password' => self::LAMA]);
    }

    private function masuk(User $pengguna): static
    {
        $this->flushSession();

        return $this->actingAs($pengguna);
    }

    private function ganti(array $isian = []): TestResponse
    {
        return $this->patch('/profil/kata-sandi', ['current_password' => self::LAMA, 'password' => self::BARU, 'password_confirmation' => self::BARU, ...$isian]);
    }

    private function sandiTersimpan(string $sandi): bool
    {
        return Hash::check($sandi, $this->mahasiswa->fresh()->password);
    }

    public function test_harus_masuk_dengan_akun_aktif(): void
    {
        auth()->logout();
        $this->get('/profil')->assertRedirectToRoute('login');
        $this->ganti()->assertRedirectToRoute('login');
        $this->mahasiswa->update(['is_active' => false]);
        $this->masuk($this->mahasiswa)->ganti()->assertRedirectToRoute('login');
        $this->assertTrue($this->sandiTersimpan(self::LAMA));
    }

    public function test_setiap_peran_melihat_datanya_sendiri(): void
    {
        ProfilMahasiswa::create(['user_id' => $this->mahasiswa->id, 'angkatan' => 2024]);
        PenugasanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $this->mahasiswa->id, 'mulai_pada' => now(), 'aktif' => 1]);

        $this->masuk($this->mahasiswa)->get('/profil')->assertOk()
            ->assertSee(['Pemilik Akun', '2410003', 'pemilik@contoh.test', '2024', 'Basis Data, Paralel 1', 'Kirim pesan ke admin'])
            ->assertDontSee($this->admin->email);
        $this->masuk(User::factory()->dosen()->create(['email' => null]))->get('/profil')->assertOk()
            ->assertSee(['NIP', 'Belum ada', 'Hubungi Admin Prodi'])->assertDontSee('Kirim pesan ke admin');
        $this->masuk($this->admin)->get('/profil')->assertOk()->assertSee('Nama pengguna')->assertDontSee('Ada data yang salah?');
    }

    public function test_kata_sandi_diganti_dan_dicatat_tanpa_isinya(): void
    {
        $lain = User::factory()->create(['password' => self::LAMA]);
        $this->masuk($this->mahasiswa)->ganti(['id' => $lain->id, 'role' => 'admin'])->assertRedirect('/profil')->assertSessionHas('success');

        $this->assertTrue($this->sandiTersimpan(self::BARU));
        $this->assertTrue(Hash::check(self::LAMA, $lain->fresh()->password));
        $this->assertSame('mahasiswa', $this->mahasiswa->fresh()->role);
        $this->get('/profil')->assertOk();
        $log = DB::table('log_aktivitas')->where('jenis_tindakan', 'akun.kata_sandi_diganti')->sole();
        $this->assertSame([$this->mahasiswa->id, null], [$log->subjek_id, $log->data]);
        $this->masuk($this->admin)->get('/admin/riwayat?jenis=akun')->assertSee('Kata sandi diganti pemiliknya');
    }

    public function test_masuk_lagi_memakai_kata_sandi_baru_dan_perangkat_lain_keluar(): void
    {
        auth()->logout();
        $this->flushSession();
        $this->post('/login', ['username' => '2410003', 'password' => self::LAMA])->assertRedirectToRoute('mahasiswa.dashboard');
        $this->get('/profil')->assertOk();
        $this->ganti()->assertSessionHas('success');
        $this->get('/profil')->assertOk();

        $this->mahasiswa->fresh()->update(['password' => 'diganti-di-perangkat-lain']);
        $this->app['auth']->forgetGuards();
        $this->get('/profil')->assertRedirectToRoute('login');
        $this->assertGuest();

        $this->post('/login', ['username' => '2410003', 'password' => self::BARU])->assertSessionHasErrors('username');
        $this->post('/login', ['username' => '2410003', 'password' => 'diganti-di-perangkat-lain'])->assertRedirectToRoute('mahasiswa.dashboard');
    }

    public static function isianSalah(): array
    {
        return [
            'sandi sekarang salah' => [['current_password' => 'bukan-ini'], 'current_password'],
            'sandi sekarang kosong' => [['current_password' => ''], 'current_password'],
            'terlalu pendek' => [['password' => 'pendek7', 'password_confirmation' => 'pendek7'], 'password'],
            'sama dengan yang lama' => [['password' => self::LAMA, 'password_confirmation' => self::LAMA], 'password'],
            'ulangan berbeda' => [['password_confirmation' => 'lain-sendiri'], 'password'],
            'bukan teks' => [['password' => ['a', 'b']], 'password'],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_isian_salah_ditolak(array $isian, string $kolom): void
    {
        $this->masuk($this->mahasiswa)->ganti($isian)->assertRedirect('/profil')->assertSessionHasErrors($kolom);
        $this->assertTrue($this->sandiTersimpan(self::LAMA));
        $this->assertDatabaseCount('log_aktivitas', 0);
    }

    public function test_tebakan_dibatasi_lima_kali(): void
    {
        $this->masuk($this->mahasiswa);
        foreach (range(1, 5) as $ke) {
            $this->ganti(['current_password' => "tebakan-$ke"])->assertSessionHasErrors(['current_password' => 'Kata sandi sekarang belum benar.']);
        }
        $this->ganti()->assertSessionHasErrors('current_password');
        $this->assertTrue($this->sandiTersimpan(self::LAMA));

        $this->travel(61)->seconds();
        $this->ganti()->assertSessionHas('success');
    }
}

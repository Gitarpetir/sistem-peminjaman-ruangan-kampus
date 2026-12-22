<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class HalamanMahasiswaTest extends AuthDatabaseTestCase
{
    private const URL = '/admin/mahasiswa';

    private const DATA = ['nama' => 'Nama Uji', 'nim' => '000012', 'email' => 'contoh@example.test', 'angkatan' => 2024];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_halaman_dibatasi_dan_edit_tidak_bisa_lintas_role(): void
    {
        $dosen = User::factory()->dosen()->create();
        $admin = User::factory()->admin()->create();
        $mhs = User::factory()->create();
        $nonaktif = User::factory()->admin()->create(['username' => 'admin2', 'is_active' => false]);
        foreach ([self::URL, self::URL.'/tambah', self::URL.'/'.$mhs->id.'/edit'] as $url) {
            $this->get($url)->assertRedirectToRoute('login');
            $this->actingAs($dosen)->get($url)->assertForbidden();
            $this->actingAs($mhs)->get($url)->assertForbidden();
            $this->actingAs($nonaktif)->get($url)->assertRedirectToRoute('login');
        }
        $this->actingAs($admin);
        foreach ([$admin, $dosen] as $target) {
            $this->get(self::URL.'/'.$target->id.'/edit')->assertNotFound();
        }
    }

    public function test_tambah_edit_konfirmasi_status_dan_nim_teks(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get(self::URL)->assertOk()->assertSee('Belum ada akun mahasiswa.')
            ->assertSee(route('admin.mahasiswa.create'))->assertSee('href="'.route('admin.dosen.index').'"', false);
        $this->get(self::URL.'/tambah')->assertOk()->assertSee('name="_token"', false)
            ->assertSee('name="nim"', false)->assertDontSee('name="password"', false);
        $this->post(self::URL, self::DATA)->assertRedirect(self::URL)->assertSessionHas('success');
        $user = User::where('username', '000012')->sole();
        $url = self::URL.'/'.$user->id;
        $this->get($url.'/edit')->assertOk()->assertSee('value="000012"', false)->assertDontSee('name="password"', false);
        $this->put($url, ['nim' => '000098'] + self::DATA)->assertRedirect(self::URL);
        $this->get(self::URL)->assertOk()->assertSee('NIM 000098')->assertSee('Belum aktivasi')
            ->assertSee('data-modal-open="status-'.$user->id.'"', false)
            ->assertSee('form="status-'.$user->id.'-form" name="is_active" value="0"', false)
            ->assertSee('data-modal-open="aktivasi-'.$user->id.'"', false);
        $this->from(self::URL)->patch($url.'/status', ['is_active' => '0'])->assertRedirect(self::URL);
        $this->assertFalse($user->refresh()->is_active);
        $this->get(self::URL)->assertSee('Nonaktif')->assertSee('Belum aktivasi')
            ->assertDontSee('data-modal-open="aktivasi-'.$user->id.'"', false);
        $this->patch($url.'/status', ['is_active' => '1'])->assertSessionHas('success');
        $this->assertTrue($user->refresh()->is_active);
        $this->assertNull($user->password);
    }

    public function test_pesan_validasi_per_kolom_dan_input_lama(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        User::factory()->create(['username' => '000012']);
        $this->from(self::URL.'/tambah')->post(self::URL, ['nim' => '000012', 'email' => 'salah', 'angkatan' => -1])
            ->assertSessionHasErrors(['nim', 'nama', 'email', 'angkatan']);
        $this->withCookie(config('session.cookie'), session()->getId())->get(self::URL.'/tambah')
            ->assertSee('NIM sudah digunakan.')->assertSee('Kolom ini wajib diisi.')
            ->assertSee('Masukkan alamat email yang valid.')->assertSee('Masukkan angkatan')
            ->assertSee('value="000012"', false);
    }

    public function test_filter_dan_paginasi_mempertahankan_pencarian(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        foreach (range(10, 25) as $id) {
            User::factory()->belumAktif()->create(['name' => "Calon $id", 'username' => "000$id"])
                ->profilMahasiswa()->create(['angkatan' => 2024]);
        }
        User::factory()->create(['name' => 'Calon lain', 'username' => '00000'])->profilMahasiswa()->create(['angkatan' => 2023]);
        User::factory()->create(['name' => 'Calon nonaktif', 'username' => '00001', 'is_active' => false])->profilMahasiswa()->create(['angkatan' => 2024]);
        $filter = self::URL.'?q=Calon&angkatan=2024&status=semua_aktif';
        $this->get($filter)->assertOk()->assertSee('Daftar mahasiswa (16)')->assertSee('Calon 10')
            ->assertDontSee('Calon lain')->assertDontSee('Calon nonaktif')->assertDontSee('Calon 25')
            ->assertSee('q=Calon&angkatan=2024&status=semua_aktif&page=2');
        $this->get($filter.'&page=2')->assertSee('Calon 25')->assertDontSee('Calon 10');
        $this->get(self::URL.'?q=00001&status=nonaktif')->assertSee('Calon nonaktif')->assertSee('Sudah aktivasi');
        $this->get(self::URL.'?q=tidakada')->assertSee('Tidak ada mahasiswa yang sesuai')->assertSee('Reset');
    }
}

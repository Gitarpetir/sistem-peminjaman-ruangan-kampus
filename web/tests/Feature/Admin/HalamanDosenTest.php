<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Support\Str;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class HalamanDosenTest extends AuthDatabaseTestCase
{
    private const URL = '/admin/dosen';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_hanya_admin_aktif_bisa_mengelola_dosen(): void
    {
        $dosen = User::factory()->dosen()->create();
        $mhs = User::factory()->create();
        $nonaktif = User::factory()->admin()->create(['is_active' => false]);
        foreach (['', '/tambah', "/$dosen->id/edit", "/$dosen->id/password"] as $path) {
            $this->get(self::URL.$path)->assertRedirectToRoute('login');
            $this->actingAs($mhs)->get(self::URL.$path)->assertForbidden();
            $this->actingAs($dosen)->get(self::URL.$path)->assertForbidden();
            $this->actingAs($nonaktif)->get(self::URL.$path)->assertRedirectToRoute('login');
        }
        $this->actingAs(User::factory()->admin()->create(['username' => 'admin2']));
        $this->get(self::URL."/$mhs->id/edit")->assertNotFound();
        $this->get(self::URL."/$mhs->id/password")->assertNotFound();
    }

    public function test_pencarian_filter_dan_paginasi(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get(self::URL)->assertSee('Belum ada akun dosen.')->assertSee(route('admin.mahasiswa.index'));
        foreach (range(10, 26) as $i) {
            User::factory()->dosen()->create(['username' => "000$i", 'name' => "Pengajar $i", 'is_active' => $i !== 26]);
        }
        $url = self::URL.'?q=Pengajar&status=aktif';
        $this->get($url)->assertOk()->assertSee('Daftar dosen (16)')->assertSee('Pengajar 10')
            ->assertSee('q=Pengajar&status=aktif&page=2')->assertDontSee('Pengajar 25');
        $this->get($url.'&page=2')->assertSee('Pengajar 25')->assertDontSee('Pengajar 26');
        $this->get(self::URL.'?q=00026&status=nonaktif')->assertSee('Pengajar 26')->assertSee('Aktifkan');
        $this->get(self::URL.'?q=kosong')->assertSee('Tidak ada dosen yang sesuai');
    }

    public function test_tambah_edit_ganti_sandi_dan_nonaktifkan(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->get(self::URL.'/tambah')->assertOk()->assertSee('data-password-toggle="password_confirmation"', false);
        $data = ['nip' => '000071', 'nama' => 'Pengajar Uji', 'email' => 'pengajar@example.test'];
        $lama = Str::random(16);
        $baru = ' '.Str::random(13).' ';
        $this->post(self::URL, $data + ['password' => $lama, 'password_confirmation' => $lama])->assertRedirect(self::URL);
        $dosen = User::whereUsername('000071')->sole();
        $url = self::URL.'/'.$dosen->id;
        $this->get($url.'/edit')->assertSee('000071')->assertDontSee('name="password"', false);
        $this->put($url, ['nama' => 'Nama Baru'] + $data)->assertRedirect(self::URL);
        $this->get($url.'/password')->assertSee('Nama Baru')->assertSee('minlength="15"', false);
        $this->patch($url.'/password', ['password' => $baru, 'password_confirmation' => $lama])
            ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->patch($url.'/password', ['password' => $baru, 'password_confirmation' => $baru])->assertRedirect(self::URL);
        $this->post('/logout');
        $this->postJson('/login', ['username' => '000071', 'password' => $lama])->assertUnprocessable();
        $this->post('/login', ['username' => '000071', 'password' => $baru])->assertRedirectToRoute('dosen.jadwal.index');
        $this->post('/logout');
        $this->actingAs($admin)->from(self::URL)->patch($url.'/status', ['is_active' => 0])->assertRedirect(self::URL);
        $this->post('/logout');
        $this->postJson('/login', ['username' => '000071', 'password' => $baru])->assertUnprocessable();
        $this->assertGuest();
    }
}

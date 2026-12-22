<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Tests\Feature\Pj\PjDatabaseTestCase;

class KontakAdminTest extends PjDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_kontak_kosong_tidak_mengambil_email_pribadi_admin(): void
    {
        $admin = User::findOrFail(1);
        $this->actingAs($admin)->get('/admin/kontak-admin')->assertOk()
            ->assertSee('Penyimpanan kontak resmi belum tersedia')->assertDontSee($admin->email)
            ->assertSee(route('admin.kontak-admin.index'))->assertDontSee('name="email"', false);
        $this->get('/mahasiswa/kontak-admin')->assertForbidden();
        $this->masuk(2);
        $this->get('/mahasiswa/kontak-admin')->assertOk()->assertDontSee($admin->email)
            ->assertSee('Informasi kontak Admin Prodi belum tersedia')->assertDontSee('Penyimpanan kontak resmi');
        $this->get('/admin/kontak-admin')->assertForbidden();
        $this->patch('/mahasiswa/kontak-admin', ['email' => 'uji@example.test'])->assertStatus(405);
        $this->post('/admin/kontak-admin')->assertStatus(405);
    }

    public function test_pj_membaca_kontak_sebagai_mahasiswa(): void
    {
        $id = $this->ajukan(2);
        $this->masuk(1);
        $this->pj->setujui($id);
        $this->masuk(2);
        $this->get('/mahasiswa/kontak-admin')->assertOk()->assertSee('PJ Aktif')
            ->assertSee(route('mahasiswa.kontak-admin.index'))->assertSee('Informasi kontak Admin Prodi belum tersedia');
        $this->put('/mahasiswa/kontak-admin')->assertStatus(405);
    }

    public function test_tamu_dosen_dan_akun_nonaktif_ditolak(): void
    {
        User::whereKey(2)->update(['is_active' => false]);
        foreach (['/admin/kontak-admin', '/mahasiswa/kontak-admin'] as $url) {
            $this->get($url)->assertRedirectToRoute('login');
            $this->masuk(4);
            $this->get($url)->assertForbidden();
            $this->masuk(2);
            $this->get($url)->assertRedirectToRoute('login');
        }
    }
}

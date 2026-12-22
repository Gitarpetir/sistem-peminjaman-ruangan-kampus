<?php

namespace Tests\Feature\Admin;

use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\User;
use Tests\Feature\Pj\PjDatabaseTestCase;

class HalamanPjTest extends PjDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_pencarian_dan_keputusan_pengajuan_hingga_riwayat(): void
    {
        User::whereKey(2)->update(['name' => 'Calon Uji', 'username' => '00072']);
        $a = $this->ajukan(2);
        $b = $this->ajukan(3);
        $c = $this->ajukan(2, 12);
        $this->masuk(1);
        $this->get('/admin')->assertSee(route('admin.pj.pengajuan', ['status' => 'menunggu']));
        $url = '/admin/pj/pengajuan';
        $this->get($url.'?q=00072&semester_id=1&kelas_id=11&status=menunggu')->assertOk()
            ->assertSee('Calon Uji')->assertSee('Detail pengajuan')->assertSee('Basis Data · A')
            ->assertSee("data-modal-open=\"setujui-$a\"", false)->assertDontSee("setujui-$b");
        $this->get($url.'?semester_id=2')->assertSee('Tidak ada data PJ yang sesuai.');
        $this->from($url)->patch("$url/$c/tolak", ['alasan' => ' '])->assertSessionHasErrors('alasan');
        $this->patch("$url/$c/tolak", ['alasan' => 'Alasan uji'])->assertRedirect($url);
        $this->patch("$url/$a/setujui")->assertRedirect($url);
        $this->assertSame('ditolak', PengajuanPj::findOrFail($b)->status);
        $id = PenugasanPj::sole()->id;
        $this->get('/admin/pj/aktif?q=Basis&semester_id=1')->assertOk()->assertSee('Calon Uji')->assertSee("cabut-$id");
        $this->patch("/admin/pj/penugasan/$id/cabut")->assertSessionHasErrors('alasan');
        $this->patch("/admin/pj/penugasan/$id/cabut", ['alasan' => 'Penggantian PJ'])->assertSessionHas('success');
        $this->pj->gantiSemester(1, 2);
        $this->get('/admin/pj/riwayat?semester_id=1&mahasiswa_id=2')->assertOk()
            ->assertSee('Penggantian PJ')->assertSee('Alasan uji')->assertSee('PJ dicabut')
            ->assertSee(User::findOrFail(1)->name)->assertSee('Ganjil 2026/2027');
        $this->get('/admin/pj/riwayat?semester_id=2')->assertDontSee('Penggantian PJ');
    }

    public function test_praktikum_tidak_dapat_disetujui(): void
    {
        $id = $this->kelasPraktikumTerpisah()->pengajuanPj()->create(['mahasiswa_id' => 2, 'status' => 'menunggu'])->id;
        $this->masuk(1);
        $this->get('/admin/pj/pengajuan')->assertSee('PJ praktikum mengikuti PJ kelas teori')
            ->assertDontSee("setujui-$id")->assertSee("tolak-$id");
        $this->from('/admin/pj/pengajuan')->patch("/admin/pj/pengajuan/$id/setujui")->assertSessionHas('error');
        $this->assertDatabaseCount('penugasan_pj', 0);
    }
}

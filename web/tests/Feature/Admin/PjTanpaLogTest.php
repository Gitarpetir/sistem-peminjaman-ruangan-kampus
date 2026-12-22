<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class PjTanpaLogTest extends AuthDatabaseTestCase
{
    public function test_daftar_tetap_tersedia_tetapi_transaksi_diblokir_tanpa_log(): void
    {
        $this->withoutVite();
        // Uji pengaman dependensi secara terisolasi. Pada MariaDB, DDL melakukan commit implisit
        // sehingga level transaksi ditutup lebih dulu agar DB::transaction() berikutnya tetap sinkron.
        if (DB::getDriverName() !== 'sqlite') {
            DB::rollBack(0);
        }
        Schema::drop('log_aktivitas');
        $admin = User::factory()->admin()->create();
        $mhs = User::factory()->create();
        $s = Semester::create(['tahun_akademik' => '2026/2027', 'jenis' => 'ganjil', 'aktif' => 1,
            'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-01-31']);
        $mk = MataKuliah::create(['kode' => 'TI101', 'nama' => 'Basis Data', 'jenis' => 'teori', 'sks' => 3, 'kategori' => 'wajib']);
        $a = Kelas::create(['nama' => 'A', 'semester_id' => $s->id, 'mata_kuliah_id' => $mk->id]);
        $b = Kelas::create(['nama' => 'B', 'semester_id' => $s->id, 'mata_kuliah_id' => $mk->id]);
        $id = PengajuanPj::create(['mahasiswa_id' => $mhs->id, 'kelas_id' => $a->id, 'status' => 'menunggu'])->id;
        $pj = PenugasanPj::create(['mahasiswa_id' => $mhs->id, 'kelas_id' => $b->id, 'aktif' => 1, 'mulai_pada' => now()]);
        foreach (['pengajuan', 'aktif', 'riwayat'] as $tab) {
            $url = '/admin/pj/'.$tab;
            $this->actingAs($mhs)->get($url)->assertForbidden();
            $this->actingAs($admin)->get($url)->assertOk()->assertSee('Pencatatan aktivitas belum tersedia')
                ->assertDontSee('data-modal-open=', false);
        }
        $this->getJson('/admin/pj/pengajuan')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/admin/pj/aktif')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/admin/pj/riwayat')->assertServiceUnavailable();
        $this->patchJson("/admin/pj/pengajuan/$id/setujui")->assertServiceUnavailable();
        $this->patchJson("/admin/pj/pengajuan/$id/tolak", ['alasan' => 'Uji'])->assertServiceUnavailable();
        $this->patchJson("/admin/pj/penugasan/$pj->id/cabut", ['alasan' => 'Uji'])->assertServiceUnavailable();
        $this->from('/admin/pj/pengajuan')->patch("/admin/pj/pengajuan/$id/setujui")->assertSessionHas('error');
        $this->assertDatabaseCount('penugasan_pj', 1);
        $this->assertSame(1, $pj->refresh()->aktif);
        $this->assertSame('menunggu', PengajuanPj::findOrFail($id)->status);
    }
}

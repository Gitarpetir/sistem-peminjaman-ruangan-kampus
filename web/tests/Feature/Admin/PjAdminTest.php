<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Pj\PjDatabaseTestCase;

class PjAdminTest extends PjDatabaseTestCase
{
    public function test_semua_rute_hanya_untuk_admin_aktif(): void
    {
        $id = $this->ajukan(2);
        $this->masuk(1);
        $this->pj->setujui($id);
        $lain = $this->ajukan(3, 12);
        auth()->logout();
        User::whereKey(5)->update(['is_active' => false]);
        foreach ([0 => 401, 2 => 403, 4 => 403, 5 => 401] as $user => $status) {
            foreach (['pengajuan', 'aktif', 'riwayat', "pengajuan/$lain/setujui", "pengajuan/$lain/tolak", 'penugasan/1/cabut'] as $path) {
                if ($user) {
                    $this->masuk($user);
                }
                $this->json(str_contains($path, '/') ? 'PATCH' : 'GET', '/admin/pj/'.$path)->assertStatus($status);
            }
        }
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $lain, 'status' => 'menunggu']);
        $this->assertDatabaseHas('penugasan_pj', ['id' => 1, 'aktif' => 1]);
    }

    public function test_keputusan_paralel_pencabutan_dan_riwayat(): void
    {
        $a = $this->ajukan(2);
        $pesaing = $this->ajukan(3);
        $b = $this->ajukan(2, 12);
        $lain = $this->ajukan(3, 12);
        $this->masuk(1);
        $this->patchJson("/admin/pj/pengajuan/$a/setujui")->assertOk();
        $this->patchJson("/admin/pj/pengajuan/$pesaing/setujui")->assertConflict();
        $this->getJson('/admin/pj/pengajuan?status=ditolak&kelas_id=11&semester_id=1')
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $pesaing);
        $this->patchJson("/admin/pj/pengajuan/$lain/tolak", ['alasan' => 'Mengundurkan diri'])
            ->assertOk()->assertJsonPath('status', 'ditolak');
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $lain, 'alasan' => 'Mengundurkan diri', 'diputuskan_oleh' => 1]);
        $this->patchJson("/admin/pj/pengajuan/$b/setujui")->assertOk();
        $this->getJson('/admin/pj/aktif')->assertJsonPath('total', 2);
        $this->getJson('/admin/pj/aktif?kelas_id=12&semester_id=1')->assertJsonPath('total', 1)->assertJsonPath('data.0.kelas', 'B');
        $id = PengajuanPj::findOrFail($a)->penugasan->id;
        $this->patchJson("/admin/pj/penugasan/$id/cabut", ['alasan' => 'Pergantian PJ'])->assertOk();
        $this->patchJson("/admin/pj/penugasan/$id/cabut")->assertConflict();
        $this->assertDatabaseHas('penugasan_pj', ['id' => $id, 'aktif' => null, 'alasan_berakhir' => 'dicabut']);
        $this->getJson('/admin/pj/aktif')->assertJsonPath('total', 1)->assertJsonPath('data.0.kelas_id', 12);
        $this->assertSame('mahasiswa', User::findOrFail(2)->role);
        $this->getJson('/admin/pj/riwayat?mahasiswa_id=2&semester_id=1')
            ->assertJsonPath('total', 5)->assertJsonPath('data.0.alasan', 'Pergantian PJ');
        $this->pj->gantiSemester(1, 2);
        $this->getJson('/admin/pj/aktif')->assertJsonPath('total', 0);
        $this->getJson('/admin/pj/riwayat?semester_id=1&mahasiswa_id=2')->assertJsonPath('total', 6);
        $this->getJson('/admin/pj/riwayat?semester_id=2')->assertJsonPath('total', 0);
        $this->getJson('/admin/pj/pengajuan?semester_id=1')->assertJsonPath('total', 4);
        $this->getJson('/admin/pj/pengajuan?semester_id=2')->assertJsonPath('total', 0);
    }

    public function test_pencarian_detail_dan_paginasi_kedua_daftar(): void
    {
        User::whereKey(2)->update(['name' => 'Mahasiswa Uji', 'username' => '001234']);
        $this->masuk(1);
        foreach (range(1, 16) as $i) {
            $kelas = Kelas::create(['nama' => 'K'.$i, 'semester_id' => 1, 'mata_kuliah_id' => Kelas::findOrFail(11)->mata_kuliah_id]);
            $id = $this->ajukan(2, $kelas->id);
            $this->masuk(1);
            $this->pj->setujui($id);
        }
        foreach (['pengajuan' => 'diajukan_pada', 'aktif' => 'mulai_pada'] as $path => $waktu) {
            foreach (['Uji', '00123', 'Basis', 'TI101'] as $term) {
                $this->getJson("/admin/pj/$path?q=$term&page=2")->assertOk()
                    ->assertJsonPath('total', 16)->assertJsonCount(1, 'data')
                    ->assertJsonPath('data.0.nim', '001234')->assertJsonPath('data.0.kelas', 'K1')
                    ->assertJsonStructure(['data' => [['nama', 'mata_kuliah', 'semester', 'tahun_akademik', $waktu]]])
                    ->assertJsonMissingPath('data.0.password');
            }
            foreach (['q=%25', 'q=Basis&semester_id=2', 'q=Uji&kelas_id=11'] as $filter) {
                $this->getJson("/admin/pj/$path?$filter")->assertJsonPath('total', 0);
            }
        }
    }

    public function test_validasi_dan_larangan_persetujuan_praktikum(): void
    {
        $id = $this->ajukan(2);
        $this->masuk(1);
        $this->getJson('/admin/pj/pengajuan?status=salah&kelas_id=99&semester_id=99&page=0&q[]=x')
            ->assertJsonValidationErrors(['status', 'kelas_id', 'semester_id', 'page', 'q']);
        $this->getJson('/admin/pj/riwayat?mahasiswa_id=4')->assertJsonValidationErrors('mahasiswa_id');
        $this->patchJson("/admin/pj/pengajuan/$id/tolak", ['alasan' => '  '])->assertJsonValidationErrors('alasan');
        $this->patchJson("/admin/pj/pengajuan/$id/setujui", ['mahasiswa_id' => 3])->assertJsonValidationErrors('mahasiswa_id');
        $this->patchJson('/admin/pj/penugasan/1/cabut', ['alasan' => []])->assertJsonValidationErrors('alasan');
        $praktikum = $this->kelasPraktikumTerpisah()->pengajuanPj()->create(['mahasiswa_id' => 3, 'status' => 'menunggu']);
        $this->patchJson("/admin/pj/pengajuan/$praktikum->id/setujui")->assertUnprocessable();
        $this->assertDatabaseCount('penugasan_pj', 0);
        $this->assertSame(2, PengajuanPj::where('status', 'menunggu')->count());
    }

    public function test_gagal_menulis_log_membatalkan_persetujuan(): void
    {
        $id = $this->ajukan(2);
        $this->masuk(1);
        DB::statement("CREATE TEMP TRIGGER gagal_log BEFORE INSERT ON log_aktivitas BEGIN SELECT RAISE(ABORT, 'gagal mencatat'); END");
        $this->withoutExceptionHandling();
        try {
            $this->patchJson("/admin/pj/pengajuan/$id/setujui");
            $this->fail('Persetujuan harus dibatalkan.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('gagal mencatat', $e->getMessage());
        }
        $this->assertSame('menunggu', PengajuanPj::findOrFail($id)->status);
        $this->assertSame(0, PenugasanPj::count());
        $this->assertDatabaseCount('log_aktivitas', 1);
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class DashboardTest extends AuthDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_hanya_admin_aktif_dapat_membuka_dashboard(): void
    {
        $url = route('admin.dashboard');
        $this->get($url)->assertRedirectToRoute('login');
        foreach ([User::factory()->create(), User::factory()->dosen()->create()] as $user) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
        $this->actingAs(User::factory()->admin()->create(['is_active' => false]))
            ->get($url)->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_angka_nol_dibedakan_dari_tabel_yang_belum_tersedia(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $response = $this->get(route('admin.dashboard'))->assertOk()->assertViewIs('admin.dashboard')
            ->assertViewHas('totalMenunggu', 0)->assertSee('Tidak ada pengajuan PJ yang menunggu persetujuan.')
            ->assertSee('0 mahasiswa')->assertDontSee('masih dalam pengembangan');
        $this->assertSame(['mahasiswa' => 0, 'dosen' => 0, 'aktif' => 1, 'nonaktif' => 0], (array) $response->viewData('akun'));
        foreach (['totalRuangan', 'totalPeminjaman', 'aktivitas'] as $key) {
            $this->assertNull($response->viewData($key));
        }
        $this->assertSame(3, substr_count($response->getContent(), 'Data belum tersedia'));
    }

    public function test_statistik_paralel_dan_lima_pengajuan_terbaru_semester_aktif(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        User::factory()->dosen()->create(['is_active' => false]);
        $pj = User::factory()->create();
        $mk = MataKuliah::create(['kode' => 'TI101', 'nama' => 'Basis Data', 'sks' => 3, 'jenis' => 'teori', 'kategori' => 'wajib']);
        $semester = Semester::create(['tahun_akademik' => '2026/2027', 'jenis' => 'ganjil', 'aktif' => 1,
            'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-01-31']);
        $lama = Semester::create(['tahun_akademik' => '2025/2026', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2025-08-01', 'tanggal_selesai' => '2026-01-31']);
        foreach (['A', 'B', 'C', 'D'] as $nama) {
            $kelas = Kelas::create(['semester_id' => $nama === 'D' ? $lama->id : $semester->id,
                'mata_kuliah_id' => $mk->id, 'nama' => $nama]);
            PenugasanPj::create(['kelas_id' => $kelas->id, 'mahasiswa_id' => $pj->id,
                'aktif' => $nama === 'C' ? null : 1, 'mulai_pada' => now()->subDay(),
                'berakhir_pada' => $nama === 'C' ? now() : null]);
        }
        $tujuan = Kelas::where('nama', 'C')->sole();
        foreach (range(1, 6) as $i) {
            $mahasiswa = User::factory()->create(['name' => "Calon $i", 'username' => "0000$i"]);
            PengajuanPj::forceCreate(['mahasiswa_id' => $mahasiswa->id, 'kelas_id' => $tujuan->id,
                'status' => 'menunggu', 'created_at' => now()->subMinutes($i)]);
        }
        PengajuanPj::create(['mahasiswa_id' => $pj->id, 'kelas_id' => $kelas->id, 'status' => 'menunggu']);
        PengajuanPj::create(['mahasiswa_id' => $pj->id, 'kelas_id' => $tujuan->id, 'status' => 'ditolak']);

        $response = $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('totalMenunggu', 6)
            ->assertSee('1 mahasiswa')->assertSee('2 kelas pada semester aktif')
            ->assertSeeInOrder(['Calon 1', 'Calon 2', 'Calon 3', 'Calon 4', 'Calon 5'])
            ->assertDontSee('Calon 6')->assertSee('NIM 00001')->assertSee('Basis Data · C')->assertSee('Ganjil 2026/2027');
        $this->assertSame(['mahasiswa' => 7, 'dosen' => 1, 'aktif' => 8, 'nonaktif' => 1], (array) $response->viewData('akun'));
        $this->assertCount(5, $response->viewData('pengajuanTerbaru'));
    }

    public function test_aktivitas_terbaru_hanya_menampilkan_jenis_dan_waktu(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        // Simulasi kontrak listener Issue #4 dalam transaksi SQLite pengujian.
        DB::statement('CREATE TABLE log_aktivitas (id INTEGER PRIMARY KEY, jenis_tindakan TEXT, created_at TEXT, data TEXT)');
        $this->get(route('admin.dashboard'))->assertSee('Belum ada aktivitas.');
        foreach (range(1, 6) as $i) {
            DB::table('log_aktivitas')->insert(['jenis_tindakan' => "pj.tindakan_$i", 'created_at' => now(), 'data' => 'Detail internal']);
        }
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Pj tindakan 6', 'Pj tindakan 5', 'Pj tindakan 4', 'Pj tindakan 3', 'Pj tindakan 2'])
            ->assertDontSee('Pj tindakan 1')->assertDontSee('Detail internal');
    }
}

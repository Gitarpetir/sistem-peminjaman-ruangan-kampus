<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataKuliah;
use App\Models\Peminjaman;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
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

    public function test_ringkasan_ruangan_peminjaman_dan_kondisi_kosong(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $response = $this->get(route('admin.dashboard'))->assertOk()->assertViewIs('admin.dashboard')
            ->assertViewHas('totalMenunggu', 0)->assertViewHas('totalRuangan', 0)->assertViewHas('totalPeminjaman', 0)
            ->assertSee('Tidak ada pengajuan PJ yang menunggu persetujuan.')->assertSee('Belum ada aktivitas.')
            ->assertSee('0 mahasiswa')->assertDontSee('Data belum tersedia')->assertDontSee('masih dalam pengembangan');
        $this->assertSame(['mahasiswa' => 0, 'dosen' => 0, 'aktif' => 1, 'nonaktif' => 0], (array) $response->viewData('akun'));
        $this->assertCount(0, $response->viewData('aktivitas'));

        $ruangan = Ruangan::create(['kode' => 'A12', 'nama' => 'A12', 'jenis' => 'kelas', 'kapasitas' => 40]);
        Ruangan::create(['nama' => 'Laboratorium Big Data', 'jenis' => 'laboratorium', 'kapasitas' => 50, 'jumlah_komputer' => 50]);
        Peminjaman::create([
            'pemohon_id' => User::factory()->create()->id, 'ruangan_id' => $ruangan->id,
            'tanggal' => '2026-10-12', 'jam_mulai' => '13:00:00', 'jam_selesai' => '15:00:00',
            'keperluan' => 'Diskusi tugas akhir',
        ]);

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('totalRuangan', 2)->assertViewHas('totalPeminjaman', 1);
    }

    public function test_angka_nol_dibedakan_dari_tabel_yang_belum_tersedia(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        foreach ([
            'verifikasi_surat', 'peminjaman', 'perpindahan_pertemuan', 'pengajuan_jadwal_permanen',
            'pertemuan', 'jadwal_utama', 'fasilitas_ruangan', 'log_aktivitas', 'ruangan',
        ] as $tabel) {
            Schema::drop($tabel);
        }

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
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertSee('Belum ada aktivitas.');
        foreach (range(1, 6) as $i) {
            $log = new LogAktivitas([
                'pelaku_id' => $admin->id,
                'jenis_tindakan' => "pj.tindakan_$i",
                'subjek_type' => User::class,
                'subjek_id' => $admin->id,
                'data' => ['catatan' => 'Detail internal'],
            ]);
            $log->created_at = now();
            $log->save();
        }
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Pj tindakan 6', 'Pj tindakan 5', 'Pj tindakan 4', 'Pj tindakan 3', 'Pj tindakan 2'])
            ->assertDontSee('Pj tindakan 1')->assertDontSee('Detail internal');
    }
}

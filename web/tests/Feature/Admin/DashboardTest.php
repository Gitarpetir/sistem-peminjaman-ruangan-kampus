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
use Illuminate\Support\Carbon;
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

    public function test_kondisi_kosong(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.dashboard'))->assertOk()->assertViewIs('admin.dashboard')
            ->assertSee(['Semua pengajuan sudah diproses', 'Tidak ada kegiatan lagi hari ini.', 'Belum ada aktivitas.'])
            ->assertViewHas('angka', ['mahasiswa' => 0, 'dosen' => 0, 'kelas_ber_pj' => 0, 'ruangan' => 0]);
    }

    public function test_kegiatan_hari_ini_yang_belum_selesai(): void
    {
        $this->travelTo(Carbon::parse('2026-10-12 13:30', 'Asia/Makassar'));
        $this->actingAs(User::factory()->admin()->create());
        $ruangan = Ruangan::create(['kode' => 'A12', 'nama' => 'A12', 'jenis' => 'kelas', 'kapasitas' => 40]);
        Ruangan::create(['nama' => 'A13', 'jenis' => 'kelas', 'kapasitas' => 40, 'is_aktif' => false]);
        foreach ([
            ['Rapat pagi', '08:00', '09:00', 'disetujui'], ['Diskusi berjalan', '13:00', '15:00', 'disetujui'],
            ['Latihan sore', '16:00', '17:00', 'disetujui'], ['Belum diputuskan', '15:00', '16:00', 'menunggu'],
        ] as [$keperluan, $mulai, $selesai, $status]) {
            Peminjaman::create([
                'pemohon_id' => User::factory()->create()->id, 'ruangan_id' => $ruangan->id, 'tanggal' => '2026-10-12',
                'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'keperluan' => $keperluan, 'status' => $status,
            ]);
        }

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Diskusi berjalan', 'Berlangsung', 'Latihan sore', 'Nanti'])
            ->assertDontSee('Rapat pagi')->assertViewHas('kegiatan', fn ($kegiatan) => $kegiatan->pluck('keperluan')->all() === ['Diskusi berjalan', 'Latihan sore'])
            ->assertSee('1 pengajuan menunggu keputusanmu')
            ->assertViewHas('angka', fn (array $angka) => $angka['ruangan'] === 1 && $angka['mahasiswa'] === 4);
    }

    public function test_antrean_berisi_lima_pengajuan_terlama_semester_aktif(): void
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

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('6 pengajuan menunggu keputusanmu')->assertSee('Calon PJ Basis Data, C')
            ->assertSee('5 calon lain untuk kelas ini')
            ->assertViewHas('antrean', fn ($antrean) => $antrean->pluck('item.nama')->all() === ['Calon 6', 'Calon 5', 'Calon 4', 'Calon 3', 'Calon 2'])
            ->assertViewHas('angka', ['mahasiswa' => 7, 'dosen' => 0, 'kelas_ber_pj' => 2, 'ruangan' => 0]);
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
            ->assertSeeInOrder(['PJ tindakan 6', 'PJ tindakan 5', 'PJ tindakan 4', 'PJ tindakan 3', 'PJ tindakan 2'])
            ->assertDontSee('PJ tindakan 1')->assertDontSee('Detail internal');
    }
}

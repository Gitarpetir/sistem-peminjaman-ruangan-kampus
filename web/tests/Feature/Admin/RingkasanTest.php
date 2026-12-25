<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalUtama;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Peminjaman;
use App\Models\PenugasanPj;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use App\Services\RingkasanService;
use App\Services\RiwayatService;
use Illuminate\Support\Carbon;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class RingkasanTest extends AuthDatabaseTestCase
{
    private RingkasanService $ringkasan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-10-16 13:30', 'Asia/Makassar'));
        $this->ringkasan = app(RingkasanService::class);
    }

    public function test_akun_dihitung_menurut_status(): void
    {
        User::factory()->count(2)->create();
        User::factory()->create(['password' => null]);
        User::factory()->create(['is_active' => false]);
        User::factory()->dosen()->create();

        $this->assertSame(['aktif' => 2, 'belum_aktivasi' => 1, 'nonaktif' => 1], $this->ringkasan->akun(User::ROLE_MAHASISWA));
        $this->assertSame(['aktif' => 1, 'belum_aktivasi' => 0, 'nonaktif' => 0], $this->ringkasan->akun(User::ROLE_DOSEN));
    }

    public function test_minggu_semester_dan_kelas_tanpa_pj(): void
    {
        $this->assertNull($this->ringkasan->semester());

        $semester = $this->semester('2026-10-05', '2027-01-31', aktif: 1);
        $kelas = $this->kelas($semester, 'Paralel 1');
        $this->kelas($semester, 'Paralel 2');
        PenugasanPj::create(['kelas_id' => $kelas->id, 'mahasiswa_id' => User::factory()->create()->id, 'aktif' => 1, 'mulai_pada' => now()]);

        $hasil = $this->ringkasan->semester();
        $this->assertSame([2, 1, 2, 17], [$hasil['kelas'], $hasil['tanpa_pj'], $hasil['minggu'], $hasil['total_minggu']]);

        $mendatang = $this->semester('2027-02-08', '2027-06-30', '2027/2028');
        $this->assertSame(0, $this->ringkasan->semester($mendatang->id)['minggu']);

        $lampau = $this->semester('2026-02-02', '2026-06-28', '2025/2026');
        $hasil = $this->ringkasan->semester($lampau->id);
        $this->assertSame($hasil['total_minggu'], $hasil['minggu']);
    }

    public function test_jadwal_per_hari_hanya_dari_semester_yang_dipilih(): void
    {
        $semester = $this->semester('2026-10-05', '2027-01-31', aktif: 1);
        $lain = $this->semester('2026-02-02', '2026-06-28', '2025/2026');
        $this->jadwal($this->kelas($semester, 'A'), 1, '08:00');
        $this->jadwal($this->kelas($semester, 'B'), 1, '10:00');
        $this->jadwal($this->kelas($semester, 'C'), 5, '08:00');
        $this->jadwal($this->kelas($lain, 'A'), 2, '08:00');

        $this->assertSame([1 => 2, 2 => 0, 3 => 0, 4 => 0, 5 => 1, 6 => 0], $this->ringkasan->jadwalPerHari($semester->id));
    }

    public function test_peminjaman_terdekat_hanya_milik_sendiri_dan_belum_lewat(): void
    {
        $mahasiswa = User::factory()->create();
        $this->actingAs($mahasiswa)->get(route('mahasiswa.notifikasi.index'))->assertOk()->assertSee('Butuh ruangan?');

        $this->pinjam($mahasiswa, '2026-10-16', '08:00', 'disetujui');
        $this->pinjam($mahasiswa, '2026-10-19', '08:00', 'ditolak');
        $this->pinjam($mahasiswa, '2026-10-21', '08:00', 'menunggu');
        $terdekat = $this->pinjam($mahasiswa, '2026-10-20', '08:00', 'disetujui');
        $this->pinjam(User::factory()->create(), '2026-10-17', '08:00', 'disetujui');

        $this->assertTrue($terdekat->is($this->ringkasan->peminjamanTerdekat($mahasiswa)));
        $this->get(route('mahasiswa.peminjaman.index'))->assertOk()->assertSeeInOrder(['Peminjaman terdekat', '20 Okt', 'Selasa']);
    }

    public function test_aktivitas_tujuh_hari_selalu_lengkap(): void
    {
        $hasil = app(RiwayatService::class)->tujuhHari(User::factory()->admin()->create());

        $this->assertSame(['2026-10-16', '2026-10-15', '2026-10-14', '2026-10-13', '2026-10-12', '2026-10-11', '2026-10-10'], array_keys($hasil));
        $this->assertSame(0, array_sum($hasil));
    }

    public function test_beranda_menampilkan_kegiatan_hari_berikutnya(): void
    {
        $mahasiswa = User::factory()->create();
        $this->pinjam($mahasiswa, '2026-10-16', '08:00', 'disetujui', 'Sudah lewat');
        $this->pinjam($mahasiswa, '2026-10-19', '08:00', 'disetujui', 'Rapat Senin');
        $this->pinjam($mahasiswa, '2026-10-20', '08:00', 'disetujui', 'Rapat Selasa');

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Berikutnya Senin, 19 Oktober.', 'Rapat Senin', 'Nanti'])
            ->assertDontSee('Sudah lewat')->assertDontSee('Rapat Selasa')->assertDontSee('Berlangsung</span>', false);
    }

    private function semester(string $mulai, string $selesai, string $tahun = '2026/2027', ?int $aktif = null): Semester
    {
        return Semester::create(['tahun_akademik' => $tahun, 'jenis' => 'ganjil', 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai, 'aktif' => $aktif]);
    }

    private function kelas(Semester $semester, string $nama): Kelas
    {
        $mataKuliah = MataKuliah::firstOrCreate(['kode' => 'UJI101'], ['nama' => 'Mata Kuliah Uji', 'sks' => 2, 'jenis' => 'teori', 'kategori' => 'wajib']);

        return Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mataKuliah->id, 'nama' => $nama]);
    }

    private function jadwal(Kelas $kelas, int $hari, string $mulai): void
    {
        JadwalUtama::create([
            'kelas_id' => $kelas->id, 'mata_kuliah_id' => $kelas->mata_kuliah_id, 'ruangan_id' => $this->ruangan()->id,
            'jenis_kegiatan' => 'kuliah', 'hari' => $hari, 'jam_mulai' => $mulai, 'jam_selesai' => Carbon::parse($mulai)->addMinutes(100)->format('H:i'),
            'berlaku_mulai' => $kelas->semester->tanggal_mulai, 'berlaku_sampai' => $kelas->semester->tanggal_selesai,
            'dibuat_oleh' => (User::firstWhere('role', User::ROLE_ADMIN) ?? User::factory()->admin()->create())->id,
        ]);
    }

    private function pinjam(User $pemohon, string $tanggal, string $mulai, string $status, string $keperluan = 'Rapat uji'): Peminjaman
    {
        return Peminjaman::create([
            'pemohon_id' => $pemohon->id, 'ruangan_id' => $this->ruangan()->id, 'tanggal' => $tanggal, 'jam_mulai' => $mulai,
            'jam_selesai' => Carbon::parse($mulai)->addHour()->format('H:i'), 'keperluan' => $keperluan, 'status' => $status,
        ]);
    }

    private function ruangan(): Ruangan
    {
        return Ruangan::firstOrCreate(['nama' => 'A12'], ['kode' => 'A12', 'jenis' => 'kelas', 'kapasitas' => 40]);
    }
}

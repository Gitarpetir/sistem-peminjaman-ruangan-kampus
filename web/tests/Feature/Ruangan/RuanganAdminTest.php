<?php

namespace Tests\Feature\Ruangan;

use App\Models\Fasilitas;
use App\Models\JadwalUtama;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataKuliah;
use App\Models\Peminjaman;
use App\Models\Pertemuan;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class RuanganAdminTest extends RuanganTestCase
{
    private const URL = '/admin/ruangan';

    private const BARU = ['nama' => 'A17', 'kode' => 'A17', 'jenis' => 'kelas', 'kapasitas' => 45, 'jumlah_komputer' => 0];

    private User $admin;

    private Ruangan $a14;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-12 10:00:00', 'Asia/Makassar'));
        $this->admin = $this->masukSebagai(User::ROLE_ADMIN);
        $this->a14 = Ruangan::firstWhere('nama', 'A14');
    }

    private function pertemuan(string $tanggal, string $mulai = '08:00:00', string $selesai = '09:40:00'): Pertemuan
    {
        $semester = Semester::firstOrCreate(['tahun_akademik' => '2026/2027', 'jenis' => 'ganjil'], [
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ]);
        $mk = MataKuliah::firstOrCreate(['kode' => 'TI101'], [
            'nama' => 'Basis Data', 'sks' => 2, 'jenis' => 'teori', 'kategori' => 'wajib',
        ]);
        $kelas = Kelas::firstOrCreate(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Paralel 1']);
        $jadwal = JadwalUtama::create([
            'kelas_id' => $kelas->id, 'mata_kuliah_id' => $mk->id, 'jenis_kegiatan' => 'kuliah',
            'ruangan_id' => $this->a14->id, 'hari' => 1, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai,
            'berlaku_mulai' => '2026-08-24', 'berlaku_sampai' => '2026-12-18', 'dibuat_oleh' => $this->admin->id,
        ]);

        return Pertemuan::create([
            'jadwal_induk_id' => $jadwal->id, 'jadwal_id' => $jadwal->id, 'nomor_pertemuan' => 1,
            'tanggal_asli' => $tanggal, 'tanggal' => $tanggal, 'ruangan_id' => $this->a14->id,
            'jam_mulai' => $mulai, 'jam_selesai' => $selesai,
        ]);
    }

    private function pinjam(string $status, string $tanggal = '2026-10-13'): Peminjaman
    {
        return Peminjaman::create([
            'pemohon_id' => User::factory()->create()->id, 'ruangan_id' => $this->a14->id, 'tanggal' => $tanggal,
            'jam_mulai' => '13:00:00', 'jam_selesai' => '15:00:00', 'keperluan' => 'Rapat', 'status' => $status,
        ]);
    }

    private function nonaktifkan()
    {
        return $this->patchJson(self::URL."/{$this->a14->id}/status", ['is_aktif' => false]);
    }

    #[DataProvider('aktorTanpaAkses')]
    public function test_selain_admin_aktif_tidak_dapat_mengelola_ruangan(string $role, bool $aktif, int $status): void
    {
        foreach ($this->permintaanAdmin() as [$metode, $url, $data]) {
            $this->masukSebagai($role, $aktif);
            $this->json($metode, $url, $data)->assertStatus($status);
        }

        $this->pastikanDataTidakBerubah();
    }

    public static function aktorTanpaAkses(): array
    {
        return [
            'mahasiswa' => [User::ROLE_MAHASISWA, true, 403],
            'dosen' => [User::ROLE_DOSEN, true, 403],
            'admin nonaktif' => [User::ROLE_ADMIN, false, 401],
        ];
    }

    public function test_pengunjung_tidak_dapat_mengelola_ruangan(): void
    {
        Auth::logout();

        foreach ($this->permintaanAdmin() as [$metode, $url, $data]) {
            $this->json($metode, $url, $data)->assertUnauthorized();
        }

        $this->pastikanDataTidakBerubah();
    }

    private function permintaanAdmin(): array
    {
        $url = self::URL."/{$this->a14->id}";

        return [
            ['GET', self::URL, []],
            ['GET', self::URL.'/tambah', []],
            ['GET', "$url/edit", []],
            ['GET', "$url/konfirmasi-nonaktif", []],
            ['POST', self::URL, self::BARU],
            ['PUT', $url, self::BARU],
            ['PATCH', "$url/status", ['is_aktif' => false]],
        ];
    }

    private function pastikanDataTidakBerubah(): void
    {
        $this->assertSame(8, Ruangan::count());
        $this->assertTrue($this->a14->fresh()->is_aktif);
        $this->assertSame(0, LogAktivitas::count());
    }

    public function test_admin_melihat_daftar_dan_menyaring_status(): void
    {
        $this->a14->update(['is_aktif' => false]);

        $this->getJson(self::URL)->assertOk()->assertJsonCount(8);
        $this->getJson(self::URL.'?status=nonaktif')->assertOk()->assertJsonCount(1)->assertJsonPath('0.nama', 'A14');
    }

    public function test_halaman_kelola_ruangan(): void
    {
        $this->a14->update(['is_aktif' => false]);
        $a12 = Ruangan::firstWhere('nama', 'A12');

        $this->get(self::URL.'?status=nonaktif')->assertOk()
            ->assertSee(route('admin.ruangan.edit', $this->a14))->assertDontSee(route('admin.ruangan.edit', $a12))
            ->assertSee('Saring (1)');
        $this->get(self::URL.'/tambah')->assertOk()->assertSee('Ruangan baru langsung aktif')->assertDontSee('Nonaktifkan ruangan');
        $this->get(self::URL."/{$this->a14->id}/edit")->assertOk()->assertSee('Aktifkan ruangan')->assertSee('value="75"', false);
        $this->get(self::URL."/{$a12->id}/edit")->assertSee(route('admin.ruangan.konfirmasi-nonaktif', $a12));
    }

    public function test_formulir_mempertahankan_isian_saat_ditolak(): void
    {
        $halaman = self::URL."/{$this->a14->id}/edit";
        $tv = Fasilitas::firstWhere('nama', 'TV');

        $this->from($halaman)->followingRedirects()
            ->put(self::URL."/{$this->a14->id}", ['nama' => 'A12', 'fasilitas' => [$tv->id], 'fasilitas_baru' => ['Proyektor']] + self::BARU)
            ->assertSee('Nama ruangan sudah digunakan.')->assertSee('value="Proyektor"', false)
            ->assertSee('value="'.$tv->id.'"', false);
        $this->assertSame(5, $this->a14->fresh()->fasilitas()->count());
    }

    public function test_halaman_konfirmasi_menampilkan_kegiatan_yang_menahan(): void
    {
        $alamat = self::URL."/{$this->a14->id}/konfirmasi-nonaktif";
        $this->get($alamat)->assertOk()->assertSee('Tidak ada jadwal yang terganggu')->assertSee('name="is_aktif" value="0"', false);

        $this->pertemuan('2026-10-19');
        $this->pinjam('disetujui');
        $this->pinjam('menunggu');

        $this->get($alamat)->assertOk()
            ->assertSee('2 kegiatan masih memakai ruangan ini')->assertDontSee('name="is_aktif"', false)
            ->assertSeeInOrder(['Kuliah dan praktikum (1)', 'Basis Data, Paralel 1', 'Senin, 19 Oktober 2026, 08.00–09.40', 'Peminjaman yang disetujui (1)', 'Pengajuan yang masih menunggu (1)']);
    }

    public function test_admin_menambah_ruangan_dengan_fasilitas_dan_tercatat(): void
    {
        $tv = Fasilitas::firstWhere('nama', 'TV');

        $this->postJson(self::URL, self::BARU + ['fasilitas' => [$tv->id]])->assertCreated()
            ->assertJsonPath('nama', 'A17')->assertJsonPath('is_aktif', true)->assertJsonPath('fasilitas.0.nama', 'TV');

        $ruangan = Ruangan::firstWhere('kode', 'A17');
        $log = LogAktivitas::sole();
        $this->assertSame(['ruangan.dibuat', $this->admin->id, $ruangan->id, $ruangan->id, null, 'aktif'],
            [$log->jenis_tindakan, $log->pelaku_id, $log->subjek_id, $log->ruangan_id, $log->status_sebelum, $log->status_sesudah]);
        $this->assertSame(['TV'], $log->data['fasilitas']);
    }

    public function test_formulir_html_mengarahkan_kembali_ke_daftar(): void
    {
        $this->post(self::URL, self::BARU)->assertRedirectToRoute('admin.ruangan.index')->assertSessionHas('success');
        $this->from('/admin/ruangan/tambah')->post(self::URL, self::BARU)
            ->assertRedirect('/admin/ruangan/tambah')->assertSessionHasErrors(['nama', 'kode']);
    }

    public function test_admin_mengubah_data_dan_fasilitas_dengan_riwayat_sebelumnya(): void
    {
        $ac = Fasilitas::firstWhere('nama', 'AC');
        $data = ['nama' => 'A14', 'kode' => 'A14', 'jenis' => 'kelas', 'kapasitas' => 80, 'jumlah_komputer' => 0, 'fasilitas' => [$ac->id]];

        $this->putJson(self::URL."/{$this->a14->id}", $data)->assertOk()->assertJsonPath('kapasitas', 80);
        $log = LogAktivitas::sole();
        $this->assertSame('ruangan.diubah', $log->jenis_tindakan);
        $this->assertSame(['kapasitas', 'fasilitas'], $log->data['kolom_berubah']);
        $this->assertSame(75, $log->data['sebelum']['kapasitas']);
        $this->assertCount(5, $log->data['sebelum']['fasilitas']);
        $this->assertSame(['AC'], $log->data['fasilitas']);

        $this->putJson(self::URL."/{$this->a14->id}", $data)->assertOk();
        $this->assertSame(1, LogAktivitas::count());
        $this->putJson(self::URL.'/999', self::BARU)->assertNotFound();
    }

    public function test_admin_menambah_fasilitas_baru_tanpa_duplikasi(): void
    {
        $ac = Fasilitas::firstWhere('nama', 'AC');
        $data = self::BARU + ['fasilitas' => [$ac->id], 'fasilitas_baru' => [' Proyektor ', 'tv', 'ac', '']];

        $this->postJson(self::URL, $data)->assertCreated();

        $ruangan = Ruangan::firstWhere('kode', 'A17');
        $this->assertSame(['AC', 'Proyektor', 'TV'], $ruangan->fasilitas()->orderBy('nama')->pluck('nama')->all());
        $this->assertSame(6, Fasilitas::count());
        $this->assertSame(['AC', 'Proyektor', 'TV'], LogAktivitas::sole()->data['fasilitas']);
    }

    public function test_fasilitas_baru_tidak_tersimpan_jika_perubahan_gagal(): void
    {
        LogAktivitas::creating(fn () => throw new RuntimeException('Log gagal.'));

        $this->postJson(self::URL, self::BARU + ['fasilitas_baru' => ['Proyektor']])->assertServerError();

        $this->assertDatabaseMissing('fasilitas', ['nama' => 'Proyektor']);
    }

    public function test_beberapa_ruangan_boleh_tanpa_kode(): void
    {
        $this->postJson(self::URL, ['nama' => 'Laboratorium Baru', 'kode' => '', 'jenis' => 'laboratorium'] + self::BARU)
            ->assertCreated()->assertJsonPath('kode', null);
    }

    #[DataProvider('dataTidakValid')]
    public function test_data_tidak_valid_ditolak(array $ubah, string $kolom): void
    {
        $this->postJson(self::URL, $ubah + self::BARU)->assertUnprocessable()->assertJsonValidationErrors($kolom);
        $this->assertSame(8, Ruangan::count());
    }

    public static function dataTidakValid(): array
    {
        return [
            'nama kosong' => [['nama' => ''], 'nama'],
            'nama sudah ada' => [['nama' => 'A12'], 'nama'],
            'kode sudah ada' => [['kode' => 'A12'], 'kode'],
            'kode terlalu panjang' => [['kode' => str_repeat('A', 21)], 'kode'],
            'jenis asing' => [['jenis' => 'gudang'], 'jenis'],
            'kapasitas nol' => [['kapasitas' => 0], 'kapasitas'],
            'kapasitas melebihi kolom' => [['kapasitas' => 65536], 'kapasitas'],
            'komputer negatif' => [['jumlah_komputer' => -1], 'jumlah_komputer'],
            'komputer pecahan' => [['jumlah_komputer' => 1.5], 'jumlah_komputer'],
            'fasilitas tidak ada' => [['fasilitas' => [999]], 'fasilitas.0'],
            'fasilitas baru terlalu panjang' => [['fasilitas_baru' => [str_repeat('a', 81)]], 'fasilitas_baru.0'],
            'fasilitas baru berulang' => [['fasilitas_baru' => ['Proyektor', 'proyektor']], 'fasilitas_baru.0'],
            'fasilitas baru bukan teks' => [['fasilitas_baru' => [['Proyektor']]], 'fasilitas_baru.0'],
            'status lewat formulir data' => [['is_aktif' => false], 'is_aktif'],
        ];
    }

    public function test_ruangan_kosong_dapat_dinonaktifkan_dan_diaktifkan_kembali(): void
    {
        $this->nonaktifkan()->assertOk()->assertJsonPath('is_aktif', false);
        $this->nonaktifkan()->assertOk();
        $this->patchJson(self::URL."/{$this->a14->id}/status", ['is_aktif' => true])->assertOk()->assertJsonPath('is_aktif', true);

        $this->assertSame([
            ['ruangan.dinonaktifkan', 'aktif', 'nonaktif'],
            ['ruangan.diaktifkan', 'nonaktif', 'aktif'],
        ], LogAktivitas::orderBy('id')->get()
            ->map(fn ($l) => [$l->jenis_tindakan, $l->status_sebelum, $l->status_sesudah])->all());
        $this->patchJson(self::URL."/{$this->a14->id}/status")->assertJsonValidationErrors('is_aktif');
    }

    public function test_pertemuan_mendatang_menahan_penonaktifan_dan_ditampilkan(): void
    {
        $pertemuan = $this->pertemuan('2026-10-19');

        $this->getJson(self::URL."/{$this->a14->id}/konfirmasi-nonaktif")->assertOk()
            ->assertJsonPath('dampak.bisa_dinonaktifkan', false)
            ->assertJsonPath('dampak.pertemuan', [[
                'id' => $pertemuan->id, 'jenis_kegiatan' => 'kuliah', 'kode_mata_kuliah' => 'TI101',
                'mata_kuliah' => 'Basis Data', 'kelas' => 'Paralel 1',
                'tanggal' => '2026-10-19', 'jam_mulai' => '08:00', 'jam_selesai' => '09:40',
            ]]);
        $this->nonaktifkan()->assertConflict()->assertJsonCount(1, 'dampak.pertemuan');
        $this->patch(self::URL."/{$this->a14->id}/status", ['is_aktif' => 0])
            ->assertRedirectToRoute('admin.ruangan.konfirmasi-nonaktif', $this->a14->id)->assertSessionHas('error');
        $this->assertTrue($this->a14->fresh()->is_aktif);
        $this->assertModelExists($pertemuan);
        $this->assertSame(0, LogAktivitas::count());

        $pertemuan->update(['ruangan_id' => Ruangan::where('nama', 'A13')->value('id'), 'dipindahkan' => true]);
        $this->nonaktifkan()->assertOk();
    }

    #[DataProvider('waktuPertemuan')]
    public function test_batas_waktu_kegiatan_mendatang(string $tanggal, string $mulai, string $selesai, int $status): void
    {
        $pertemuan = $this->pertemuan($tanggal, $mulai, $selesai);

        $this->nonaktifkan()->assertStatus($status);
        $this->assertModelExists($pertemuan);
    }

    public static function waktuPertemuan(): array
    {
        return [
            'kemarin' => ['2026-10-11', '13:00:00', '15:00:00', 200],
            'hari ini sudah selesai' => ['2026-10-12', '08:00:00', '10:00:00', 200],
            'sedang berlangsung' => ['2026-10-12', '09:00:00', '10:40:00', 409],
            'hari ini belum mulai' => ['2026-10-12', '13:00:00', '14:40:00', 409],
        ];
    }

    public function test_pertemuan_dari_jadwal_yang_dihapus_tidak_menahan(): void
    {
        $this->pertemuan('2026-10-19')->jadwal->delete();

        $this->nonaktifkan()->assertOk();
    }

    #[DataProvider('statusPeminjaman')]
    public function test_hanya_peminjaman_disetujui_yang_menahan(string $status, int $respons): void
    {
        $pinjam = $this->pinjam($status);

        $this->nonaktifkan()->assertStatus($respons);
        $this->assertSame($status, $pinjam->fresh()->status);
    }

    public static function statusPeminjaman(): array
    {
        return [
            'disetujui' => ['disetujui', 409], 'menunggu' => ['menunggu', 200], 'ditolak' => ['ditolak', 200],
            'dibatalkan' => ['dibatalkan', 200], 'dialihkan' => ['dialihkan', 200], 'selesai' => ['selesai', 200],
        ];
    }

    public function test_dampak_memisahkan_peminjaman_disetujui_dan_menunggu(): void
    {
        $disetujui = $this->pinjam('disetujui');
        $menunggu = $this->pinjam('menunggu');
        $this->pinjam('ditolak');
        $this->pinjam('disetujui', '2026-10-09');

        $this->getJson(self::URL."/{$this->a14->id}/konfirmasi-nonaktif")->assertOk()
            ->assertJsonCount(1, 'dampak.peminjaman_disetujui')->assertJsonPath('dampak.peminjaman_disetujui.0.id', $disetujui->id)
            ->assertJsonCount(1, 'dampak.peminjaman_menunggu')->assertJsonPath('dampak.peminjaman_menunggu.0.id', $menunggu->id);
    }

    public function test_perubahan_dibatalkan_jika_pencatatan_gagal(): void
    {
        LogAktivitas::creating(fn () => throw new RuntimeException('Log gagal.'));

        $this->postJson(self::URL, self::BARU)->assertServerError();
        $this->nonaktifkan()->assertServerError();
        $this->assertSame(8, Ruangan::count());
        $this->assertTrue($this->a14->fresh()->is_aktif);
    }
}

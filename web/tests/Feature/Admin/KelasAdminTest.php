<?php

namespace Tests\Feature\Admin;

use App\Models\JadwalUtama;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataKuliah;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use RuntimeException;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class KelasAdminTest extends AuthDatabaseTestCase
{
    private const URL = '/admin/kelas';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function buatSemester(string $tahun = '2026/2027', string $jenis = 'ganjil', ?int $aktif = 1): Semester
    {
        return Semester::create([
            'tahun_akademik' => $tahun, 'jenis' => $jenis, 'aktif' => $aktif,
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ]);
    }

    private function buatMk(string $kode = 'TI101', string $nama = 'Basis Data', string $jenis = 'teori', ?int $teoriId = null): MataKuliah
    {
        return MataKuliah::create([
            'kode' => $kode, 'nama' => $nama, 'sks' => $jenis === 'praktikum' ? 1 : 3,
            'jenis' => $jenis, 'kategori' => 'wajib', 'teori_id' => $teoriId,
        ]);
    }

    public function test_hanya_admin_aktif_dapat_mengakses_modul_kelas(): void
    {
        $semester = $this->buatSemester();
        $mk = $this->buatMk();
        $kelas = Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Reguler']);
        $mahasiswa = User::factory()->create();
        $dosen = User::factory()->dosen()->create();
        $nonaktif = User::factory()->admin()->create(['username' => 'admin-nonaktif', 'is_active' => false]);
        $admin = User::factory()->admin()->create();

        foreach ([self::URL, self::URL.'/tambah', self::URL."/$kelas->id/edit"] as $url) {
            $this->get($url)->assertRedirectToRoute('login');
            $this->actingAs($mahasiswa)->get($url)->assertForbidden();
            $this->actingAs($dosen)->get($url)->assertForbidden();
            $this->actingAs($nonaktif)->get($url)->assertRedirectToRoute('login');
        }

        foreach ([null, $mahasiswa, $dosen, $nonaktif] as $aktor) {
            $status = $aktor?->is_active ? 403 : 401;
            if ($aktor) {
                $this->actingAs($aktor);
            } else {
                auth()->logout();
            }
            $this->postJson(self::URL, [
                'semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Paralel 1',
            ])->assertStatus($status);
            $this->putJson(self::URL."/$kelas->id", [
                'semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Ubah',
            ])->assertStatus($status);
            $this->deleteJson(self::URL."/$kelas->id")->assertStatus($status);
        }

        $this->actingAs($admin)->get(self::URL)->assertOk()
            ->assertSee(['Tambah kelas', 'Basis Data']);
        $this->assertModelExists($kelas);
    }

    public function test_daftar_filter_pencarian_teori_praktikum_dan_status_pj_aktif(): void
    {
        $admin = User::factory()->admin()->create();
        $pjUser = User::factory()->create(['name' => 'Rina PJ', 'username' => '241081710099']);
        $s1 = $this->buatSemester('2026/2027', 'ganjil', 1);
        $s2 = $this->buatSemester('2026/2027', 'genap', null);

        $teori = $this->buatMk('TI101', 'Basis Data', 'teori');
        $this->buatMk('TI101P', 'Praktikum Basis Data', 'praktikum', $teori->id);
        $lain = $this->buatMk('TI202', 'Jaringan Komputer', 'teori');

        $kelasUtama = Kelas::create(['semester_id' => $s1->id, 'mata_kuliah_id' => $teori->id, 'nama' => 'Paralel 1']);
        PenugasanPj::create([
            'kelas_id' => $kelasUtama->id, 'mahasiswa_id' => $pjUser->id,
            'mulai_pada' => now(), 'aktif' => 1,
        ]);
        Kelas::create(['semester_id' => $s2->id, 'mata_kuliah_id' => $lain->id, 'nama' => 'Reguler']);

        foreach (range(1, 15) as $i) {
            Kelas::create(['semester_id' => $s1->id, 'mata_kuliah_id' => $lain->id, 'nama' => "K$i"]);
        }

        $this->actingAs($admin);

        // Paginasi (total 17 kelas, halaman 1 = 15, halaman 2 = 2).
        $this->getJson(self::URL)->assertOk()->assertJsonPath('total', 17)->assertJsonCount(15, 'data');
        $this->getJson(self::URL.'?page=2')->assertOk()->assertJsonCount(2, 'data');

        // Tampilan web memuat informasi teori-praktikum dan PJ aktif.
        $this->get(self::URL."?semester_id=$s1->id&mata_kuliah_id=$teori->id")->assertOk()
            ->assertSee(['Basis Data, Paralel 1', 'Praktikum Basis Data', 'PJ Rina PJ', '241081710099', 'Belum ada jadwal'])
            ->assertDontSee('Belum ada PJ</span>', false)
            ->assertViewHas('kelasList', fn ($kelas) => $kelas->pluck('nama')->all() === ['Paralel 1']);

        // Pencarian kode MK, nama MK, nama kelas, dan escape wildcard %.
        foreach (['TI101', 'Basis', 'Paralel 1'] as $term) {
            $this->getJson(self::URL.'?q='.urlencode($term))->assertOk()
                ->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $kelasUtama->id);
        }
        $this->getJson(self::URL.'?q=%25')->assertOk()->assertJsonPath('total', 0);
        $this->get(self::URL."?semester_id=$s2->id")->assertOk()
            ->assertSee(['Jaringan Komputer', 'Belum ada PJ'])->assertDontSee('Rina PJ');
        $this->getJson(self::URL.'?tanpa_pj=1')->assertJsonPath('total', 16);
        $this->get(self::URL."?mata_kuliah_id=$teori->id&tanpa_pj=1")->assertSee('Semua kelas sudah punya PJ');
        $this->get(self::URL.'?q=tidak-ada')->assertOk()->assertSee('Tidak ada yang cocok');
    }

    public function test_tambah_ubah_dan_validasi_duplikasi_kelas(): void
    {
        $admin = User::factory()->admin()->create();
        $s1 = $this->buatSemester('2026/2027', 'ganjil', 1);
        $s2 = $this->buatSemester('2026/2027', 'genap', null);
        $mk1 = $this->buatMk('TI101', 'Basis Data');
        $mk2 = $this->buatMk('TI102', 'Pemrograman Web');

        $this->actingAs($admin);
        $this->get(self::URL.'/tambah')->assertOk()->assertSee('Simpan kelas');

        // Buat kelas paralel 1 dan paralel 2 pada MK & semester yang sama.
        $this->post(self::URL, [
            'semester_id' => $s1->id, 'mata_kuliah_id' => $mk1->id, 'nama' => 'Paralel 1',
        ])->assertRedirect(route('admin.kelas.index', ['semester_id' => $s1->id]))->assertSessionHas('success');

        $this->postJson(self::URL, [
            'semester_id' => $s1->id, 'mata_kuliah_id' => $mk1->id, 'nama' => 'Paralel 2',
        ])->assertCreated()->assertJsonPath('nama', 'Paralel 2');

        // Nama sama di semester atau mata kuliah berbeda tetap diizinkan.
        $this->postJson(self::URL, [
            'semester_id' => $s2->id, 'mata_kuliah_id' => $mk1->id, 'nama' => 'Paralel 1',
        ])->assertCreated();
        $this->postJson(self::URL, [
            'semester_id' => $s1->id, 'mata_kuliah_id' => $mk2->id, 'nama' => 'Paralel 1',
        ])->assertCreated();

        // Duplikasi (semester_id, mata_kuliah_id, nama) ditolak.
        $this->postJson(self::URL, [
            'semester_id' => $s1->id, 'mata_kuliah_id' => $mk1->id, 'nama' => 'Paralel 1',
        ])->assertJsonValidationErrors('nama');

        // Validasi input kosong & melebihi 30 karakter.
        $this->postJson(self::URL, [])->assertJsonValidationErrors(['semester_id', 'mata_kuliah_id', 'nama']);
        $this->postJson(self::URL, [
            'semester_id' => $s1->id, 'mata_kuliah_id' => $mk1->id, 'nama' => str_repeat('A', 31),
        ])->assertJsonValidationErrors('nama');

        // Ubah kelas: duplikat ditolak, perubahan valid berhasil & tercatat.
        $paralel2 = Kelas::where('semester_id', $s1->id)->where('mata_kuliah_id', $mk1->id)->where('nama', 'Paralel 2')->sole();
        $this->get(self::URL."/$paralel2->id/edit")->assertOk()->assertSee('Paralel 2');

        $this->putJson(self::URL."/$paralel2->id", [
            'semester_id' => $s1->id, 'mata_kuliah_id' => $mk1->id, 'nama' => 'Paralel 1',
        ])->assertJsonValidationErrors('nama');

        $this->put(self::URL."/$paralel2->id", [
            'semester_id' => $s1->id, 'mata_kuliah_id' => $mk1->id, 'nama' => 'Paralel B',
        ])->assertRedirect(route('admin.kelas.index', ['semester_id' => $s1->id]))->assertSessionHas('success');

        $this->assertSame('Paralel B', $paralel2->refresh()->nama);
        $this->assertDatabaseHas('log_aktivitas', [
            'jenis_tindakan' => 'kelas.dibuat', 'pelaku_id' => $admin->id, 'subjek_id' => $paralel2->id, 'semester_id' => $s1->id,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'jenis_tindakan' => 'kelas.diubah', 'pelaku_id' => $admin->id, 'subjek_id' => $paralel2->id, 'semester_id' => $s1->id,
        ]);
    }

    public function test_praktikum_memakai_kelas_teorinya(): void
    {
        $semester = $this->buatSemester();
        $teori = $this->buatMk();
        $praktikum = $this->buatMk('TI101P', 'Praktikum Basis Data', 'praktikum', $teori->id);
        $lama = Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $praktikum->id, 'nama' => 'Reguler']);
        $this->actingAs(User::factory()->admin()->create());
        $data = ['semester_id' => $semester->id, 'mata_kuliah_id' => $praktikum->id, 'nama' => 'Paralel 1'];

        $this->get(self::URL.'/tambah')->assertOk()->assertSee('TI101')->assertDontSee('TI101P');
        $this->post(self::URL, $data)->assertSessionHasErrors([
            'mata_kuliah_id' => 'Pilih mata kuliah yang tersedia. Praktikum ikut di kelas mata kuliah teorinya.',
        ]);
        $this->postJson(self::URL, [...$data, 'mata_kuliah_id' => 999])->assertJsonValidationErrors('mata_kuliah_id');
        $this->postJson(self::URL, [...$data, 'mata_kuliah_id' => $teori->id])->assertCreated();

        $this->putJson(self::URL."/$lama->id", $data)->assertOk();
        $this->putJson(self::URL."/$lama->id", [...$data, 'mata_kuliah_id' => $teori->id, 'nama' => 'Paralel 2'])->assertOk();
        $this->putJson(self::URL."/$lama->id", $data)->assertJsonValidationErrors('mata_kuliah_id');
    }

    public function test_hapus_kelas_tanpa_riwayat_berhasil_dan_mencatat_log(): void
    {
        $admin = User::factory()->admin()->create();
        $semester = $this->buatSemester();
        $mk = $this->buatMk();
        $kelasWeb = Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Reguler']);
        $kelasJson = Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Paralel 1']);

        $this->actingAs($admin);
        $this->get(self::URL."/$kelasWeb->id/edit")->assertOk()->assertSee('Hapus kelas');

        $this->from(self::URL)->delete(self::URL."/$kelasWeb->id")
            ->assertRedirect(self::URL)->assertSessionHas('success');
        $this->deleteJson(self::URL."/$kelasJson->id")->assertOk()->assertJsonPath('status', 'dihapus');

        $this->assertDatabaseMissing('kelas', ['id' => $kelasWeb->id]);
        $this->assertDatabaseMissing('kelas', ['id' => $kelasJson->id]);
        $this->assertDatabaseHas('log_aktivitas', [
            'jenis_tindakan' => 'kelas.dihapus', 'pelaku_id' => $admin->id,
            'subjek_id' => $kelasWeb->id, 'semester_id' => $semester->id, 'status_sesudah' => 'dihapus',
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'jenis_tindakan' => 'kelas.dihapus', 'pelaku_id' => $admin->id,
            'subjek_id' => $kelasJson->id, 'semester_id' => $semester->id, 'status_sesudah' => 'dihapus',
        ]);
    }

    public function test_hapus_kelas_diblokir_jika_memiliki_pengajuan_pj_penugasan_pj_atau_jadwal(): void
    {
        $admin = User::factory()->admin()->create();
        $mhs = User::factory()->create();
        $s1 = $this->buatSemester('2026/2027', 'ganjil', 1);
        $s2 = $this->buatSemester('2026/2027', 'genap', null);
        $mk = $this->buatMk();
        $ruangan = Ruangan::create(['kode' => 'A12', 'nama' => 'A12', 'jenis' => 'kelas', 'kapasitas' => 40]);

        $kelasPengajuan = Kelas::create(['semester_id' => $s1->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'P1']);
        PengajuanPj::create(['kelas_id' => $kelasPengajuan->id, 'mahasiswa_id' => $mhs->id, 'status' => 'ditolak']);

        $kelasPenugasan = Kelas::create(['semester_id' => $s1->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'P2']);
        PenugasanPj::create([
            'kelas_id' => $kelasPenugasan->id, 'mahasiswa_id' => $mhs->id,
            'mulai_pada' => now()->subDays(2), 'berakhir_pada' => now()->subDay(),
            'alasan_berakhir' => 'mundur', 'aktif' => null,
        ]);

        $kelasJadwal = Kelas::create(['semester_id' => $s1->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'P3']);
        JadwalUtama::create([
            'kelas_id' => $kelasJadwal->id, 'mata_kuliah_id' => $mk->id, 'jenis_kegiatan' => 'kuliah',
            'ruangan_id' => $ruangan->id, 'hari' => 1, 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:30:00',
            'berlaku_mulai' => '2026-08-24', 'berlaku_sampai' => '2026-12-18', 'dibuat_oleh' => $admin->id,
        ]);

        $kelasJadwalSoftDelete = Kelas::create(['semester_id' => $s1->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'P4']);
        $jadwalHapus = JadwalUtama::create([
            'kelas_id' => $kelasJadwalSoftDelete->id, 'mata_kuliah_id' => $mk->id, 'jenis_kegiatan' => 'kuliah',
            'ruangan_id' => $ruangan->id, 'hari' => 2, 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:30:00',
            'berlaku_mulai' => '2026-08-24', 'berlaku_sampai' => '2026-12-18', 'dibuat_oleh' => $admin->id,
        ]);
        $jadwalHapus->delete();

        $this->actingAs($admin);
        foreach ([$kelasPengajuan, $kelasPenugasan, $kelasJadwal, $kelasJadwalSoftDelete] as $kelas) {
            $this->get(self::URL."/$kelas->id/edit")->assertOk()->assertSee('sudah punya riwayat')->assertDontSee('Hapus kelas');
            $this->deleteJson(self::URL."/$kelas->id")->assertConflict();
            $this->from(self::URL)->delete(self::URL."/$kelas->id")
                ->assertRedirect(self::URL)->assertSessionHas('error');
            $this->assertModelExists($kelas);
        }

        // Kelas berriwayat tetap boleh diubah namanya, tetapi tidak boleh dipindahkan semester/mata kuliahnya.
        $this->putJson(self::URL."/$kelasPenugasan->id", [
            'semester_id' => $s2->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'P2',
        ])->assertConflict();
        $this->putJson(self::URL."/$kelasPenugasan->id", [
            'semester_id' => $s1->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'P2-Revisi',
        ])->assertOk()->assertJsonPath('nama', 'P2-Revisi');
        $this->assertDatabaseMissing('log_aktivitas', ['jenis_tindakan' => 'kelas.dihapus']);
    }

    public function test_kegagalan_pencatatan_log_membatalkan_tambah_ubah_dan_hapus_kelas(): void
    {
        $admin = User::factory()->admin()->create();
        $semester = $this->buatSemester();
        $mk = $this->buatMk();
        $kelas = Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Reguler']);

        $this->actingAs($admin);
        LogAktivitas::creating(fn () => false);
        $this->withoutExceptionHandling();

        foreach ([
            fn () => $this->postJson(self::URL, [
                'semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Paralel 1',
            ]),
            fn () => $this->putJson(self::URL."/$kelas->id", [
                'semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Berubah',
            ]),
            fn () => $this->deleteJson(self::URL."/$kelas->id"),
        ] as $aksi) {
            try {
                $aksi();
                $this->fail('Transaksi tanpa log harus dibatalkan.');
            } catch (RuntimeException $e) {
                $this->assertSame('Pencatatan aktivitas kelas gagal.', $e->getMessage());
            }
        }

        $this->assertDatabaseCount('kelas', 1);
        $this->assertSame('Reguler', $kelas->refresh()->nama);
        $this->assertDatabaseCount('log_aktivitas', 0);
    }
}

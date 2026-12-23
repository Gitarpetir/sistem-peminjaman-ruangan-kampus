<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataKuliah;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use App\Services\PenugasanPjService;
use RuntimeException;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class SemesterAdminTest extends AuthDatabaseTestCase
{
    private const URL = '/admin/semester';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_hanya_admin_aktif_dapat_mengakses_modul_semester_dan_menu_navigasi(): void
    {
        $semester = Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ]);
        $mahasiswa = User::factory()->create();
        $dosen = User::factory()->dosen()->create();
        $nonaktif = User::factory()->admin()->create(['username' => 'admin-nonaktif', 'is_active' => false]);
        $admin = User::factory()->admin()->create();

        foreach ([self::URL, self::URL.'/tambah', self::URL."/$semester->id/edit"] as $url) {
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
                'tahun_akademik' => '2027/2028', 'jenis' => 'ganjil',
                'tanggal_mulai' => '2027-08-23', 'tanggal_selesai' => '2027-12-17',
            ])->assertStatus($status);
            $this->putJson(self::URL."/$semester->id", [
                'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil',
                'tanggal_mulai' => '2026-08-25', 'tanggal_selesai' => '2026-12-19',
            ])->assertStatus($status);
            $this->patchJson(self::URL."/$semester->id/aktifkan")->assertStatus($status);
        }

        $this->actingAs($mahasiswa)->get(route('mahasiswa.jadwal.index'))->assertOk()
            ->assertDontSee('Semester &amp; Kelas', false);
        $this->actingAs($dosen)->get(route('dosen.jadwal.index'))->assertOk()
            ->assertDontSee('Semester &amp; Kelas', false);
        $this->actingAs($admin)->get(self::URL)->assertOk()
            ->assertSee('Semester &amp; Kelas', false);
    }

    public function test_admin_dapat_melihat_daftar_menambah_dan_mengubah_semester_beserta_log(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->get(self::URL)->assertOk()
            ->assertSee('Belum ada data semester')
            ->assertSee('Belum ada semester aktif');

        $this->get(self::URL.'/tambah')->assertOk()->assertSee('Formulir Semester Baru');

        $this->post(self::URL, [
            'tahun_akademik' => '2026/2027',
            'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24',
            'tanggal_selesai' => '2026-12-18',
        ])->assertRedirect(self::URL)->assertSessionHas('success');

        $semester = Semester::where('tahun_akademik', '2026/2027')->where('jenis', 'ganjil')->sole();
        $this->assertNull($semester->aktif);

        $mk = MataKuliah::create([
            'kode' => 'TI101', 'nama' => 'Basis Data', 'sks' => 3, 'jenis' => 'teori', 'kategori' => 'wajib',
        ]);
        Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Reguler']);

        $this->get(self::URL)->assertOk()
            ->assertSee('Ganjil 2026/2027')
            ->assertSee('1 kelas')
            ->assertSee("aktifkan-semester-$semester->id");

        $this->get(self::URL."/$semester->id/edit")->assertOk()->assertSee('2026/2027');

        $this->put(self::URL."/$semester->id", [
            'tahun_akademik' => '2026/2027',
            'jenis' => 'genap',
            'tanggal_mulai' => '2027-02-01',
            'tanggal_selesai' => '2027-06-18',
        ])->assertRedirect(self::URL)->assertSessionHas('success');

        $semester->refresh();
        $this->assertSame('genap', $semester->jenis);
        $this->assertNull($semester->aktif);

        $logs = LogAktivitas::where('subjek_id', $semester->id)->orderBy('id')->get();
        $this->assertSame(['semester.dibuat', 'semester.diubah'], $logs->pluck('jenis_tindakan')->all());
        $this->assertSame([$admin->id, $admin->id], $logs->pluck('pelaku_id')->all());
        $this->assertTrue($logs->first()->subjek->is($semester));
        $this->assertSame($semester->id, $logs->last()->semester_id);
    }

    public function test_validasi_format_tahun_rentang_tanggal_duplikasi_dan_kolom_terlarang(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $awal = Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ]);
        $kedua = Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'genap',
            'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-18',
        ]);

        $this->postJson(self::URL, [])
            ->assertJsonValidationErrors(['tahun_akademik', 'jenis', 'tanggal_mulai', 'tanggal_selesai']);

        foreach (['2026', '2026/2026', '2026/2028', 'abcd/efgh'] as $tahunSalah) {
            $this->postJson(self::URL, [
                'tahun_akademik' => $tahunSalah, 'jenis' => 'ganjil',
                'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
            ])->assertJsonValidationErrors('tahun_akademik');
        }

        $this->postJson(self::URL, [
            'tahun_akademik' => '2027/2028', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2027-08-24', 'tanggal_selesai' => '2027-08-24',
        ])->assertJsonValidationErrors('tanggal_selesai');

        $this->postJson(self::URL, [
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ])->assertJsonValidationErrors('tahun_akademik');

        $this->putJson(self::URL."/$kedua->id", [
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ])->assertJsonValidationErrors('tahun_akademik');

        $this->postJson(self::URL, [
            'tahun_akademik' => '2028/2029', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2028-08-24', 'tanggal_selesai' => '2028-12-18',
            'aktif' => 1,
        ])->assertJsonValidationErrors('aktif');

        $this->putJson(self::URL."/$awal->id", [
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
            'aktifkan' => true,
        ])->assertJsonValidationErrors('aktifkan');

        $this->assertDatabaseCount('semester', 2);
    }

    public function test_aktivasi_dan_pergantian_semester_mengakhiri_pj_tercatat_dan_aman_diulang(): void
    {
        $admin = User::factory()->admin()->create();
        $mhsPj = User::factory()->create();
        $mhsMenunggu = User::factory()->create();
        $s1 = Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ]);
        $s2 = Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'genap',
            'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-18',
        ]);
        $s3 = Semester::create([
            'tahun_akademik' => '2027/2028', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2027-08-23', 'tanggal_selesai' => '2027-12-17',
        ]);

        // Aktivasi pertama saat belum ada semester aktif.
        $this->actingAs($admin);
        $this->patch(self::URL."/$s1->id/aktifkan", ['semester_aktif_id' => ''])
            ->assertRedirect(self::URL)->assertSessionHas('success');
        $this->assertSame(1, $s1->refresh()->aktif);
        $this->assertDatabaseHas('log_aktivitas', [
            'jenis_tindakan' => 'semester.diaktifkan', 'pelaku_id' => $admin->id, 'semester_id' => $s1->id,
        ]);

        // Buat kelas, PJ aktif, dan pengajuan PJ menunggu pada semester 1.
        $mk = MataKuliah::create([
            'kode' => 'TI101', 'nama' => 'Basis Data', 'sks' => 3, 'jenis' => 'teori', 'kategori' => 'wajib',
        ]);
        $kelasA = Kelas::create(['semester_id' => $s1->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'A']);
        $kelasB = Kelas::create(['semester_id' => $s1->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'B']);

        $pjService = app(PenugasanPjService::class);
        $this->actingAs($mhsPj);
        $pengajuanAktifId = $pjService->ajukan($kelasA->id);
        $this->actingAs($mhsMenunggu);
        $pengajuanTundaId = $pjService->ajukan($kelasB->id);
        $this->actingAs($admin);
        $pjService->setujui($pengajuanAktifId);

        $this->get(self::URL)->assertOk()
            ->assertSee('Semester Aktif Saat Ini')
            ->assertSee('1 PJ aktif')
            ->assertSee('1 pengajuan PJ menunggu')
            ->assertSee('Seluruh penugasan PJ aktif semester sebelumnya (1 penugasan) akan langsung berakhir.');

        // Permintaan basi (mengira belum ada semester aktif padahal s1 sudah aktif) ditolak 409.
        $this->patchJson(self::URL."/$s2->id/aktifkan", ['semester_aktif_id' => null])->assertConflict();

        // Ganti semester aktif dari s1 -> s2.
        $this->patch(self::URL."/$s2->id/aktifkan", ['semester_aktif_id' => $s1->id])
            ->assertRedirect(self::URL)->assertSessionHas('success');

        $this->assertNull($s1->refresh()->aktif);
        $this->assertSame(1, $s2->refresh()->aktif);
        $this->assertSame(1, Semester::where('aktif', 1)->count());
        $this->assertDatabaseHas('penugasan_pj', [
            'pengajuan_id' => $pengajuanAktifId, 'aktif' => null,
            'alasan_berakhir' => 'semester_berganti', 'diakhiri_oleh' => $admin->id,
        ]);
        $this->assertDatabaseHas('pengajuan_pj', [
            'id' => $pengajuanTundaId, 'status' => 'dibatalkan', 'alasan' => 'Semester berganti.',
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'jenis_tindakan' => 'pj.semester_berganti', 'pengguna_terkait_id' => $mhsPj->id, 'semester_id' => $s1->id,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'jenis_tindakan' => 'pj.dibatalkan', 'subjek_id' => $pengajuanTundaId, 'semester_id' => $s1->id,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'jenis_tindakan' => 'semester.diaktifkan', 'subjek_id' => $s2->id, 'semester_id' => $s2->id,
        ]);

        // Mengaktifkan ulang semester yang sudah aktif bersifat idempotent (tidak menggandakan log).
        $jumlahLog = LogAktivitas::count();
        $this->patchJson(self::URL."/$s2->id/aktifkan", ['semester_aktif_id' => $s1->id])->assertOk();
        $this->patchJson(self::URL."/$s2->id/aktifkan")->assertOk();
        $this->assertSame($jumlahLog, LogAktivitas::count());

        // Permintaan basi dari s1 -> s3 ditolak karena s1 sudah tidak aktif.
        $this->patchJson(self::URL."/$s3->id/aktifkan", ['semester_aktif_id' => $s1->id])->assertConflict();
        $this->from(self::URL)->patch(self::URL."/$s3->id/aktifkan", ['semester_aktif_id' => $s1->id])
            ->assertRedirect(self::URL)->assertSessionHas('error');
        $this->assertSame(1, $s2->refresh()->aktif);
        $this->assertNull($s3->refresh()->aktif);
    }

    public function test_tambah_semester_langsung_aktif_mengakhiri_pj_semester_sebelumnya(): void
    {
        $admin = User::factory()->admin()->create();
        $mhs = User::factory()->create();
        $lama = Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil', 'aktif' => 1,
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ]);
        $mk = MataKuliah::create([
            'kode' => 'TI101', 'nama' => 'Basis Data', 'sks' => 3, 'jenis' => 'teori', 'kategori' => 'wajib',
        ]);
        $kelas = Kelas::create(['semester_id' => $lama->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Reguler']);

        $pjService = app(PenugasanPjService::class);
        $this->actingAs($mhs);
        $pengajuanId = $pjService->ajukan($kelas->id);
        $this->actingAs($admin);
        $pjService->setujui($pengajuanId);

        $this->post(self::URL, [
            'tahun_akademik' => '2026/2027', 'jenis' => 'genap',
            'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-18',
            'aktifkan' => '1',
        ])->assertRedirect(self::URL)->assertSessionHas('success');

        $baru = Semester::where('tahun_akademik', '2026/2027')->where('jenis', 'genap')->sole();
        $this->assertNull($lama->refresh()->aktif);
        $this->assertSame(1, $baru->aktif);
        $this->assertSame(0, PenugasanPj::where('aktif', 1)->count());
        $this->assertDatabaseHas('penugasan_pj', ['pengajuan_id' => $pengajuanId, 'alasan_berakhir' => 'semester_berganti']);
        $this->assertDatabaseHas('log_aktivitas', ['jenis_tindakan' => 'semester.dibuat', 'subjek_id' => $baru->id]);
        $this->assertDatabaseHas('log_aktivitas', ['jenis_tindakan' => 'semester.diaktifkan', 'subjek_id' => $baru->id]);
    }

    public function test_kegagalan_pencatatan_log_membatalkan_simpan_dan_pergantian_semester(): void
    {
        $admin = User::factory()->admin()->create();
        $mhs = User::factory()->create();
        $s1 = Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil', 'aktif' => 1,
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ]);
        $s2 = Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'genap',
            'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-18',
        ]);
        $mk = MataKuliah::create([
            'kode' => 'TI101', 'nama' => 'Basis Data', 'sks' => 3, 'jenis' => 'teori', 'kategori' => 'wajib',
        ]);
        $kelas = Kelas::create(['semester_id' => $s1->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Reguler']);

        $pjService = app(PenugasanPjService::class);
        $this->actingAs($mhs);
        $pengajuanId = $pjService->ajukan($kelas->id);
        $this->actingAs($admin);
        $pjService->setujui($pengajuanId);

        $logAwal = LogAktivitas::count();
        LogAktivitas::creating(fn () => false);
        $this->withoutExceptionHandling();

        foreach ([
            fn () => $this->postJson(self::URL, [
                'tahun_akademik' => '2027/2028', 'jenis' => 'ganjil',
                'tanggal_mulai' => '2027-08-23', 'tanggal_selesai' => '2027-12-17',
            ]),
            fn () => $this->putJson(self::URL."/$s2->id", [
                'tahun_akademik' => '2026/2027', 'jenis' => 'genap',
                'tanggal_mulai' => '2027-02-02', 'tanggal_selesai' => '2027-06-19',
            ]),
            fn () => $this->patchJson(self::URL."/$s2->id/aktifkan", ['semester_aktif_id' => $s1->id]),
        ] as $aksi) {
            try {
                $aksi();
                $this->fail('Transaksi tanpa log harus dibatalkan.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('gagal', $e->getMessage());
            }
        }

        $this->assertDatabaseCount('semester', 2);
        $this->assertSame('2027-02-01', $s2->refresh()->tanggal_mulai->format('Y-m-d'));
        $this->assertSame(1, $s1->refresh()->aktif);
        $this->assertNull($s2->aktif);
        $this->assertDatabaseHas('penugasan_pj', ['pengajuan_id' => $pengajuanId, 'aktif' => 1]);
        $this->assertSame($logAwal, LogAktivitas::count());
    }
}

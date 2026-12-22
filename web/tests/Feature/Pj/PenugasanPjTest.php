<?php

namespace Tests\Feature\Pj;

use App\Events\AktivitasPj;
use App\Models\JadwalUtama;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataKuliah;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use App\Services\AksesPjService;
use App\Services\PenugasanPjService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class PenugasanPjTest extends AuthDatabaseTestCase
{
    private PenugasanPjService $pj;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pj = app(PenugasanPjService::class);
        User::factory()->admin()->create(['id' => 1]);
        User::factory()->create(['id' => 2]);
        User::factory()->create(['id' => 3]);
        User::factory()->dosen()->create(['id' => 4]);
        User::factory()->admin()->create(['id' => 5, 'username' => 'admin-uji']);

        foreach ([
            [1, '2026/2027', 'ganjil', '2026-08-24', '2026-12-18'],
            [2, '2026/2027', 'genap', '2027-02-01', '2027-06-18'],
            [3, '2027/2028', 'ganjil', '2027-08-23', '2027-12-17'],
        ] as [$id, $tahun, $jenis, $mulai, $selesai]) {
            Semester::forceCreate([
                'id' => $id, 'tahun_akademik' => $tahun, 'jenis' => $jenis,
                'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai,
                'aktif' => $id === 1 ? 1 : null,
            ]);
        }
        $teori = MataKuliah::create([
            'kode' => 'TI101', 'nama' => 'Basis Data', 'sks' => 3,
            'jenis' => 'teori', 'kategori' => 'wajib',
        ]);
        foreach ([[11, 1, 'A'], [12, 1, 'B'], [21, 2, 'A']] as [$id, $semester, $nama]) {
            Kelas::forceCreate([
                'id' => $id, 'semester_id' => $semester, 'mata_kuliah_id' => $teori->id, 'nama' => $nama,
            ]);
        }

    }

    private function masuk(int $id): void
    {
        $this->actingAs(User::findOrFail($id));
    }

    private function ajukan(int $user, int $kelas = 11): int
    {
        $this->masuk($user);

        return $this->pj->ajukan($kelas);
    }

    private function ditolak(callable $aksi, int $status = 409): void
    {
        try {
            $aksi();
            $this->fail('Tindakan seharusnya ditolak.');
        } catch (HttpException $e) {
            $this->assertSame($status, $e->getStatusCode());
        }
    }

    public function test_sidebar_jadwal_mengikuti_penugasan_pj_aktif(): void
    {
        $this->withoutVite();
        $id = $this->ajukan(2);
        $this->masuk(1);
        $this->pj->setujui($id);
        $this->masuk(2);
        $this->get(route('mahasiswa.jadwal.index'))->assertOk()
            ->assertSee('PJ Aktif')->assertSee('Mata Kuliah Saya')->assertSee('Data jadwal belum tersedia');
        $this->masuk(1);
        $this->pj->gantiSemester(1, 2);
        $this->masuk(2);
        $this->get(route('mahasiswa.jadwal.index'))->assertOk()
            ->assertDontSee('PJ Aktif')->assertDontSee('Mata Kuliah Saya');
    }

    public function test_pengajuan_dan_pembatalan_hanya_oleh_pemilik(): void
    {
        $url = route('mahasiswa.pj.ajukan', 11);
        $this->post($url)->assertRedirectToRoute('login');
        $this->masuk(4);
        $this->post($url)->assertForbidden();
        $this->masuk(2);
        $this->post($url, ['mahasiswa_id' => 3])->assertRedirect();
        $this->assertDatabaseHas('pengajuan_pj', ['mahasiswa_id' => 2, 'status' => 'menunggu']);
        $this->post($url)->assertConflict();
        $this->masuk(3);
        $this->post(route('mahasiswa.pj.batalkan', 1))->assertForbidden();
        $this->masuk(2);
        $this->post(route('mahasiswa.pj.batalkan', 1))->assertRedirect();
        $this->masuk(1);
        $this->ditolak(fn () => $this->pj->setujui(1));
        $this->assertDatabaseHas('pengajuan_pj', ['status' => 'dibatalkan']);
    }

    public function test_persetujuan_hanya_menolak_pesaing_di_kelas_yang_sama(): void
    {
        $a = $this->ajukan(2);
        $b = $this->ajukan(3);
        $c = $this->ajukan(3, 12);
        $this->ditolak(fn () => $this->pj->setujui($b), 403);
        $this->ditolak(fn () => $this->pj->tolak($a), 403);
        $this->masuk(1);
        $this->pj->setujui($a);
        $this->ditolak(fn () => $this->pj->setujui($a));
        $this->ditolak(fn () => $this->pj->setujui($b));
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $b, 'status' => 'ditolak']);
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $c, 'status' => 'menunggu']);
        $this->assertDatabaseCount('penugasan_pj', 1);
        $log = DB::table('log_aktivitas')->where('jenis_tindakan', 'pj.ditolak')->sole();
        $this->assertNull($log->pelaku_id);
        $this->assertSame(1, $log->semester_id);
        $this->assertSame($b, $log->subjek_id);
        $this->assertSame(11, json_decode($log->data, true)['kelas_id']);
        $this->assertSame('menunggu', $log->status_sebelum);
        $this->assertSame('ditolak', $log->status_sesudah);
        $this->assertNotNull($log->alasan);
        $this->pj->tolak($c, 'Calon belum tersedia');
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $c, 'diputuskan_oleh' => 1, 'alasan' => 'Calon belum tersedia']);
        $this->ditolak(fn () => $this->ajukan(3));
    }

    public function test_mundur_satu_kelas_dan_pencabutan_tetap_menyimpan_riwayat(): void
    {
        $a = $this->ajukan(2);
        $b = $this->ajukan(2, 12);
        $this->masuk(1);
        $this->pj->setujui($a);
        $this->pj->setujui($b);
        $this->assertEqualsCanonicalizing([11, 12], User::findOrFail(2)->penugasanPjAktif()->pluck('kelas_id')->all());
        $this->assertTrue(PengajuanPj::findOrFail($a)->penugasan->is(Kelas::findOrFail(11)->penugasanAktif));
        $this->masuk(3);
        $this->ditolak(fn () => $this->pj->mundur(1, true), 403);
        $this->masuk(2);
        $this->ditolak(fn () => $this->pj->cabut(1), 403);
        $url = route('mahasiswa.pj.mundur', 1);
        $this->postJson($url)->assertUnprocessable();
        $this->post($url, ['konfirmasi' => true])->assertRedirect();
        $akses = app(AksesPjService::class);
        $this->assertFalse($akses->bolehKelola(11));
        $this->assertTrue($akses->bolehKelola(12));
        $this->assertDatabaseHas('penugasan_pj', ['id' => 1, 'aktif' => null, 'alasan_berakhir' => 'mundur']);
        $baru = $this->ajukan(3);
        $this->masuk(1);
        $this->pj->setujui($baru);
        $this->pj->cabut(3);
        $this->assertDatabaseHas('penugasan_pj', ['id' => 3, 'aktif' => null, 'alasan_berakhir' => 'dicabut']);
        $this->assertDatabaseCount('penugasan_pj', 3);
        $this->ajukan(2);
        $this->assertSame('mahasiswa', auth()->user()->role);
    }

    public function test_teori_dan_praktikum_berbagi_kelas_tetapi_tidak_berbagi_paralel_atau_semester(): void
    {
        $akses = app(AksesPjService::class);
        $id = $this->ajukan(2);
        $this->assertFalse($akses->bolehKelola(11));
        $this->ditolak(fn () => $this->pj->ajukan(21));
        $pending = $this->ajukan(3, 12);
        $this->masuk(1);
        $this->pj->setujui($id);
        $this->masuk(3);
        $this->assertFalse($akses->bolehKelola(11));
        $this->masuk(2);
        $teori = Kelas::findOrFail(11)->mataKuliah;
        $praktikum = $this->praktikum($teori);
        $kuliah = $this->jadwal(11, $teori);
        $lab = $this->jadwal(11, $praktikum);
        $paralel = $this->jadwal(12, $praktikum);
        $this->assertTrue($akses->bolehKelolaJadwal($kuliah->id));
        $this->assertTrue($akses->bolehKelolaJadwal($lab->id));
        $this->assertFalse($akses->bolehKelolaJadwal($paralel->id));
        $this->assertFalse($akses->bolehKelolaJadwal($this->jadwal(21, $teori)->id));
        $this->assertFalse($akses->bolehKelolaJadwal(999));
        $lab->delete();
        $this->assertSoftDeleted($lab);
        $this->assertFalse($akses->bolehKelolaJadwal($lab->id));
        DB::table('semester')->where('id', 1)->update(['aktif' => null]);
        $this->assertFalse($akses->bolehKelola(11));
        $this->assertFalse($akses->bolehKelolaJadwal($kuliah->id));
        $this->masuk(1);
        $this->ditolak(fn () => $this->pj->setujui($pending));
    }

    private function jadwal(int $kelasId, MataKuliah $mk): JadwalUtama
    {
        $semester = Kelas::findOrFail($kelasId)->semester;
        $lab = $mk->jenis === 'praktikum';
        $ruangan = Ruangan::create([
            'nama' => 'Ruang Uji '.$kelasId.' '.$mk->kode, 'jenis' => $lab ? 'laboratorium' : 'kelas', 'kapasitas' => 30,
        ]);

        return JadwalUtama::create([
            'kelas_id' => $kelasId, 'mata_kuliah_id' => $mk->id, 'ruangan_id' => $ruangan->id,
            'jenis_kegiatan' => $lab ? 'praktikum' : 'kuliah', 'hari' => $lab ? 2 : 1,
            'jam_mulai' => '08:00', 'jam_selesai' => $lab ? '09:40' : '10:30',
            'berlaku_mulai' => $semester->tanggal_mulai, 'berlaku_sampai' => $semester->tanggal_selesai, 'dibuat_oleh' => 1,
        ]);
    }

    private function praktikum(MataKuliah $teori): MataKuliah
    {
        return MataKuliah::create([
            'kode' => 'TI101P', 'nama' => 'Praktikum Basis Data', 'sks' => 1,
            'jenis' => 'praktikum', 'kategori' => 'wajib', 'teori_id' => $teori->id,
        ]);
    }

    private function kelasPraktikumTerpisah(): Kelas
    {
        $teori = Kelas::findOrFail(11);
        $praktikum = $this->praktikum($teori->mataKuliah);

        return $praktikum->kelas()->create(['semester_id' => $teori->semester_id, 'nama' => 'A']);
    }

    public function test_praktikum_tidak_bisa_memiliki_pj_sendiri_melalui_pengajuan_langsung(): void
    {
        $kelas = $this->kelasPraktikumTerpisah();
        $id = $this->ajukan(2);
        $this->masuk(1);
        $this->pj->setujui($id);

        $this->masuk(3);
        $respons = $this->postJson(route('mahasiswa.pj.ajukan', $kelas->id));
        $this->assertDatabaseMissing('pengajuan_pj', ['kelas_id' => $kelas->id]);
        $respons->assertUnprocessable();
        $this->assertStringContainsString('PJ praktikum mengikuti PJ kelas teori', $respons->json('message'));
        $this->assertNull($kelas->penugasanAktif);
    }

    public function test_persetujuan_tidak_memberi_pj_terpisah_pada_kelas_praktikum(): void
    {
        $kelas = $this->kelasPraktikumTerpisah();
        $pengajuan = $kelas->pengajuanPj()->create(['mahasiswa_id' => 3, 'status' => 'menunggu']);
        $this->masuk(1);
        try {
            $this->pj->setujui($pengajuan->id);
            $this->fail('Admin berhasil menyetujui PJ independen untuk praktikum.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertStringContainsString('PJ praktikum mengikuti PJ kelas teori', $e->getMessage());
        }
        $this->assertSame('menunggu', $pengajuan->refresh()->status);
        $this->assertDatabaseCount('log_aktivitas', 0);
        $this->assertFalse(PenugasanPj::where('kelas_id', $kelas->id)->exists());
    }

    public function test_nama_paralel_yang_sama_tidak_memberi_akses_ke_mata_kuliah_lain(): void
    {
        $mk = MataKuliah::create([
            'kode' => 'TI102', 'nama' => 'Jaringan', 'jenis' => 'teori', 'kategori' => 'wajib', 'sks' => 3,
        ]);
        $lain = $mk->kelas()->create(['semester_id' => 1, 'nama' => 'A']);
        $jadwal = $this->jadwal($lain->id, $mk);
        $awal = $this->jadwal(11, Kelas::findOrFail(11)->mataKuliah);
        $akses = app(AksesPjService::class);
        $a = $this->ajukan(2);
        $this->masuk(1);
        $this->pj->setujui($a);
        $this->masuk(2);
        $this->assertTrue($akses->bolehKelolaJadwal($awal->id));
        $this->assertFalse($akses->bolehKelolaJadwal($jadwal->id));
        $b = $this->ajukan(2, $lain->id);
        $this->masuk(1);
        $this->pj->setujui($b);
        $this->masuk(2);
        $this->assertTrue($akses->bolehKelolaJadwal($jadwal->id));
        $this->pj->mundur(PengajuanPj::findOrFail($a)->penugasan->id, true);
        $this->assertFalse($akses->bolehKelolaJadwal($awal->id));
        $this->assertTrue($akses->bolehKelolaJadwal($jadwal->id));
    }

    public function test_jadwal_ditolak_setelah_pencabutan_dan_saat_akun_nonaktif(): void
    {
        $jadwal = $this->jadwal(11, Kelas::findOrFail(11)->mataKuliah);
        $akses = app(AksesPjService::class);
        $id = $this->ajukan(2);
        $this->masuk(1);
        $this->pj->setujui($id);
        foreach ([1, 3, 4] as $user) {
            $this->masuk($user);
            $this->assertFalse($akses->bolehKelolaJadwal($jadwal->id));
        }
        $this->masuk(2);
        $this->assertTrue($akses->bolehKelolaJadwal($jadwal->id));
        User::whereKey(2)->update(['is_active' => false]);
        $this->assertFalse($akses->bolehKelolaJadwal($jadwal->id));
        User::whereKey(2)->update(['is_active' => true]);
        $this->masuk(1);
        $this->pj->cabut(PenugasanPj::sole()->id);
        $this->masuk(2);
        $this->assertFalse($akses->bolehKelolaJadwal($jadwal->id));
    }

    public function test_status_akun_diperiksa_ulang(): void
    {
        $id = $this->ajukan(2);
        $this->masuk(1);
        DB::table('users')->where('id', 2)->update(['is_active' => 0]);
        $this->ditolak(fn () => $this->pj->setujui($id));
        DB::table('users')->where('id', 1)->update(['is_active' => 0]);
        $this->ditolak(fn () => $this->pj->tolak($id), 403);
        $this->assertDatabaseCount('penugasan_pj', 0);
    }

    public function test_dua_admin_memutuskan_dari_daftar_menunggu_yang_sama(): void
    {
        $a = $this->ajukan(2);
        $b = $this->ajukan(3);
        $this->masuk(1);
        $daftar = DB::table('pengajuan_pj')->where('status', 'menunggu')->orderBy('id')->pluck('id');
        $this->assertSame([$a, $b], $daftar->all());
        // Simulasi setelah kunci dilepas. Transaksi kedua membawa pilihan dari daftar lama.
        $this->masuk(5);
        $this->pj->setujui($b);
        $this->masuk(1);
        $this->ditolak(fn () => $this->pj->setujui($daftar->first()));
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $a, 'status' => 'ditolak']);
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $b, 'diputuskan_oleh' => 5]);
        $this->assertDatabaseHas('penugasan_pj', ['pengajuan_id' => $b, 'aktif' => 1]);
        $this->assertDatabaseCount('penugasan_pj', 1);
    }

    public function test_kegagalan_penolakan_otomatis_membatalkan_semua_perubahan(): void
    {
        $a = $this->ajukan(2);
        $this->ajukan(3);
        $this->masuk(1);
        Event::listen(AktivitasPj::class, function (AktivitasPj $event) {
            abort_if($event->sesudah === 'ditolak', 503);
        });
        $this->ditolak(fn () => $this->pj->setujui($a), 503);
        $this->assertDatabaseCount('penugasan_pj', 0);
        $this->assertSame(2, DB::table('pengajuan_pj')->where('status', 'menunggu')->count());
        $this->assertDatabaseCount('log_aktivitas', 2);
    }

    public function test_log_yang_ditolak_model_membatalkan_persetujuan_dan_penolakan_otomatis(): void
    {
        $id = $this->ajukan(2);
        $this->ajukan(3);
        $this->masuk(1);
        LogAktivitas::creating(fn (LogAktivitas $log) => $log->jenis_tindakan === 'pj.ditolak' ? false : null);
        try {
            $this->pj->setujui($id);
            $this->fail('Persetujuan tanpa riwayat harus dibatalkan.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Pencatatan aktivitas PJ gagal.', $e->getMessage());
        }
        $this->assertSame(2, PengajuanPj::where('status', 'menunggu')->count());
        $this->assertDatabaseCount('penugasan_pj', 0);
        $this->assertDatabaseCount('log_aktivitas', 2);
    }

    public function test_riwayat_mencatat_setiap_tindakan_dan_membatasi_akses(): void
    {
        $this->pj->batalkan($this->ajukan(2));
        $a = $this->ajukan(2);
        $b = $this->ajukan(3);
        $c = $this->ajukan(3, 12);
        $this->masuk(1);
        $this->pj->tolak($c, 'Ditolak admin');
        $this->pj->setujui($a);
        $this->masuk(2);
        $this->pj->mundur(1, true);
        $d = $this->ajukan(3);
        $this->masuk(1);
        $this->pj->setujui($d);
        $this->pj->cabut(2, 'Pencabutan admin');

        $log = LogAktivitas::orderBy('id')->get();
        $this->assertSame([
            'pj.diajukan', 'pj.dibatalkan', 'pj.diajukan', 'pj.diajukan', 'pj.diajukan',
            'pj.ditolak', 'pj.disetujui', 'pj.ditolak', 'pj.mundur', 'pj.diajukan',
            'pj.disetujui', 'pj.dicabut',
        ], $log->pluck('jenis_tindakan')->all());
        $this->assertSame([2, 2, 2, 3, 3, 1, 1, null, 2, 3, 1, 1], $log->pluck('pelaku_id')->all());
        $this->assertSame('Ditolak admin', $log[5]->alasan);
        $this->assertSame('Pencabutan admin', $log[11]->alasan);
        $this->assertSame($b, $log[7]->subjek_id);
        $this->assertSame('menunggu', $log[6]->status_sebelum);
        $this->assertSame('disetujui', $log[6]->status_sesudah);
        $this->assertNotEmpty($log[6]->created_at);
        $this->assertSame(['kelas_id' => 11, 'pengajuan_id' => $a, 'penugasan_id' => 1],
            $log[6]->data);
        foreach ($log as $entri) {
            $this->assertSame(1, $entri->semester->id);
            $this->assertSame($entri->pelaku_id, $entri->pelaku?->id);
            $this->assertSame($entri->data['kelas_id'], $entri->subjek->kelas_id);
            $this->assertSame($entri->penggunaTerkait->id, $entri->subjek->mahasiswa_id);
            $this->assertInstanceOf($entri->data['penugasan_id'] ? PenugasanPj::class : PengajuanPj::class, $entri->subjek);
        }
        $this->assertSame(12, $this->pj->riwayat()->total());
        $this->assertSame(5, $this->pj->riwayat(1, 2)->total());
        $this->masuk(2);
        $this->assertSame(5, $this->pj->riwayat()->total());
        $this->ditolak(fn () => $this->pj->riwayat(1, 3), 403);
        $this->masuk(4);
        $this->ditolak(fn () => $this->pj->riwayat(), 403);
    }

    public function test_pergantian_semester_menjaga_riwayat_dan_aman_diulang(): void
    {
        $a = $this->ajukan(2);
        $b = $this->ajukan(3, 12);
        $this->ditolak(fn () => $this->pj->gantiSemester(1, 2), 403);
        $this->masuk(1);
        $this->pj->setujui($a);
        $lama = DB::table('log_aktivitas')->orderBy('id')->get();
        $this->pj->gantiSemester(1, 2);
        $this->assertDatabaseHas('semester', ['id' => 1, 'aktif' => null]);
        $this->assertDatabaseHas('semester', ['id' => 2, 'aktif' => 1]);
        $this->assertDatabaseHas('penugasan_pj', ['pengajuan_id' => $a, 'aktif' => null,
            'alasan_berakhir' => 'semester_berganti', 'diakhiri_oleh' => 1]);
        $this->assertNotNull(DB::table('penugasan_pj')->value('berakhir_pada'));
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $a, 'status' => 'disetujui']);
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $b, 'status' => 'dibatalkan', 'alasan' => 'Semester berganti.']);
        $this->assertDatabaseHas('log_aktivitas', ['jenis_tindakan' => 'pj.semester_berganti',
            'status_sebelum' => 'aktif', 'pengguna_terkait_id' => 2, 'pelaku_id' => 1, 'semester_id' => 1]);
        $this->assertDatabaseHas('log_aktivitas', ['jenis_tindakan' => 'pj.dibatalkan',
            'subjek_id' => $b, 'alasan' => 'Semester berganti.', 'semester_id' => 1]);
        $this->assertEquals($lama, DB::table('log_aktivitas')->orderBy('id')->limit(3)->get());

        $baru = $this->ajukan(2, 21);
        $this->masuk(1);
        $this->pj->gantiSemester(1, 2);
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $baru, 'status' => 'menunggu']);
        $this->assertSame(5, $this->pj->riwayat(1)->total());
        $this->assertSame(1, $this->pj->riwayat(2)->total());
        $this->pj->gantiSemester(2, 3);
        $this->ditolak(fn () => $this->pj->gantiSemester(1, 2));
        $this->assertDatabaseHas('semester', ['id' => 3, 'aktif' => 1]);
        $this->masuk(2);
        $this->assertSame(3, $this->pj->riwayat(1)->total());
    }

    public function test_gagal_mencatat_pembatalan_mengembalikan_seluruh_pergantian_semester(): void
    {
        $a = $this->ajukan(2);
        $b = $this->ajukan(3, 12);
        $this->masuk(1);
        $this->pj->setujui($a);
        Event::listen(AktivitasPj::class, function (AktivitasPj $event) {
            abort_if($event->tindakan === 'pj.dibatalkan', 503);
        });
        $this->ditolak(fn () => $this->pj->gantiSemester(1, 2), 503);
        $this->assertDatabaseHas('semester', ['id' => 1, 'aktif' => 1]);
        $this->assertDatabaseHas('penugasan_pj', ['pengajuan_id' => $a, 'aktif' => 1]);
        $this->assertDatabaseHas('pengajuan_pj', ['id' => $b, 'status' => 'menunggu']);
        $this->assertDatabaseCount('log_aktivitas', 3);
    }
}

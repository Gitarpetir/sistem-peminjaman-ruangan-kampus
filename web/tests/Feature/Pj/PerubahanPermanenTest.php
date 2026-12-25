<?php

namespace Tests\Feature\Pj;

use App\Models\JadwalUtama;
use App\Models\LogAktivitas;
use App\Models\PengajuanJadwalPermanen;
use App\Models\PenugasanPj;
use App\Models\Pertemuan;
use App\Models\Semester;
use App\Models\User;
use App\Services\PenugasanPjService;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Feature\Jadwal\JadwalTestCase;

class PerubahanPermanenTest extends JadwalTestCase
{
    private const ADMIN = '/admin/perubahan-jadwal';

    private User $pj;

    private JadwalUtama $jadwal;

    private PenugasanPj $penugasan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->jadwal = $this->buatJadwal();
        $this->pj = User::factory()->create(['name' => 'PJ Uji', 'username' => '2410009']);
        $this->penugasan = PenugasanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $this->pj->id, 'mulai_pada' => now(), 'aktif' => 1]);
        $this->actingAs($this->pj);
    }

    private function pertama(?JadwalUtama $jadwal = null): Pertemuan
    {
        return ($jadwal ?? $this->jadwal)->pertemuan()->orderBy('tanggal')->first();
    }

    private function alamat(string $akhiran = ''): string
    {
        return "/mahasiswa/pertemuan/{$this->pertama()->id}/seterusnya{$akhiran}";
    }

    private function usul(array $ubahan = []): array
    {
        return [
            'ruangan_id' => $this->ruangan('A13')->id, 'hari' => 4, 'jam_mulai' => '10:00',
            'tanggal_efektif' => '2026-10-01', 'alasan' => 'Jadwal dosen berubah', ...$ubahan,
        ];
    }

    private function ajukan(array $ubahan = []): TestResponse
    {
        return $this->actingAs($this->pj)->post($this->alamat(), $this->usul($ubahan));
    }

    private function pengajuan(array $ubahan = []): PengajuanJadwalPermanen
    {
        $this->ajukan($ubahan)->assertSessionHas('success');

        return PengajuanJadwalPermanen::latest('id')->first();
    }

    private function putuskan(PengajuanJadwalPermanen $pengajuan, string $aksi, array $isian = []): TestResponse
    {
        return $this->actingAs($this->admin)->from(self::ADMIN)->patch(self::ADMIN."/{$pengajuan->id}/{$aksi}", $isian);
    }

    private function tanggalKelas(): array
    {
        return Pertemuan::query()->orderBy('tanggal')->get()->map(fn (Pertemuan $p) => $p->tanggal->toDateString())->all();
    }

    public function test_hanya_pj_kelas_itu_yang_dapat_mengusulkan_dan_hanya_admin_yang_memutuskan(): void
    {
        $pengajuan = $this->pengajuan();
        foreach ([User::factory()->create(), User::factory()->dosen()->create()] as $pengguna) {
            $this->actingAs($pengguna);
            $this->get($this->alamat())->assertForbidden();
            $this->getJson($this->alamat('/pratinjau').'?'.http_build_query($this->usul()))->assertForbidden();
            $this->post($this->alamat(), $this->usul())->assertForbidden();
            $this->patch("/mahasiswa/usulan-jadwal/{$pengajuan->id}/batalkan")->assertForbidden();
            $this->get(self::ADMIN)->assertForbidden();
            $this->patch(self::ADMIN."/{$pengajuan->id}/setujui")->assertForbidden();
        }
        $this->actingAs($this->pj)->patch(self::ADMIN."/{$pengajuan->id}/setujui")->assertForbidden();
        $this->patch(self::ADMIN."/{$pengajuan->id}/tolak", ['alasan' => 'x'])->assertForbidden();
        $this->assertSame('menunggu', $pengajuan->fresh()->status);
    }

    public function test_usulan_menunggu_tidak_mengubah_jadwal_dan_dapat_dibatalkan(): void
    {
        $awal = $this->tanggalKelas();
        $this->get($this->alamat())->assertOk()->assertSee(['Ubah jadwal tetap', 'Senin, 08.00–09.40 di A12', 'PJ Uji, 2410009']);

        $pengajuan = $this->pengajuan();

        $this->assertSame(['menunggu', 4, '10:00:00', '11:40:00'], [$pengajuan->status, $pengajuan->hari_baru, $pengajuan->jam_mulai_baru, $pengajuan->jam_selesai_baru]);
        $this->assertSame($awal, $this->tanggalKelas());
        $this->assertDatabaseHas('log_aktivitas', ['jenis_tindakan' => 'jadwal_permanen.diajukan', 'pelaku_id' => $this->pj->id]);
        $this->get('/mahasiswa/mata-kuliah')->assertSee(['Usulan jadwal tetap', 'Pindah ke Kamis, 10.00–11.40 di A13', 'Batalkan usulan']);

        $this->ajukan(['hari' => 5])->assertSessionHas('error');
        $this->assertDatabaseCount('pengajuan_jadwal_permanen', 1);

        $batal = "/mahasiswa/usulan-jadwal/{$pengajuan->id}/batalkan";
        $this->patch($batal)->assertSessionHas('success');
        $this->patch($batal)->assertSessionHas('error');
        $this->assertSame('dibatalkan', $pengajuan->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
        $this->pengajuan(['hari' => 5]);
    }

    public static function usulanSalah(): array
    {
        return [
            'tanpa alasan' => [['alasan' => ''], 'alasan'],
            'minggu' => [['hari' => 7], 'hari'],
            'sabtu di ruang kelas' => [['hari' => 6], 'hari'],
            'tanggal lampau' => [['tanggal_efektif' => '2026-08-09'], 'tanggal_efektif'],
            'sebelum semester' => [['tanggal_efektif' => '2026-08-20'], 'tanggal_efektif'],
            'setelah semester' => [['tanggal_efektif' => '2026-12-20'], 'tanggal_efektif'],
            'tidak ada pertemuan tersisa' => [['tanggal_efektif' => '2026-12-18'], 'tanggal_efektif'],
            'lewat jam tutup' => [['jam_mulai' => '17:00'], 'jam_mulai'],
        ];
    }

    #[DataProvider('usulanSalah')]
    public function test_usulan_yang_melanggar_aturan_ditolak(array $ubahan, string $kolom): void
    {
        $this->ajukan($ubahan)->assertRedirect($this->alamat())->assertSessionHasErrors($kolom);
        $this->assertDatabaseCount('pengajuan_jadwal_permanen', 0);
    }

    public function test_usulan_sama_dengan_jadwal_sekarang_ditolak(): void
    {
        $sama = ['ruangan_id' => $this->ruangan('A12')->id, 'hari' => 1, 'jam_mulai' => '08:00'];
        $this->ajukan($sama)->assertSessionHasErrors('ruangan_id');
        $this->getJson($this->alamat('/pratinjau').'?'.http_build_query($this->usul($sama)))->assertJson(['boleh' => false, 'belum_diubah' => true]);
    }

    public function test_bentrok_pada_satu_tanggal_menyebut_tanggal_dan_ruangannya(): void
    {
        $this->pinjam('disetujui', '2026-11-12', '11:00:00', '12:00:00', 'A13');

        $this->getJson($this->alamat('/pratinjau').'?'.http_build_query($this->usul()))->assertOk()
            ->assertJson(['boleh' => false, 'pesan' => '12 November 2026: A13 sudah dipinjam pukul 11.00–12.00.'])
            ->assertJsonPath("status.{$this->ruangan('A13')->id}", 'Terisi');
        $this->ajukan()->assertSessionHasErrors('ruangan_id');
        $this->ajukan(['tanggal_efektif' => '2026-11-13'])->assertSessionHasNoErrors();
    }

    public function test_persetujuan_memindahkan_pertemuan_mendatang_dan_menjaga_riwayat(): void
    {
        $pengajuan = $this->pengajuan();
        $nomor = Pertemuan::query()->pluck('nomor_pertemuan', 'id')->all();
        $this->pindahWaktu('2026-09-07 12:00');

        $this->putuskan($pengajuan, 'setujui')->assertRedirect(self::ADMIN)->assertSessionHas('success');

        $baru = JadwalUtama::where('menggantikan_id', $this->jadwal->id)->sole();
        $this->assertSame(['disetujui', $baru->id, $this->admin->id], [$pengajuan->refresh()->status, $pengajuan->jadwal_baru_id, $pengajuan->diputuskan_oleh]);
        $this->assertSame(['2026-10-01', '2026-12-18', '2026-09-30'], [
            $baru->berlaku_mulai->toDateString(), $baru->berlaku_sampai->toDateString(), $this->jadwal->fresh()->berlaku_sampai->toDateString(),
        ]);
        $this->assertSame($nomor, Pertemuan::query()->pluck('nomor_pertemuan', 'id')->all());
        $this->assertSame(['2026-08-24', '2026-08-31', '2026-09-07', '2026-09-14', '2026-09-21', '2026-09-28', '2026-10-08'], array_slice($this->tanggalKelas(), 0, 7));
        $this->assertSame('2026-12-17', last($this->tanggalKelas()));
        $this->assertSame(6, $this->jadwal->pertemuan()->count());

        $kabar = $this->pj->notifications()->sole()->data;
        $this->assertSame(['Perubahan jadwal Basis Data disetujui', 'disetujui'], [$kabar['judul'], $kabar['status']]);
        $this->assertStringContainsString('Kamis, 10.00–11.40 di A13', $kabar['pesan']);
        $this->putuskan($pengajuan, 'setujui')->assertSessionHas('error');
        $this->assertSame(1, JadwalUtama::whereNotNull('menggantikan_id')->count());
    }

    public function test_pertemuan_yang_dipindahkan_sementara_tetap_dan_tidak_menjadi_ganda(): void
    {
        $khusus = $this->jadwal->pertemuan()->whereDate('tanggal', '2026-10-12')->sole();
        $this->patch("/mahasiswa/pertemuan/{$khusus->id}/pindah", [
            'ruangan_id' => $this->ruangan('A14')->id, 'tanggal' => '2026-10-13', 'jam_mulai' => '13:00', 'alasan' => 'Sekali saja',
        ])->assertSessionHas('success');

        $this->putuskan($this->pengajuan(), 'setujui')->assertSessionHas('success');

        $this->assertSame(['2026-10-13', 'A14'], [$khusus->refresh()->tanggal->toDateString(), $khusus->ruangan->nama]);
        $this->assertNotContains('2026-10-15', $this->tanggalKelas());
        $this->assertCount(17, $this->tanggalKelas());

        $this->actingAs($this->pj)->patch("/mahasiswa/pertemuan/{$khusus->id}/kembalikan")->assertSessionHas('success');
        $this->assertSame('2026-10-12', $khusus->refresh()->tanggal->toDateString());
    }

    public function test_bentrok_yang_muncul_setelah_diajukan_menahan_persetujuan(): void
    {
        $pengajuan = $this->pengajuan();
        $pinjaman = $this->pinjam('disetujui', '2026-10-22', '10:00:00', '12:00:00', 'A13');

        $this->actingAs($this->admin)->get(self::ADMIN)->assertOk()
            ->assertSee(['PJ Uji, 2410009', 'Bentrok pada 1 tanggal', 'Kamis, 22 Oktober 2026'])
            ->assertDontSee(route('admin.permanen.setujui', $pengajuan));
        $this->putuskan($pengajuan, 'setujui')->assertSessionHas('error');
        $this->assertSame(['menunggu', 'disetujui'], [$pengajuan->fresh()->status, $pinjaman->fresh()->status]);
        $this->assertSame(1, JadwalUtama::count());

        $pinjaman->update(['status' => 'dibatalkan']);
        $this->putuskan($pengajuan, 'setujui')->assertSessionHas('success');
    }

    public function test_penolakan_wajib_beralasan_dan_pj_dapat_mengusulkan_lagi(): void
    {
        $pengajuan = $this->pengajuan();
        $this->putuskan($pengajuan, 'tolak', ['alasan' => ' '])->assertSessionHasErrors('alasan');
        $this->putuskan($pengajuan, 'tolak', ['alasan' => 'Ruangan disiapkan untuk ujian'])->assertSessionHas('success');

        $this->assertSame(['ditolak', 'Ruangan disiapkan untuk ujian'], [$pengajuan->refresh()->status, $pengajuan->alasan_keputusan]);
        $this->assertStringContainsString('Ruangan disiapkan untuk ujian', $this->pj->notifications()->sole()->data['pesan']);
        $this->assertSame(17, $this->jadwal->pertemuan()->count());
        $this->actingAs($this->pj)->get('/mahasiswa/mata-kuliah')->assertSee('Ruangan disiapkan untuk ujian');
        $this->pengajuan(['hari' => 5]);
    }

    public function test_tanggal_efektif_yang_sudah_lewat_hanya_mengubah_pertemuan_mendatang(): void
    {
        $pengajuan = $this->pengajuan();
        $this->pindahWaktu('2026-10-14 09:00');

        $this->putuskan($pengajuan, 'setujui')->assertSessionHas('success');

        $tanggal = $this->tanggalKelas();
        $this->assertContains('2026-10-12', $tanggal);
        $this->assertNotContains('2026-10-15', $tanggal);
        $this->assertContains('2026-10-22', $tanggal);
        $this->assertCount(17, $tanggal);
    }

    public function test_jadwal_hasil_perubahan_dapat_diusulkan_lagi_dan_diubah_admin(): void
    {
        $this->putuskan($this->pengajuan(), 'setujui');
        $kedua = $this->pengajuan(['hari' => 5, 'tanggal_efektif' => '2026-11-02']);
        $versiDua = JadwalUtama::where('menggantikan_id', $this->jadwal->id)->sole();
        $this->assertSame($versiDua->id, $kedua->jadwal_id);
        $this->putuskan($kedua, 'setujui')->assertSessionHas('success');

        $versiTiga = JadwalUtama::where('menggantikan_id', $versiDua->id)->sole();
        $this->assertCount(17, $this->tanggalKelas());
        $this->assertSame('2026-11-06', $this->pertama($versiTiga)->tanggal->toDateString());
        $this->get(self::URL."/{$this->jadwal->id}/edit")->assertRedirect(route('admin.jadwal.edit', $versiTiga));
        $this->get(route('admin.jadwal.edit', $versiTiga))->assertOk();

        $this->ubah($versiTiga, ['hari' => 2, 'ruangan_id' => $this->ruangan('A14')->id])->assertOk();
        $this->assertCount(17, $this->tanggalKelas());
        $this->assertSame('2026-11-03', $this->pertama($versiTiga)->tanggal->toDateString());
    }

    public function test_menghapus_versi_terbaru_membebaskan_sisa_jadwal_lama(): void
    {
        $this->putuskan($this->pengajuan(), 'setujui');
        $baru = JadwalUtama::where('menggantikan_id', $this->jadwal->id)->sole();
        $this->pindahWaktu('2026-09-01 08:00');

        $this->deleteJson(self::URL."/{$baru->id}")->assertOk();

        $this->assertSoftDeleted($baru);
        $this->assertSoftDeleted($this->jadwal);
        $this->simpan()->assertCreated();
        $this->assertCount(1, $this->get('/admin/jadwal/kalender?view=harian&tanggal=2026-08-24')->viewData('events'));
    }

    public function test_usulan_ikut_dibatalkan_saat_tugas_pj_berakhir(): void
    {
        $pengajuan = $this->pengajuan();
        $this->actingAs($this->pj)->post("/mahasiswa/penugasan-pj/{$this->penugasan->id}/mundur", ['konfirmasi' => 1])->assertSessionHas('success');
        $this->assertSame('dibatalkan', $pengajuan->refresh()->status);
        $this->assertDatabaseCount('notifications', 0);

        PenugasanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $this->pj->id, 'mulai_pada' => now(), 'aktif' => 1]);
        $lagi = $this->pengajuan();
        $berikut = Semester::create(['tahun_akademik' => '2026/2027', 'jenis' => 'genap', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-18']);
        $this->actingAs($this->admin);
        app(PenugasanPjService::class)->gantiSemester($this->semester->id, $berikut->id);
        $this->assertSame(['dibatalkan', 'Tugas PJ kelas ini sudah berakhir.'], [$lagi->refresh()->status, $lagi->alasan_keputusan]);
        $this->assertEqualsCanonicalizing(['dibatalkan', 'semester_berganti'], $this->pj->notifications()->get()->pluck('data.status')->all());
    }

    public function test_gagal_mencatat_membatalkan_persetujuan(): void
    {
        $pengajuan = $this->pengajuan();
        $awal = $this->tanggalKelas();
        LogAktivitas::creating(fn (LogAktivitas $log) => $log->jenis_tindakan === 'jadwal_permanen.disetujui' ? throw new RuntimeException('Log gagal') : null);

        $this->putuskan($pengajuan, 'setujui')->assertServerError();

        $this->assertSame(['menunggu', $awal, 1], [$pengajuan->fresh()->status, $this->tanggalKelas(), JadwalUtama::count()]);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_muncul_di_beranda_menu_dan_pencarian_admin(): void
    {
        $pengajuan = $this->pengajuan();
        $this->actingAs($this->admin);

        $this->get('/admin')->assertOk()->assertSee(['1 pengajuan menunggu keputusanmu', route('admin.permanen.setujui', $pengajuan)])
            ->assertSee(route('admin.permanen.index', ['status' => 'menunggu']));
        $this->get(self::ADMIN.'?q=2410009')->assertSee('Basis Data, Paralel 1');
        $this->get(self::ADMIN.'?q=%25')->assertSee('Tidak ada yang cocok');
        $this->get(self::ADMIN.'?status=ditolak')->assertSee('Tidak ada yang cocok');
    }
}

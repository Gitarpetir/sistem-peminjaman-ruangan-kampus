<?php

namespace Tests\Feature\Notifikasi;

use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use App\Services\PenugasanPjService;
use Tests\Feature\Jadwal\JadwalTestCase;

class NotifikasiTest extends JadwalTestCase
{
    private const URL_NOTIFIKASI = '/mahasiswa/notifikasi';

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mahasiswa = User::factory()->create();
    }

    private function ajukanPj(?User $mahasiswa = null): PengajuanPj
    {
        return PengajuanPj::create(['mahasiswa_id' => ($mahasiswa ?? $this->mahasiswa)->id, 'kelas_id' => $this->kelas->id, 'status' => 'menunggu']);
    }

    private function sebagaiAdmin(): PenugasanPjService
    {
        $this->actingAs($this->admin);

        return app(PenugasanPjService::class);
    }

    private function kabar(?User $mahasiswa = null): array
    {
        return ($mahasiswa ?? $this->mahasiswa)->notifications()->get()->map(fn ($notifikasi) => [$notifikasi->data['judul'], $notifikasi->data['pesan']])->all();
    }

    private function pinjamanDitolak(User $pemohon): int
    {
        $this->actingAs($pemohon);
        $pinjaman = $this->pinjam('menunggu', '2026-10-12', '10:00:00', '12:00:00', 'A13');
        $pinjaman->update(['pemohon_id' => $pemohon->id]);
        $this->actingAs($this->admin)->patch(route('admin.peminjaman.tolak', $pinjaman), ['alasan' => 'Dipakai ujian'])->assertSessionHas('success');

        return $pinjaman->id;
    }

    public function test_hanya_mahasiswa_yang_dapat_membukanya(): void
    {
        $this->get(self::URL_NOTIFIKASI)->assertForbidden();
        foreach ([$this->admin, User::factory()->dosen()->create()] as $pengguna) {
            $this->actingAs($pengguna)->get(self::URL_NOTIFIKASI)->assertForbidden();
            $this->patchJson(self::URL_NOTIFIKASI.'/dibaca', ['id' => [fake()->uuid()]])->assertForbidden();
        }
        auth()->logout();
        $this->get(self::URL_NOTIFIKASI)->assertRedirectToRoute('login');
    }

    public function test_keputusan_pj_dikabarkan_kepada_semua_pengaju(): void
    {
        $lain = User::factory()->create();
        $pengajuan = $this->ajukanPj();
        $ditolak = $this->ajukanPj($lain);

        $this->sebagaiAdmin()->setujui($pengajuan->id);

        $this->assertSame([['Kamu menjadi PJ Basis Data', "{$this->kelas->nama}, {$this->semester->nama}. Kamu bisa mengatur jadwal kelas ini sampai akhir semester."]], $this->kabar());
        $this->assertSame([['Pengajuan PJ Basis Data ditolak', "{$this->kelas->nama}, {$this->semester->nama}. Alasan: PJ lain sudah disetujui untuk kelas ini."]], $this->kabar($lain));

        $this->actingAs($lain)->get(self::URL_NOTIFIKASI)->assertOk()
            ->assertSee('Pengajuan PJ Basis Data ditolak')->assertDontSee('Kamu menjadi PJ')
            ->assertSee(route('mahasiswa.pj.pengajuan', ['tab' => 'saya', 'buka' => $ditolak->id]));
        $this->get(route('mahasiswa.pj.pengajuan', ['tab' => 'saya', 'buka' => $ditolak->id]))->assertSee('data-terbuka="data-terbuka"', false);
    }

    public function test_pencabutan_dan_pergantian_semester_dikabarkan_tetapi_tindakan_sendiri_tidak(): void
    {
        $tugas = fn () => PenugasanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $this->mahasiswa->id, 'mulai_pada' => now(), 'aktif' => 1]);
        $this->sebagaiAdmin()->cabut($tugas()->id, 'Data keliru');
        $this->assertStringContainsString('Alasan: Data keliru', $this->kabar()[0][1]);
        $this->mahasiswa->notifications()->delete();

        $mundur = $tugas();
        $this->actingAs($this->mahasiswa)->post("/mahasiswa/kelas/{$this->kelas->id}/pengajuan-pj");
        app(PenugasanPjService::class)->mundur($mundur->id, true);
        $this->post("/mahasiswa/kelas/{$this->kelas->id}/pengajuan-pj")->assertSessionHas('success');
        $this->post('/mahasiswa/pengajuan-pj/'.PengajuanPj::latest('id')->value('id').'/batalkan')->assertSessionHas('success');
        $this->assertSame([], $this->kabar());

        $tugas();
        $this->ajukanPj($lain = User::factory()->create());
        $berikut = Semester::create(['tahun_akademik' => '2026/2027', 'jenis' => 'genap', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-18']);
        $this->sebagaiAdmin()->gantiSemester($this->semester->id, $berikut->id);
        $this->assertSame('Tugas PJ Basis Data selesai', $this->kabar()[0][0]);
        $this->assertSame('Pengajuan PJ Basis Data dibatalkan', $this->kabar($lain)[0][0]);
    }

    public function test_perubahan_yang_gagal_tidak_mengirim_kabar(): void
    {
        $pengajuan = $this->ajukanPj();
        $this->mahasiswa->update(['is_active' => false]);

        $this->actingAs($this->admin)->patch(route('admin.pj.setujui', $pengajuan->id));

        $this->assertSame('menunggu', $pengajuan->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_notifikasi_menuju_peminjaman_dan_hanya_milik_sendiri_yang_ditandai(): void
    {
        $lain = User::factory()->create();
        $id = $this->pinjamanDitolak($this->mahasiswa);
        $this->pinjamanDitolak($lain);
        $milikku = $this->mahasiswa->notifications()->sole();
        $milikLain = $lain->notifications()->sole();

        $this->actingAs($this->mahasiswa)->get('/mahasiswa')->assertSee(['ada yang baru', 'data-tanda-baru', route('mahasiswa.peminjaman.index', ['buka' => $id])], false);
        $this->patchJson(self::URL_NOTIFIKASI.'/dibaca', ['id' => ['bukan-uuid']])->assertUnprocessable();
        $this->patchJson(self::URL_NOTIFIKASI.'/dibaca', ['id' => [$milikku->id, $milikLain->id]])->assertOk()->assertExactJson(['ada_baru' => false]);

        $this->assertNotNull($milikku->fresh()->read_at);
        $this->assertNull($milikLain->fresh()->read_at);
        $this->get('/mahasiswa')->assertDontSee('ada yang baru');
    }

    public function test_daftar_panjang_dibagi_per_halaman_dan_daftar_kosong_diberi_petunjuk(): void
    {
        $this->actingAs($this->mahasiswa)->get(self::URL_NOTIFIKASI)->assertOk()->assertSee('Belum ada notifikasi');

        foreach (range(1, 17) as $urutan) {
            $this->mahasiswa->notifications()->create([
                'id' => fake()->uuid(), 'type' => 'uji', 'created_at' => now()->addMinutes($urutan),
                'data' => ['judul' => "Kabar nomor {$urutan}.", 'pesan' => 'Isi', 'status' => 'disetujui', 'peminjaman_id' => $urutan],
            ]);
        }
        $this->assertCount(15, $this->get(self::URL_NOTIFIKASI)->assertSee('1 dari 2')->viewData('daftar'));
        $this->get(self::URL_NOTIFIKASI.'?page=2')->assertSee(['Kabar nomor 1.', 'Kabar nomor 2.']);
    }
}

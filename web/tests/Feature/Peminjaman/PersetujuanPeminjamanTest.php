<?php

namespace Tests\Feature\Peminjaman;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\User;
use App\Models\VerifikasiSurat;
use App\Notifications\StatusPeminjaman;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Feature\Jadwal\JadwalTestCase;

class PersetujuanPeminjamanTest extends JadwalTestCase
{
    private const HALAMAN = '/admin/peminjaman';

    private function menunggu(string $mulai = '13:00:00', string $selesai = '15:00:00', string $ruangan = 'A12', string $tanggal = '2026-08-24'): Peminjaman
    {
        return $this->pinjam('menunggu', $tanggal, $mulai, $selesai, $ruangan);
    }

    private function putuskan(Peminjaman $peminjaman, string $aksi, array $isian = []): TestResponse
    {
        return $this->from(self::HALAMAN)->patch(self::HALAMAN."/{$peminjaman->id}/{$aksi}", $isian);
    }

    private function assertStatus(string $status, Peminjaman $peminjaman): void
    {
        $this->assertSame($status, $peminjaman->refresh()->status);
    }

    public static function aksi(): array
    {
        return [
            'setujui' => ['setujui', []],
            'tolak' => ['tolak', ['alasan' => 'Tidak sesuai']],
            'batalkan' => ['batalkan', ['alasan' => 'Tidak sesuai']],
            'surat' => ['surat', ['bersurat' => 1]],
        ];
    }

    #[DataProvider('aksi')]
    public function test_hanya_admin_yang_dapat_memutuskan(string $aksi, array $isian): void
    {
        $peminjaman = $this->menunggu();
        foreach ([User::ROLE_MAHASISWA, User::ROLE_DOSEN] as $peran) {
            $this->masukSebagai($peran);
            $this->get(self::HALAMAN)->assertForbidden();
            $this->putuskan($peminjaman, $aksi, $isian)->assertForbidden();
        }
        $this->actingAs($peminjaman->pemohon);
        $this->putuskan($peminjaman, $aksi, $isian)->assertForbidden();
        auth()->logout();
        $this->putuskan($peminjaman, $aksi, $isian)->assertRedirectToRoute('login');

        $this->assertStatus('menunggu', $peminjaman);
        $this->assertDatabaseCount('verifikasi_surat', 0);
    }

    public function test_menyetujui_mengisi_kalender_mencatat_log_dan_memberi_tahu_pemohon(): void
    {
        $peminjaman = $this->menunggu();

        $this->putuskan($peminjaman, 'setujui')->assertRedirect(self::HALAMAN)->assertSessionHas('success');

        $this->assertStatus('disetujui', $peminjaman);
        $this->assertSame($this->admin->id, $peminjaman->diputuskan_oleh);
        $this->assertNotNull($peminjaman->diputuskan_pada);
        $this->assertNull($peminjaman->verifikasiSurat);

        $log = LogAktivitas::where('jenis_tindakan', 'peminjaman.disetujui')->sole();
        $this->assertSame([$this->admin->id, $peminjaman->pemohon_id, 'menunggu', 'disetujui'], [
            $log->pelaku_id, $log->pengguna_terkait_id, $log->status_sebelum, $log->status_sesudah,
        ]);

        $this->assertSame([
            'judul' => 'Peminjaman A12 disetujui',
            'pesan' => 'Senin, 24 Agustus, 13.00–15.00 WITA.',
            'status' => 'disetujui',
            'peminjaman_id' => $peminjaman->id,
        ], $peminjaman->pemohon->notifications()->sole()->data);
        $this->assertDatabaseCount('notifications', 1);

        $this->actingAs($peminjaman->pemohon)->get('/mahasiswa/jadwal?view=harian&tanggal=2026-08-24')->assertOk()->assertSee('Rapat himpunan');
    }

    public function test_persetujuan_dengan_surat_menyimpan_pemeriksa_dan_waktunya(): void
    {
        $peminjaman = $this->menunggu();

        $this->putuskan($peminjaman, 'setujui', ['bersurat' => 1])->assertSessionHas('success');

        $surat = VerifikasiSurat::sole();
        $this->assertSame([$peminjaman->id, 'terverifikasi', $this->admin->id], [$surat->peminjaman_id, $surat->status, $surat->diperiksa_oleh]);
        $this->assertTrue($surat->diperiksa_pada->equalTo(now()));
        $this->assertDatabaseHas('log_aktivitas', ['jenis_tindakan' => 'surat.diverifikasi', 'subjek_id' => $peminjaman->id]);
    }

    public function test_surat_dapat_disusulkan_dan_dicabut_setelah_disetujui(): void
    {
        $peminjaman = $this->pinjam('disetujui', '2026-08-24', '13:00:00', '15:00:00');

        $this->putuskan($peminjaman, 'surat', ['bersurat' => 1])->assertSessionHas('success');
        $this->assertTrue($peminjaman->fresh()->bersurat);
        $this->putuskan($peminjaman, 'surat', ['bersurat' => 1])->assertSessionHas('success');
        $this->putuskan($peminjaman, 'surat', ['bersurat' => 0])->assertSessionHas('success');
        $this->assertFalse($peminjaman->fresh()->bersurat);

        $this->assertDatabaseCount('verifikasi_surat', 1);
        $this->assertSame(['surat.diverifikasi', 'surat.dicabut'], LogAktivitas::where('jenis_tindakan', 'like', 'surat.%')->orderBy('id')->pluck('jenis_tindakan')->all());
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_surat_tidak_dapat_diubah_sebelum_disetujui_atau_setelah_berakhir(): void
    {
        $menunggu = $this->menunggu();
        $berakhir = $this->pinjam('disetujui', '2026-08-10', '07:00:00', '09:00:00');

        $this->putuskan($menunggu, 'surat', ['bersurat' => 1])->assertSessionHas('error');
        $this->putuskan($berakhir, 'surat', ['bersurat' => 1])->assertSessionHas('error');
        $this->putuskan($berakhir, 'surat')->assertSessionHasErrors('bersurat');
        $this->assertDatabaseCount('verifikasi_surat', 0);
    }

    public function test_bentrok_diperiksa_ulang_dan_batas_jam_boleh_bersentuhan(): void
    {
        $this->buatJadwal();
        $bentrok = $this->menunggu('09:30:00', '10:30:00');
        $sentuh = $this->menunggu('09:40:00', '10:30:00');
        $ruangLain = $this->menunggu('09:30:00', '10:30:00', 'A13');

        $this->putuskan($bentrok, 'setujui', ['bersurat' => 1])
            ->assertSessionHas('error', 'Pengajuan belum bisa disetujui. A12 terisi Basis Data (Paralel 1), 08.00–09.40.');
        $this->putuskan($sentuh, 'setujui')->assertSessionHas('success');
        $this->putuskan($ruangLain, 'setujui')->assertSessionHas('success');

        $this->assertStatus('menunggu', $bentrok);
        $this->assertStatus('disetujui', $sentuh);
        $this->assertStatus('disetujui', $ruangLain);
        $this->assertDatabaseCount('verifikasi_surat', 0);
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_hanya_satu_dari_dua_pengajuan_beririsan_yang_disetujui(): void
    {
        [$pertama, $kedua] = [$this->menunggu(), $this->menunggu('14:00:00', '16:00:00')];

        $this->get(self::HALAMAN)->assertOk()->assertSee([
            "{$kedua->pemohon->name} (14.00–16.00) juga mengajukan ruangan ini.",
            "{$pertama->pemohon->name} (13.00–15.00) juga mengajukan ruangan ini.",
        ]);
        $this->putuskan($pertama, 'setujui')->assertSessionHas('success');
        $this->putuskan($kedua, 'setujui')->assertSessionHas('error');

        $this->assertStatus('menunggu', $kedua);
        $this->get(self::HALAMAN)->assertSee('A12 sudah dipinjam pukul 13.00–15.00. Pengajuan ini tidak bisa disetujui.')
            ->assertSee(route('admin.peminjaman.tolak', $kedua))
            ->assertDontSee(route('admin.peminjaman.setujui', $kedua));
    }

    public function test_ruangan_nonaktif_akun_nonaktif_dan_waktu_lewat_tidak_dapat_disetujui(): void
    {
        $lewat = $this->menunggu('07:00:00', '09:00:00', tanggal: '2026-08-10');
        $ruangNonaktif = $this->menunggu(ruangan: 'A13');
        $this->ruangan('A13')->update(['is_aktif' => false]);
        $akunNonaktif = $this->menunggu();
        $akunNonaktif->pemohon->forceFill(['is_active' => false])->save();
        $sabtu = $this->menunggu(tanggal: '2026-08-29');

        foreach ([$lewat, $ruangNonaktif, $akunNonaktif, $sabtu] as $peminjaman) {
            $this->putuskan($peminjaman, 'setujui')->assertSessionHas('error');
            $this->assertStatus('menunggu', $peminjaman);
        }
        $this->putuskan($lewat, 'tolak', ['alasan' => 'Waktunya sudah lewat'])->assertSessionHas('success');
    }

    public function test_menolak_wajib_beralasan_dan_alasannya_terbaca_pemohon(): void
    {
        $peminjaman = $this->menunggu();

        $this->putuskan($peminjaman, 'tolak', ['alasan' => '  '])->assertSessionHasErrors('alasan');
        $this->putuskan($peminjaman, 'tolak', ['alasan' => str_repeat('a', 1001)])->assertSessionHasErrors('alasan');
        $this->assertStatus('menunggu', $peminjaman);

        $this->putuskan($peminjaman, 'tolak', ['alasan' => 'Perlu surat resmi.'])->assertSessionHas('success');

        $this->assertStatus('ditolak', $peminjaman);
        $this->assertSame('Perlu surat resmi.', $peminjaman->alasan_keputusan);
        $this->assertStringContainsString('Alasan: Perlu surat resmi.', $peminjaman->pemohon->notifications()->sole()->data['pesan']);
        $this->actingAs($peminjaman->pemohon)->get('/mahasiswa/peminjaman?tab=riwayat')->assertSee('Perlu surat resmi.');
    }

    public function test_membatalkan_yang_disetujui_membebaskan_waktu_dan_memberi_tahu(): void
    {
        $peminjaman = $this->pinjam('disetujui', '2026-08-24', '13:00:00', '15:00:00');
        $pengganti = $this->menunggu();

        $this->putuskan($peminjaman, 'batalkan')->assertSessionHasErrors('alasan');
        $this->putuskan($peminjaman, 'batalkan', ['alasan' => 'Ruangan direnovasi'])->assertSessionHas('success');

        $this->assertStatus('dibatalkan', $peminjaman);
        $this->assertSame([$this->admin->id, 'Ruangan direnovasi'], [$peminjaman->dibatalkan_oleh, $peminjaman->alasan_keputusan]);
        $this->assertSame('Peminjaman A12 dibatalkan', $peminjaman->pemohon->notifications()->sole()->data['judul']);
        $this->putuskan($pengganti, 'setujui')->assertSessionHas('success');
    }

    public function test_keputusan_tidak_dapat_diulang(): void
    {
        $isian = ['alasan' => 'Coba lagi', 'bersurat' => 1];
        foreach (['ditolak', 'dibatalkan', 'dialihkan', 'selesai'] as $status) {
            $peminjaman = $this->pinjam($status, '2026-08-24', '13:00:00', '15:00:00');
            foreach (['setujui', 'tolak', 'batalkan', 'surat'] as $aksi) {
                $this->putuskan($peminjaman, $aksi, $isian)->assertSessionHas('error');
            }
            $this->assertStatus($status, $peminjaman);
        }
        $disetujui = $this->pinjam('disetujui', '2026-08-24', '13:00:00', '15:00:00');
        $this->putuskan($disetujui, 'setujui')->assertSessionHas('error');
        $this->putuskan($disetujui, 'tolak', $isian)->assertSessionHas('error');
        $this->putuskan($this->menunggu('16:00:00', '17:00:00'), 'batalkan', $isian)->assertSessionHas('error');

        $this->assertStatus('disetujui', $disetujui);
        $this->assertDatabaseCount('notifications', 0);
        $this->patch(self::HALAMAN.'/9999/setujui')->assertNotFound();
    }

    public function test_gagal_mencatat_membatalkan_seluruh_persetujuan(): void
    {
        Notification::fake();
        $peminjaman = $this->menunggu();
        LogAktivitas::creating(fn (LogAktivitas $log) => $log->jenis_tindakan !== 'surat.diverifikasi');

        $this->withoutExceptionHandling();
        $this->assertThrows(fn () => $this->putuskan($peminjaman, 'setujui', ['bersurat' => 1]), RuntimeException::class);

        $this->assertStatus('menunggu', $peminjaman);
        $this->assertDatabaseCount('verifikasi_surat', 0);
        Notification::assertNothingSent();
    }

    public function test_notifikasi_hanya_untuk_pemohon_dan_tidak_saat_ia_membatalkan_sendiri(): void
    {
        Notification::fake();
        $peminjaman = $this->menunggu();
        $lain = $this->menunggu('16:00:00', '17:00:00');

        $this->putuskan($peminjaman, 'setujui');
        Notification::assertSentToTimes($peminjaman->pemohon, StatusPeminjaman::class, 1);

        $this->actingAs($lain->pemohon)->patch("/mahasiswa/peminjaman/{$lain->id}/batalkan")->assertSessionHas('success');
        Notification::assertCount(1);
    }

    public function test_daftar_dapat_dicari_dan_disaring(): void
    {
        $menunggu = $this->menunggu(tanggal: '2026-08-25');
        $lebihDekat = $this->menunggu(ruangan: 'A13');
        $berakhir = $this->pinjam('disetujui', '2026-08-10', '07:00:00', '09:00:00');
        $disetujui = $this->pinjam('disetujui', '2026-08-26', '13:00:00', '15:00:00');
        $menunggu->pemohon->update(['name' => 'Nadia Contoh']);
        $lebihDekat->update(['keperluan' => 'Diskon 50% panitia']);

        $daftar = fn (array $filter = []) => $this->get(self::HALAMAN.'?'.http_build_query($filter))->assertOk()->viewData('daftar')->pluck('id')->all();

        $this->assertSame([$lebihDekat->id, $menunggu->id, $disetujui->id, $berakhir->id], $daftar());
        $this->assertSame([$disetujui->id], $daftar(['status' => 'disetujui']));
        $this->assertSame([$berakhir->id], $daftar(['status' => 'selesai']));
        $this->assertSame([$lebihDekat->id], $daftar(['ruangan_id' => $this->ruangan('A13')->id]));
        $this->assertSame([$menunggu->id], $daftar(['q' => 'nadia']));
        $this->assertSame([$menunggu->id], $daftar(['q' => $menunggu->pemohon->username]));
        $this->assertSame([$lebihDekat->id], $daftar(['q' => '50%']));
        $this->assertSame([], $daftar(['q' => '_____%_____']));
        $this->get(self::HALAMAN.'?status=ngawur')->assertSessionHasErrors('status');
    }

    public function test_tautan_buka_menampilkan_lembar_yang_tepat(): void
    {
        $peminjaman = $this->pinjam('disetujui', '2026-08-24', '13:00:00', '15:00:00');
        $terbuka = "id=\"pinjam-{$peminjaman->id}\"";

        $this->get(self::HALAMAN."?status=ditolak&buka={$peminjaman->id}")->assertOk()->assertSee($terbuka, false)->assertSee('data-terbuka="data-terbuka"', false);
        $this->get(self::HALAMAN)->assertDontSee('data-terbuka="data-terbuka"', false);
        $this->get(self::HALAMAN.'?buka=9999')->assertOk()->assertDontSee('data-terbuka="data-terbuka"', false);

        $this->actingAs($peminjaman->pemohon)->get("/mahasiswa/peminjaman?tab=riwayat&buka={$peminjaman->id}")->assertSee($terbuka, false)->assertSee('data-terbuka="data-terbuka"', false);
        $this->masukSebagai(User::ROLE_MAHASISWA);
        $this->get("/mahasiswa/peminjaman?buka={$peminjaman->id}")->assertOk()->assertDontSee('Rapat himpunan')->assertDontSee('data-terbuka="data-terbuka"', false);
    }

    public function test_beranda_dan_menu_menghitung_peminjaman_yang_menunggu(): void
    {
        $this->menunggu('07:00:00', '09:00:00', tanggal: '2026-08-10');
        $peminjaman = $this->menunggu();
        $this->pinjam('disetujui', '2026-08-24', '14:00:00', '16:00:00', 'A13');

        $this->get('/admin')->assertOk()
            ->assertSee(['1 pengajuan menunggu keputusanmu', 'Rapat himpunan', $peminjaman->pemohon->name])
            ->assertSee(route('admin.peminjaman.setujui', $peminjaman))
            ->assertSee(route('admin.peminjaman.index', ['status' => 'menunggu']));
    }
}

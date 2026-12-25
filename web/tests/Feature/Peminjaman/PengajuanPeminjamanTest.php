<?php

namespace Tests\Feature\Peminjaman;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pertemuan;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Jadwal\JadwalTestCase;

class PengajuanPeminjamanTest extends JadwalTestCase
{
    private const HALAMAN = '/mahasiswa/peminjaman';

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatJadwal();
        $this->mahasiswa = $this->masukSebagai(User::ROLE_MAHASISWA);
    }

    private function isianPinjam(array $ubahan = []): array
    {
        return [
            'ruangan_id' => $this->ruangan('A12')->id,
            'tanggal' => '2026-08-24',
            'jam_mulai' => '09.40',
            'jam_selesai' => '11.00',
            'keperluan' => 'Latihan presentasi',
            ...$ubahan,
        ];
    }

    private function ajukan(array $ubahan = []): TestResponse
    {
        return $this->post(self::HALAMAN, $this->isianPinjam($ubahan));
    }

    private function pratinjau(array $ubahan = []): TestResponse
    {
        return $this->getJson(self::HALAMAN.'/pratinjau?'.http_build_query($this->isianPinjam($ubahan)));
    }

    private function milikSaya(string $status, string $tanggal, string $mulai, string $selesai, string $ruangan = 'A13'): Peminjaman
    {
        $peminjaman = $this->pinjam($status, $tanggal, $mulai, $selesai, $ruangan);
        $peminjaman->update(['pemohon_id' => $this->mahasiswa->id]);

        return $peminjaman;
    }

    private function batalkan(Peminjaman $peminjaman): TestResponse
    {
        return $this->patch(self::HALAMAN."/{$peminjaman->id}/batalkan");
    }

    public function test_pengajuan_valid_berstatus_menunggu_atas_nama_akun_sendiri(): void
    {
        $this->ajukan(['pemohon_id' => $this->admin->id, 'status' => 'disetujui'])
            ->assertRedirect(self::HALAMAN)
            ->assertSessionHas('success');

        $peminjaman = Peminjaman::sole();
        $this->assertSame([$this->mahasiswa->id, 'menunggu', '2026-08-24', '09:40:00', '11:00:00', 'Latihan presentasi'], [
            $peminjaman->pemohon_id, $peminjaman->status, $peminjaman->tanggal->toDateString(),
            $peminjaman->jam_mulai, $peminjaman->jam_selesai, $peminjaman->keperluan,
        ]);

        $log = LogAktivitas::where('jenis_tindakan', 'peminjaman.diajukan')->sole();
        $this->assertSame([$this->mahasiswa->id, $peminjaman->id, $this->semester->id, null, 'menunggu'], [
            $log->pelaku_id, $log->subjek_id, $log->semester_id, $log->status_sebelum, $log->status_sesudah,
        ]);
    }

    public function test_formulir_menampilkan_identitas_dan_isian_dari_ketersediaan(): void
    {
        $ruangan = $this->ruangan('A13');

        $this->get(self::HALAMAN.'/ajukan?'.http_build_query([
            'ruangan_id' => $ruangan->id, 'tanggal' => '2026-08-25', 'jam_mulai' => '13:00', 'jam_selesai' => '14:40',
        ]))
            ->assertOk()
            ->assertSee([$this->mahasiswa->name, $this->mahasiswa->username])
            ->assertViewHas('awal', ['ruangan_id' => (string) $ruangan->id, 'tanggal' => '2026-08-25', 'jam_mulai' => '13:00', 'jam_selesai' => '14:40']);
    }

    public function test_isian_bawaan_yang_rusak_diganti_nilai_awal(): void
    {
        $this->get(self::HALAMAN.'/ajukan?tanggal=besok&jam_mulai=25:99&jam_selesai[]=1&ruangan_id=abc')
            ->assertOk()
            ->assertViewHas('awal', ['ruangan_id' => null, 'tanggal' => '2026-08-10', 'jam_mulai' => '09:00', 'jam_selesai' => '11:00']);
    }

    #[DataProvider('isianDitolak')]
    public function test_isian_yang_melanggar_aturan_ditolak(string $kolom, array $ubahan): void
    {
        if (isset($ubahan['ruangan'])) {
            $ubahan['ruangan_id'] = $this->ruangan($ubahan['ruangan'])->id;
            unset($ubahan['ruangan']);
        }

        $this->ajukan($ubahan)->assertRedirect(self::HALAMAN.'/ajukan')->assertSessionHasErrors($kolom);
        $this->assertDatabaseCount('peminjaman', 0);
    }

    public static function isianDitolak(): array
    {
        return [
            'beririsan dengan kelas' => ['ruangan_id', ['jam_mulai' => '09.30', 'jam_selesai' => '10.30']],
            'tanpa ruangan' => ['ruangan_id', ['ruangan_id' => null]],
            'tanpa keperluan' => ['keperluan', ['keperluan' => '   ']],
            'keperluan terlalu panjang' => ['keperluan', ['keperluan' => str_repeat('a', 1001)]],
            'tanggal sudah lewat' => ['tanggal', ['tanggal' => '2026-08-09']],
            'tanggal rusak' => ['tanggal', ['tanggal' => 'besok']],
            'hari minggu' => ['tanggal', ['tanggal' => '2026-08-30']],
            'sabtu di ruang kelas' => ['tanggal', ['tanggal' => '2026-08-29']],
            'jam sudah lewat hari ini' => ['jam_mulai', ['tanggal' => '2026-08-10', 'jam_mulai' => '08.59']],
            'sebelum buka' => ['jam_mulai', ['jam_mulai' => '05.59']],
            'setelah tutup' => ['jam_selesai', ['jam_selesai' => '18.01']],
            'jam selesai lebih awal' => ['jam_selesai', ['jam_selesai' => '09.40']],
        ];
    }

    public function test_sabtu_hanya_laboratorium_yang_bisa_diajukan(): void
    {
        $this->ajukan(['tanggal' => '2026-08-29', 'ruangan_id' => $this->ruangan('Laboratorium Big Data')->id])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('peminjaman', 1);
    }

    public function test_ruangan_nonaktif_ditolak(): void
    {
        $this->ruangan('A13')->update(['is_aktif' => false]);

        $this->ajukan(['ruangan_id' => $this->ruangan('A13')->id])->assertSessionHasErrors('ruangan_id');
        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_hanya_peminjaman_disetujui_yang_menghalangi_pengajuan(): void
    {
        $this->pinjam('menunggu', '2026-08-25', '08:00:00', '10:00:00', 'A13');
        $this->pinjam('disetujui', '2026-08-25', '08:00:00', '10:00:00', 'A14');
        $isian = ['tanggal' => '2026-08-25', 'jam_mulai' => '09.00', 'jam_selesai' => '11.00'];

        $this->ajukan([...$isian, 'ruangan_id' => $this->ruangan('A13')->id])->assertSessionHasNoErrors();
        $this->ajukan([...$isian, 'ruangan_id' => $this->ruangan('A14')->id])->assertSessionHasErrors('ruangan_id');
        $this->ajukan([...$isian, 'ruangan_id' => $this->ruangan('A14')->id, 'jam_mulai' => '10.00'])->assertSessionHasNoErrors();
    }

    public function test_pertemuan_yang_dipindahkan_membebaskan_waktu_asalnya(): void
    {
        Pertemuan::whereDate('tanggal', '2026-08-24')->sole()->update(['ruangan_id' => $this->ruangan('A13')->id, 'dipindahkan' => true]);
        $isian = ['jam_mulai' => '08.00', 'jam_selesai' => '09.40'];

        $this->ajukan($isian)->assertSessionHasNoErrors();
        $this->ajukan([...$isian, 'ruangan_id' => $this->ruangan('A13')->id])->assertSessionHasErrors('ruangan_id');
    }

    public function test_pengajuan_ganda_untuk_waktu_yang_beririsan_ditolak(): void
    {
        $this->ajukan()->assertSessionHasNoErrors();
        $this->ajukan(['jam_mulai' => '10.00'])->assertSessionHasErrors('ruangan_id');
        $this->ajukan(['ruangan_id' => $this->ruangan('A13')->id])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('peminjaman', 2);
    }

    public function test_pratinjau_menandai_status_setiap_ruangan(): void
    {
        $status = $this->pratinjau(['jam_mulai' => '09.30', 'jam_selesai' => '10.30'])
            ->assertOk()
            ->assertJson(['boleh' => false, 'pesan' => 'A12 terisi Basis Data (Paralel 1), 08.00–09.40.', 'waktu' => 'Senin, 24 Agustus, 09.30–10.30'])
            ->json('status');
        $this->assertSame(['Terisi', 'Kosong'], [$status[$this->ruangan('A12')->id], $status[$this->ruangan('A13')->id]]);

        $this->pinjam('disetujui', '2026-08-25', '10:00:00', '12:00:00');
        $this->pratinjau(['tanggal' => '2026-08-25'])->assertJson(['boleh' => false, 'pesan' => 'A12 sudah dipinjam pukul 10.00–12.00.']);

        $sabtu = $this->pratinjau(['tanggal' => '2026-08-29', 'ruangan_id' => null])->assertOk()->json();
        $this->assertSame(['Tutup', 'Kosong'], [$sabtu['status'][$this->ruangan('A12')->id], $sabtu['status'][$this->ruangan('Laboratorium Big Data')->id]]);
        $this->assertFalse($sabtu['boleh']);

        $this->pratinjau(['jam_selesai' => '09.00'])->assertUnprocessable()->assertJsonValidationErrors('jam_selesai');
    }

    public function test_pratinjau_memberi_tahu_pesaing_tanpa_membuka_identitasnya(): void
    {
        $pesaing = $this->pinjam('menunggu', '2026-08-24', '10:00:00', '12:00:00');

        $this->pratinjau()
            ->assertOk()
            ->assertJson(['boleh' => true, 'pesan' => 'A12 kosong pada jam itu.', 'catatan' => 'Ada pengajuan lain yang juga menunggu. Admin Prodi yang menentukan.'])
            ->assertDontSee([$pesaing->pemohon->name, $pesaing->keperluan]);
    }

    public function test_daftar_memisahkan_yang_akan_datang_dan_riwayat_milik_sendiri(): void
    {
        $this->pindahWaktu('2026-08-25 10:00');
        $berlangsung = $this->milikSaya('disetujui', '2026-08-25', '09:00:00', '11:00:00');
        $menunggu = $this->milikSaya('menunggu', '2026-08-26', '09:00:00', '11:00:00');
        $terlewat = $this->milikSaya('menunggu', '2026-08-25', '08:30:00', '10:00:00');
        $berakhir = $this->milikSaya('disetujui', '2026-08-25', '08:00:00', '10:00:00');
        $ditolak = $this->milikSaya('ditolak', '2026-08-27', '09:00:00', '11:00:00');
        $this->pinjam('disetujui', '2026-08-28', '09:00:00', '11:00:00');

        $daftar = fn (string $tab = '') => $this->get(self::HALAMAN.$tab)->assertOk()->viewData('daftar')->pluck('id')->all();

        $this->assertSame([$berlangsung->id, $menunggu->id], $daftar());
        $this->assertSame([$ditolak->id, $terlewat->id, $berakhir->id], $daftar('?tab=riwayat'));
        $this->get(self::HALAMAN.'?tab=riwayat')->assertSee(['Selesai', 'Waktunya sudah lewat sebelum Admin Prodi memutuskan.']);
    }

    public function test_riwayat_menampilkan_alasan_dan_pihak_yang_membatalkan(): void
    {
        $this->milikSaya('ditolak', '2026-08-27', '09:00:00', '11:00:00')
            ->update(['alasan_keputusan' => 'Perlu surat dari Ketua Program Studi.', 'diputuskan_oleh' => $this->admin->id, 'diputuskan_pada' => now()]);
        $this->milikSaya('dibatalkan', '2026-08-28', '09:00:00', '11:00:00')
            ->update(['dibatalkan_oleh' => $this->admin->id, 'dibatalkan_pada' => now()]);

        $this->get(self::HALAMAN.'?tab=riwayat')
            ->assertSee(['Perlu surat dari Ketua Program Studi.', 'Admin Prodi, 10 Agustus 2026, 09.00'])
            ->assertDontSee($this->admin->name);
    }

    #[DataProvider('statusBerjalan')]
    public function test_pemohon_membatalkan_sebelum_jam_mulai(string $status): void
    {
        $peminjaman = $this->milikSaya($status, '2026-08-24', '10:00:00', '12:00:00', 'A12');
        $this->pindahWaktu('2026-08-24 09:59');

        $this->from(self::HALAMAN)->batalkan($peminjaman)->assertRedirect(self::HALAMAN)->assertSessionHas('success');

        $peminjaman->refresh();
        $this->assertSame(['dibatalkan', $this->mahasiswa->id], [$peminjaman->status, $peminjaman->dibatalkan_oleh]);
        $log = LogAktivitas::where('jenis_tindakan', 'peminjaman.dibatalkan')->sole();
        $this->assertSame([$status, 'dibatalkan'], [$log->status_sebelum, $log->status_sesudah]);
        $this->ajukan(['jam_mulai' => '10.00', 'jam_selesai' => '12.00'])->assertSessionHasNoErrors();
    }

    public static function statusBerjalan(): array
    {
        return ['menunggu' => ['menunggu'], 'disetujui' => ['disetujui']];
    }

    public function test_pembatalan_ditutup_saat_jam_mulai_tiba_atau_status_sudah_final(): void
    {
        $mulai = $this->milikSaya('disetujui', '2026-08-24', '10:00:00', '12:00:00');
        $ditolak = $this->milikSaya('ditolak', '2026-08-25', '10:00:00', '12:00:00');
        $this->pindahWaktu('2026-08-24 10:00');

        $this->batalkan($mulai)->assertSessionHas('error', 'Jam mulai sudah tiba, jadi peminjaman ini tidak bisa dibatalkan lagi.');
        $this->batalkan($ditolak)->assertSessionHas('error', 'Peminjaman ini sudah ditolak.');

        $this->assertSame(['disetujui', 'ditolak'], [$mulai->fresh()->status, $ditolak->fresh()->status]);
        $this->assertDatabaseMissing('log_aktivitas', ['jenis_tindakan' => 'peminjaman.dibatalkan']);
    }

    public function test_peminjaman_orang_lain_tidak_bisa_dibatalkan(): void
    {
        $peminjaman = $this->pinjam('disetujui', '2026-08-24', '10:00:00', '12:00:00');

        $this->batalkan($peminjaman)->assertForbidden();
        $this->patch(self::HALAMAN.'/999/batalkan')->assertNotFound();
        $this->assertSame('disetujui', $peminjaman->fresh()->status);
    }

    #[DataProvider('peranLain')]
    public function test_dosen_dan_admin_tidak_bisa_meminjam(string $peran): void
    {
        $this->masukSebagai($peran);

        $this->get(self::HALAMAN)->assertForbidden();
        $this->get(self::HALAMAN.'/ajukan')->assertForbidden();
        $this->pratinjau()->assertForbidden();
        $this->ajukan()->assertForbidden();
        $this->assertDatabaseCount('peminjaman', 0);
    }

    public static function peranLain(): array
    {
        return ['dosen' => [User::ROLE_DOSEN], 'admin' => [User::ROLE_ADMIN]];
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        auth()->logout();

        $this->get(self::HALAMAN)->assertRedirect('/login');
        $this->ajukan()->assertRedirect('/login');
    }

    public function test_peminjaman_yang_berakhir_otomatis_ditandai_selesai_sekali_saja(): void
    {
        $berakhir = $this->milikSaya('disetujui', '2026-08-24', '10:00:00', '12:00:00');
        $berlangsung = $this->milikSaya('disetujui', '2026-08-24', '11:00:00', '12:01:00', 'A14');
        $menunggu = $this->milikSaya('menunggu', '2026-08-24', '10:00:00', '12:00:00', 'A15');
        $this->pindahWaktu('2026-08-24 12:00');

        $this->artisan('peminjaman:selesaikan')->expectsOutput('1 peminjaman ditandai selesai.')->assertSuccessful();
        $this->artisan('peminjaman:selesaikan')->expectsOutput('0 peminjaman ditandai selesai.')->assertSuccessful();

        $this->assertSame(['selesai', 'disetujui', 'menunggu'], [$berakhir->fresh()->status, $berlangsung->fresh()->status, $menunggu->fresh()->status]);
        $log = LogAktivitas::where('jenis_tindakan', 'peminjaman.selesai')->sole();
        $this->assertSame([null, $berakhir->id, 'disetujui'], [$log->pelaku_id, $log->subjek_id, $log->status_sebelum]);
    }

    public function test_peminjaman_yang_berakhir_dirapikan_saat_web_dikunjungi(): void
    {
        $pertama = $this->milikSaya('disetujui', '2026-08-24', '10:00:00', '12:00:00');
        $kedua = $this->milikSaya('disetujui', '2026-08-24', '10:00:00', '12:01:00', 'A14');
        $status = fn () => [$pertama->fresh()->status, $kedua->fresh()->status];
        $this->pindahWaktu('2026-08-24 12:00:10');

        $this->get(self::HALAMAN)->assertOk();
        $this->assertSame(['disetujui', 'disetujui'], $status());

        config(['app.selesaikan_saat_dikunjungi' => true]);
        $this->get(self::HALAMAN)->assertOk();
        $this->assertSame(['selesai', 'disetujui'], $status());
        $this->assertNull(LogAktivitas::where('jenis_tindakan', 'peminjaman.selesai')->sole()->pelaku_id);

        $this->pindahWaktu('2026-08-24 12:01:05');
        $this->get(self::HALAMAN)->assertOk();
        $this->assertSame(['selesai', 'disetujui'], $status());

        $this->pindahWaktu('2026-08-24 12:01:11');
        $this->get(self::HALAMAN)->assertOk();
        $this->assertSame(['selesai', 'selesai'], $status());
    }

    public function test_tanpa_ruangan_aktif_formulir_memberi_penjelasan(): void
    {
        Ruangan::query()->update(['is_aktif' => false]);

        $this->get(self::HALAMAN.'/ajukan')->assertOk()->assertSee('Belum ada ruangan aktif')->assertDontSee('Kirim pengajuan');
    }
}

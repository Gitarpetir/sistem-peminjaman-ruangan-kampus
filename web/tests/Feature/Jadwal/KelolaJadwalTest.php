<?php

namespace Tests\Feature\Jadwal;

use App\Models\JadwalUtama;
use App\Models\LogAktivitas;
use App\Models\PengajuanJadwalPermanen;
use App\Models\PerpindahanPertemuan;
use App\Models\Pertemuan;
use RuntimeException;

class KelolaJadwalTest extends JadwalTestCase
{
    private function pindahkan(Pertemuan $pertemuan, array $tujuan): void
    {
        $pertemuan->update([...$tujuan, 'dipindahkan' => true]);
        $this->catatPerpindahan($pertemuan, 'berlaku');
    }

    private function catatPerpindahan(Pertemuan $pertemuan, string $status): void
    {
        PerpindahanPertemuan::create([
            'pertemuan_id' => $pertemuan->id, 'diubah_oleh' => $this->admin->id,
            'tanggal_asal' => $pertemuan->tanggal_asli, 'ruangan_asal_id' => $pertemuan->ruangan_id,
            'jam_mulai_asal' => '08:00:00', 'jam_selesai_asal' => '09:40:00',
            'tanggal_baru' => $pertemuan->tanggal, 'ruangan_baru_id' => $pertemuan->ruangan_id,
            'jam_mulai_baru' => $pertemuan->jam_mulai, 'jam_selesai_baru' => $pertemuan->jam_selesai,
            'alasan' => 'Dosen berhalangan', 'status' => $status,
        ]);
    }

    public function test_daftar_mendukung_filter_dan_pencarian(): void
    {
        $senin = $this->buatJadwal();
        $praktikum = $this->buatJadwal([
            'jenis_kegiatan' => 'praktikum', 'hari' => 5, 'jam_mulai' => '16:00', 'jam_selesai' => '18:00',
            'ruangan_id' => $this->ruangan('Laboratorium Big Data')->id,
        ]);

        $kasus = [
            [[], [$senin->id, $praktikum->id]],
            [['hari' => 5], [$praktikum->id]],
            [['jenis_kegiatan' => 'kuliah'], [$senin->id]],
            [['ruangan_id' => $senin->ruangan_id], [$senin->id]],
            [['semester_id' => $this->semester->id], [$senin->id, $praktikum->id]],
            [['q' => 'TI102'], [$praktikum->id]],
            [['q' => 'paralel 1'], [$senin->id, $praktikum->id]],
            [['q' => '%'], []],
            [['q' => 'Basis Data', 'hari' => 1], [$senin->id]],
        ];

        foreach ($kasus as [$filter, $hasil]) {
            $data = $this->getJson(self::URL.'?'.http_build_query($filter))->assertOk()->json('data');
            $this->assertSame($hasil, array_column($data, 'id'), json_encode($filter));
        }
    }

    public function test_halaman_menampilkan_404_sampai_view_tersedia(): void
    {
        $jadwal = $this->buatJadwal();

        foreach (['', '/tambah', "/{$jadwal->id}/edit"] as $alamat) {
            $view = $alamat === '' ? 'admin.jadwal.index' : 'admin.jadwal.form';
            $this->get(self::URL.$alamat)->assertStatus(view()->exists($view) ? 200 : 404);
        }
    }

    public function test_sebelum_semester_mulai_seluruh_pertemuan_disusun_ulang(): void
    {
        $jadwal = $this->buatJadwal();

        $this->ubah($jadwal, ['hari' => 3, 'jam_mulai' => '10:00', 'ruangan_id' => $this->ruangan('A13')->id])->assertOk();

        $tanggal = $this->tanggalPertemuan($jadwal);
        $this->assertSame(range(1, 17), array_keys($tanggal));
        $this->assertSame('2026-08-26', $tanggal[1]);
        $this->assertSame(17, Pertemuan::where('ruangan_id', $this->ruangan('A13')->id)->where('jam_selesai', '11:40:00')->count());

        $log = LogAktivitas::where('jenis_tindakan', 'jadwal.diubah')->sole();
        $this->assertSame(1, $log->data['sebelum']['hari']);
        $this->assertSame(3, $log->data['hari']);
    }

    public function test_ubah_di_tengah_semester_menjaga_riwayat_dan_pertemuan_yang_dipindahkan(): void
    {
        $jadwal = $this->buatJadwal();
        $awal = $this->tanggalPertemuan($jadwal);
        $dipindahkan = $jadwal->pertemuan()->firstWhere('nomor_pertemuan', 9);
        $this->pindahkan($dipindahkan, ['tanggal' => '2026-10-23', 'jam_mulai' => '13:00:00', 'jam_selesai' => '14:40:00']);
        $this->pindahWaktu('2026-10-07 09:00');

        $this->ubah($jadwal, ['hari' => 4, 'jam_mulai' => '10:00'])->assertOk();

        $baru = $this->tanggalPertemuan($jadwal);
        $this->assertSame(array_slice($awal, 0, 7, true), array_slice($baru, 0, 7, true));
        $this->assertSame('2026-10-15', $baru[8]);
        $this->assertSame('2026-10-23', $baru[9]);
        $this->assertSame('2026-10-29', $baru[10]);
        $this->assertSame('2026-12-17', $baru[17]);
        $this->assertCount(17, $baru);
        $this->assertSame('08:00:00', $jadwal->pertemuan()->firstWhere('nomor_pertemuan', 7)->jam_mulai);
        $this->assertSame('13:00:00', $dipindahkan->fresh()->jam_mulai);
    }

    public function test_pertemuan_minggu_ini_dipertahankan_jika_hari_baru_sudah_lewat(): void
    {
        $jadwal = $this->buatJadwal(['hari' => 5]);
        $this->pindahWaktu('2026-10-07 09:00');

        $this->ubah($jadwal, ['hari' => 1])->assertOk();

        $tanggal = array_values($this->tanggalPertemuan($jadwal));
        $this->assertContains('2026-10-09', $tanggal);
        $this->assertContains('2026-10-12', $tanggal);
        $this->assertNotContains('2026-10-16', $tanggal);
        $this->assertNotContains('2026-12-18', $tanggal);
        $this->assertCount(17, $tanggal);
    }

    public function test_minggu_terakhir_di_luar_semester_dihapus_kecuali_punya_riwayat_perpindahan(): void
    {
        $this->semester->update(['tanggal_selesai' => '2026-12-16']);
        $jadwal = $this->buatJadwal();
        $berriwayat = $this->buatJadwal(['jam_mulai' => '13:00']);
        $this->catatPerpindahan($berriwayat->pertemuan()->firstWhere('nomor_pertemuan', 17), 'dibatalkan');
        $this->pindahWaktu('2026-10-07 09:00');

        $this->ubah($jadwal, ['hari' => 5])->assertOk();
        $this->ubah($berriwayat, ['hari' => 5, 'jam_mulai' => '13:00'])->assertOk();

        $this->assertSame('2026-12-11', last($this->tanggalPertemuan($jadwal)));
        $this->assertSame('2026-12-14', last($this->tanggalPertemuan($berriwayat)));
    }

    public function test_ubah_tidak_bentrok_dengan_pertemuan_sendiri_tetapi_ditolak_jika_bentrok_dengan_lain(): void
    {
        $jadwal = $this->buatJadwal();
        $lain = $this->buatJadwal(['jam_mulai' => '13:00']);
        $this->pindahWaktu('2026-10-07 09:00');

        $this->ubah($jadwal, ['jam_mulai' => '08:30'])->assertOk();
        $sebelum = $this->tanggalPertemuan($jadwal);

        $this->ubah($jadwal, ['jam_mulai' => '12:00'])->assertConflict()->assertJsonPath('bentrok.0.tanggal', '2026-10-12');
        $this->assertSame('08:30:00', $jadwal->fresh()->jam_mulai);
        $this->assertSame($sebelum, $this->tanggalPertemuan($jadwal));
        $this->assertSame('13:00:00', $lain->fresh()->jam_mulai);
    }

    public function test_menyimpan_tanpa_perubahan_tidak_mencatat_log(): void
    {
        $jadwal = $this->buatJadwal();
        $id = $jadwal->pertemuan()->pluck('id')->all();

        $this->ubah($jadwal)->assertOk();

        $this->assertSame($id, $jadwal->pertemuan()->pluck('id')->all());
        $this->assertSame(0, LogAktivitas::where('jenis_tindakan', 'jadwal.diubah')->count());
    }

    public function test_kelas_hanya_dapat_diganti_sebelum_ada_riwayat(): void
    {
        $jadwal = $this->buatJadwal();
        $lain = $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2');
        $this->ubah($jadwal, ['kelas_id' => $lain->id])->assertOk();

        $this->pindahWaktu('2026-10-07 09:00');
        $this->ubah($jadwal)->assertConflict();
        $this->assertSame($lain->id, $jadwal->fresh()->kelas_id);
    }

    public function test_jadwal_yang_sudah_digantikan_tidak_dapat_diubah_atau_dihapus(): void
    {
        $lama = $this->buatJadwal();
        JadwalUtama::create([...$lama->only([
            'kelas_id', 'mata_kuliah_id', 'jenis_kegiatan', 'ruangan_id', 'jam_mulai', 'jam_selesai', 'berlaku_mulai', 'berlaku_sampai', 'dibuat_oleh',
        ]), 'hari' => 2, 'menggantikan_id' => $lama->id]);

        $this->ubah($lama, ['hari' => 4])->assertConflict();
        $this->deleteJson(self::URL."/{$lama->id}")->assertConflict();
    }

    public function test_hapus_membebaskan_waktu_dan_menyimpan_riwayat(): void
    {
        $jadwal = $this->buatJadwal();
        $this->pindahWaktu('2026-10-07 09:00');

        $this->deleteJson(self::URL."/{$jadwal->id}")->assertOk();

        $this->assertSoftDeleted($jadwal);
        $this->assertSame(17, Pertemuan::where('jadwal_id', $jadwal->id)->count());
        $this->assertSame(1, LogAktivitas::where('jenis_tindakan', 'jadwal.dihapus')->count());
        $this->getJson(self::URL)->assertJsonCount(0, 'data');
        $this->simpan()->assertCreated();
        $this->deleteJson(self::URL."/{$jadwal->id}")->assertNotFound();
    }

    public function test_hapus_ditolak_jika_semua_pertemuan_selesai_atau_ada_pengajuan_menunggu(): void
    {
        $jadwal = $this->buatJadwal();
        $pengajuan = PengajuanJadwalPermanen::create([
            'jadwal_id' => $jadwal->id, 'diajukan_oleh' => $this->admin->id, 'ruangan_baru_id' => $jadwal->ruangan_id,
            'hari_baru' => 2, 'jam_mulai_baru' => '08:00:00', 'jam_selesai_baru' => '09:40:00',
            'tanggal_efektif' => '2026-10-01', 'alasan' => 'Penyesuaian', 'status' => 'menunggu',
        ]);
        $this->deleteJson(self::URL."/{$jadwal->id}")->assertConflict();

        $pengajuan->update(['status' => 'ditolak']);
        $this->pindahWaktu('2026-12-17 09:00');
        $this->deleteJson(self::URL."/{$jadwal->id}")->assertConflict();
        $this->assertNotSoftDeleted($jadwal);
    }

    public function test_perubahan_dan_penghapusan_dibatalkan_jika_log_gagal(): void
    {
        $jadwal = $this->buatJadwal();
        $sebelum = $this->tanggalPertemuan($jadwal);
        LogAktivitas::creating(fn () => throw new RuntimeException('Log gagal'));

        $this->ubah($jadwal, ['hari' => 3])->assertServerError();
        $this->deleteJson(self::URL."/{$jadwal->id}")->assertServerError();

        $this->assertSame($sebelum, $this->tanggalPertemuan($jadwal));
        $this->assertSame(1, $jadwal->fresh()->hari);
        $this->assertNotSoftDeleted($jadwal);
    }

    public function test_formulir_web_kembali_dengan_isian_dan_daftar_bentrok(): void
    {
        $this->post(self::URL, $this->isian())->assertRedirect(self::URL)->assertSessionHas('success');

        $this->from(self::URL.'/tambah')->post(self::URL, $this->isian())
            ->assertRedirect(self::URL.'/tambah')
            ->assertSessionHas('error')
            ->assertSessionHas('bentrok', fn (array $bentrok) => count($bentrok) === 17)
            ->assertSessionHasInput('jam_mulai', '08:00');
    }
}

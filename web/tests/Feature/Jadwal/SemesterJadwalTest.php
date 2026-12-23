<?php

namespace Tests\Feature\Jadwal;

use App\Models\JadwalUtama;
use App\Models\LogAktivitas;
use App\Models\Pertemuan;
use Illuminate\Testing\TestResponse;
use RuntimeException;

class SemesterJadwalTest extends JadwalTestCase
{
    private function dataSemester(array $ubahan = []): array
    {
        return [
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
            ...$ubahan,
        ];
    }

    private function ubahSemester(array $ubahan): TestResponse
    {
        return $this->putJson("/admin/semester/{$this->semester->id}", $this->dataSemester($ubahan));
    }

    public function test_seluruh_jadwal_ikut_saat_tanggal_semester_berubah(): void
    {
        $senin = $this->buatJadwal();
        $jumat = $this->buatJadwal(['hari' => 5]);

        $this->ubahSemester(['tanggal_mulai' => '2026-09-07', 'tanggal_selesai' => '2026-12-11'])
            ->assertOk()->assertJsonPath('jadwal_disesuaikan', 2);

        $this->assertSame(['2026-09-07', '2026-12-07'], $this->pertamaDanTerakhir($senin));
        $this->assertSame(['2026-09-11', '2026-12-11'], $this->pertamaDanTerakhir($jumat));
        $this->assertSame('2026-09-07', $senin->fresh()->berlaku_mulai->toDateString());
        $this->assertSame('2026-12-11', $senin->fresh()->berlaku_sampai->toDateString());
        $this->assertSame(2, LogAktivitas::where('jenis_tindakan', 'jadwal.diubah')->where('alasan', 'Penyesuaian tanggal semester')->count());
        $this->assertSame(2, LogAktivitas::where('jenis_tindakan', 'semester.diubah')->sole()->data['jadwal_disesuaikan']);
    }

    public function test_riwayat_tetap_utuh_saat_semester_diperpendek_lalu_diperpanjang(): void
    {
        $jadwal = $this->buatJadwal();
        $awal = $this->tanggalPertemuan($jadwal);
        $this->pindahWaktu('2026-10-07 09:00');

        $this->ubahSemester(['tanggal_selesai' => '2026-10-08'])->assertOk();
        $this->assertSame(array_slice($awal, 0, 7, true), $this->tanggalPertemuan($jadwal));

        $this->ubahSemester(['tanggal_selesai' => '2026-12-18'])->assertOk();
        $this->assertSame($awal, $this->tanggalPertemuan($jadwal));
    }

    public function test_perpanjangan_ditolak_jika_bentrok_dan_semua_data_tetap(): void
    {
        $jadwal = $this->buatJadwal();
        $lain = $this->buatJadwal(['hari' => 2]);
        $this->pinjam('disetujui', '2026-12-21', '08:00:00', '09:00:00');
        $this->pinjam('disetujui', '2026-12-22', '08:00:00', '09:00:00');
        $jumlahLog = LogAktivitas::count();

        $this->ubahSemester(['tanggal_selesai' => '2026-12-31'])->assertConflict()
            ->assertJsonCount(2, 'bentrok')
            ->assertJsonPath('bentrok.0.tanggal', '2026-12-21')
            ->assertJsonPath('bentrok.1.tanggal', '2026-12-22');

        $this->assertSame('2026-12-18', $this->semester->fresh()->tanggal_selesai->toDateString());
        $this->assertCount(17, $this->tanggalPertemuan($jadwal));
        $this->assertCount(17, $this->tanggalPertemuan($lain));
        $this->assertSame($jumlahLog, LogAktivitas::count());
    }

    public function test_formulir_semester_menampilkan_daftar_bentrok(): void
    {
        $this->buatJadwal();
        $this->pinjam('disetujui', '2026-12-21', '08:00:00', '09:00:00');
        $formulir = "/admin/semester/{$this->semester->id}/edit";

        $this->followingRedirects()->from($formulir)
            ->put("/admin/semester/{$this->semester->id}", $this->dataSemester(['tanggal_selesai' => '2026-12-31']))
            ->assertOk()
            ->assertSee('Jadwal yang bentrok (1)')
            ->assertSee('Senin, 21 Desember 2026')
            ->assertDontSee('Rapat himpunan');
    }

    public function test_perpanjangan_ditolak_jika_ruangan_sudah_nonaktif(): void
    {
        $jadwal = $this->buatJadwal();
        $this->pindahWaktu('2026-12-15 09:00');
        $jadwal->ruangan->update(['is_aktif' => false]);

        $this->ubahSemester(['tanggal_selesai' => '2026-12-31'])->assertConflict()->assertSee('A12 sedang nonaktif');
        $this->assertCount(17, $this->tanggalPertemuan($jadwal));
    }

    public function test_jadwal_terhapus_digantikan_atau_milik_semester_lain_tidak_disentuh(): void
    {
        $terhapus = $this->buatJadwal();
        $this->deleteJson(self::URL."/{$terhapus->id}")->assertOk();
        $lama = $this->buatJadwal(['hari' => 2]);
        $pengganti = $this->buatJadwal(['hari' => 3]);
        $pengganti->update(['menggantikan_id' => $lama->id]);

        $this->ubahSemester(['tanggal_selesai' => '2026-12-04'])->assertOk()->assertJsonPath('jadwal_disesuaikan', 1);

        $this->assertSame(17, Pertemuan::where('jadwal_id', $terhapus->id)->count());
        $this->assertCount(17, $this->tanggalPertemuan($lama));
        $this->assertSame('2026-12-02', last($this->tanggalPertemuan($pengganti)));
    }

    public function test_perubahan_selain_tanggal_tidak_menyusun_ulang_jadwal(): void
    {
        $jadwal = $this->buatJadwal();
        $id = $jadwal->pertemuan()->pluck('id')->all();

        $this->ubahSemester(['jenis' => 'genap'])->assertOk()->assertJsonPath('jadwal_disesuaikan', 0);
        $this->assertSame($id, $jadwal->pertemuan()->pluck('id')->all());
    }

    public function test_perubahan_semester_dibatalkan_jika_log_jadwal_gagal(): void
    {
        $jadwal = $this->buatJadwal();
        LogAktivitas::creating(fn (LogAktivitas $log) => $log->jenis_tindakan === 'jadwal.diubah' ? throw new RuntimeException('Log gagal') : null);

        $this->ubahSemester(['tanggal_selesai' => '2026-12-04'])->assertServerError();

        $this->assertSame('2026-12-18', $this->semester->fresh()->tanggal_selesai->toDateString());
        $this->assertCount(17, $this->tanggalPertemuan($jadwal));
    }

    private function pertamaDanTerakhir(JadwalUtama $jadwal): array
    {
        $tanggal = $this->tanggalPertemuan($jadwal);

        return [head($tanggal), last($tanggal)];
    }
}

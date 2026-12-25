<?php

namespace Tests\Feature\Jadwal;

use App\Models\JadwalUtama;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Testing\TestResponse;

class PratinjauJadwalTest extends JadwalTestCase
{
    private function periksa(array $ubahan = []): TestResponse
    {
        return $this->getJson(self::URL.'/pratinjau?'.http_build_query($this->isian($ubahan)));
    }

    private function keadaan(TestResponse $respons, string $ruangan): string
    {
        return $respons->assertOk()->json("status.{$this->ruangan($ruangan)->id}");
    }

    public function test_waktu_kosong_menghitung_jam_selesai_tanpa_menyimpan(): void
    {
        $respons = $this->periksa(['jam_mulai' => '8.00']);

        $this->assertSame('Kosong', $this->keadaan($respons, 'A12'));
        $respons->assertJsonPath('jam_selesai', '09.40');
        $this->assertStringContainsString('17 pertemuan, 24 Agustus 2026 sampai 14 Desember 2026', $respons->json('isi'));
        $this->assertSame([0, 0], [JadwalUtama::count(), Pertemuan::count()]);
    }

    public function test_status_ruangan_sama_dengan_hasil_penyimpanan(): void
    {
        $this->buatJadwal();
        $kelasLain = $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2')->id;

        $beririsan = $this->periksa(['kelas_id' => $kelasLain, 'jam_mulai' => '09:30']);
        $this->assertSame(['Terisi', 'Kosong'], [$this->keadaan($beririsan, 'A12'), $this->keadaan($beririsan, 'A13')]);
        $this->assertStringContainsString('Bentrok pada 17 tanggal', $beririsan->json('isi'));
        $beririsan->assertJsonPath('bisa_disimpan', false);
        $this->simpan(['kelas_id' => $kelasLain, 'jam_mulai' => '09:30'])->assertConflict();

        $sesudahnya = $this->periksa(['kelas_id' => $kelasLain, 'jam_mulai' => '09:40']);
        $this->assertSame('Kosong', $this->keadaan($sesudahnya, 'A12'));
        $sesudahnya->assertJsonPath('bisa_disimpan', true);
        $this->simpan(['kelas_id' => $kelasLain, 'jam_mulai' => '09:40'])->assertCreated();
    }

    public function test_kelas_yang_sama_bentrok_walau_ruangannya_kosong(): void
    {
        $this->buatJadwal();

        $respons = $this->periksa(['ruangan_id' => $this->ruangan('A13')->id]);
        $this->assertSame('Kosong', $this->keadaan($respons, 'A13'));
        $respons->assertJsonPath('bisa_disimpan', false);
        $this->assertStringContainsString('Kelas ini sudah punya jadwal di A12', $respons->json('isi'));
    }

    public function test_peminjaman_di_luar_tanggal_pertemuan_tidak_menandai_ruangan_terisi(): void
    {
        $this->pinjam('disetujui', '2026-08-25', '08:00:00', '10:00:00');
        $this->pinjam('menunggu', '2026-08-31', '08:00:00', '10:00:00');
        $this->assertSame('Kosong', $this->keadaan($this->periksa(), 'A12'));

        $this->pinjam('disetujui', '2026-08-31', '08:00:00', '10:00:00');
        $this->assertSame('Terisi', $this->keadaan($this->periksa(), 'A12'));
    }

    public function test_jadwal_yang_sedang_diubah_tidak_bentrok_dengan_dirinya(): void
    {
        $jadwal = $this->buatJadwal();
        $isian = ['jadwal_id' => $jadwal->id, 'jam_mulai' => '09:00'];

        $this->assertSame('Kosong', $this->keadaan($this->periksa($isian), 'A12'));
        $this->assertSame('Terisi', $this->keadaan($this->periksa(['jam_mulai' => '09:00']), 'A12'));

        $this->pindahWaktu('2026-09-01 09:00');
        $respons = $this->periksa($isian);
        $this->assertSame('Kosong', $this->keadaan($respons, 'A12'));
        $this->assertStringContainsString('15 pertemuan, 7 September 2026', $respons->json('isi'));
        $this->assertSame('08:00:00', $jadwal->fresh()->jam_mulai);
    }

    public function test_aturan_operasional_ikut_ditampilkan(): void
    {
        $sabtu = $this->periksa(['hari' => 6])->assertJsonPath('bisa_disimpan', false);
        $this->assertSame(['Tutup', 'Kosong'], [$this->keadaan($sabtu, 'A12'), $this->keadaan($sabtu, 'Laboratorium Big Data')]);
        $this->assertStringContainsString('perkuliahan mahasiswa magister', $sabtu->json('isi'));

        $malam = $this->periksa(['jam_mulai' => '17:00', 'ruangan_id' => null]);
        $this->assertSame('', $this->keadaan($malam, 'A12'));
        $malam->assertJsonPath('bisa_disimpan', false);
        $this->periksa(['ruangan_id' => null])->assertJsonPath('bisa_disimpan', false);
        $this->assertStringContainsString('pukul 06.00–18.00', $malam->json('isi'));
    }

    public function test_isian_yang_belum_lengkap_dijelaskan(): void
    {
        $this->periksa(['jam_mulai' => ''])->assertUnprocessable()->assertJsonPath('errors.jam_mulai.0', 'Lengkapi kelas, hari, dan jamnya dulu.');
        $this->periksa(['jenis_kegiatan' => 'praktikum'])->assertUnprocessable()->assertJsonPath('errors.jam_selesai.0', 'Jam selesai praktikum wajib diisi.');
    }

    public function test_hanya_admin_yang_dapat_memeriksa(): void
    {
        foreach ([User::ROLE_MAHASISWA, User::ROLE_DOSEN] as $role) {
            $this->masukSebagai($role);
            $this->periksa()->assertForbidden();
            $this->get(self::URL.'/kalender')->assertForbidden();
        }
    }
}

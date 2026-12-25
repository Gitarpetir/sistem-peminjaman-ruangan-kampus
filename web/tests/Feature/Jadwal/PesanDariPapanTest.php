<?php

namespace Tests\Feature\Jadwal;

use App\Models\PenugasanPj;
use App\Models\User;
use Illuminate\Support\Collection;

class PesanDariPapanTest extends JadwalTestCase
{
    private const PETUNJUK = 'jam yang kosong untuk meminjam';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buatJadwal();
    }

    private function celah(string $isian, string $url = '/mahasiswa/jadwal'): Collection
    {
        preg_match_all('/data-celah="([^"]+)"/', $this->get("$url?$isian")->assertOk()->getContent(), $temuan);

        return collect($temuan[1])->map(fn (string $isi) => json_decode(html_entity_decode($isi), true));
    }

    public function test_mahasiswa_mendapat_celah_setiap_ruangan_beserta_jam_terisi(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $celah = $this->celah('tanggal=2026-08-31');
        $a12 = $celah->first(fn (array $isi) => str_contains($isi['alamat'], 'ruangan_id='.$this->ruangan('A12')->id.'&'));

        $this->assertCount(8, $celah);
        $this->assertSame([360, [[480, 580]]], [$a12['mulai'], $a12['terisi']]);
        $this->get("{$a12['alamat']}&jam_mulai=09:40&jam_selesai=10:30")->assertOk()
            ->assertViewHas('awal', ['ruangan_id' => (string) $this->ruangan('A12')->id, 'tanggal' => '2026-08-31', 'jam_mulai' => '09:40', 'jam_selesai' => '10:30']);
    }

    public function test_dosen_dan_admin_hanya_melihat_jadwal(): void
    {
        $this->assertCount(0, $this->celah('tanggal=2026-08-31', '/admin/jadwal/kalender'));
        $this->masukSebagai(User::ROLE_DOSEN);
        $this->assertCount(0, $this->celah('tanggal=2026-08-31', '/dosen/jadwal'));
        $this->get('/dosen/jadwal?tanggal=2026-08-31')->assertDontSee(self::PETUNJUK);
    }

    public function test_jam_yang_sudah_lewat_tidak_bisa_dipilih(): void
    {
        $this->pindahWaktu('2026-08-31 10:12');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertSame([620], $this->celah('tanggal=2026-08-31')->pluck('mulai')->unique()->all());
        $this->assertSame([360], $this->celah('tanggal=2026-09-01')->pluck('mulai')->unique()->all());
        $this->assertCount(0, $this->celah('tanggal=2026-08-28'));

        $this->pindahWaktu('2026-08-31 17:55');
        $this->assertCount(0, $this->celah('tanggal=2026-08-31'));
        $this->get('/mahasiswa/jadwal?tanggal=2026-08-31')->assertDontSee(self::PETUNJUK);
    }

    public function test_sabtu_hanya_laboratorium_dan_minggu_tutup(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertCount(3, $this->celah('tanggal=2026-09-05'));
        $this->assertCount(0, $this->celah('tanggal=2026-09-06'));
    }

    public function test_papan_yang_disaring_tidak_menawarkan_jam_karena_kegiatan_lain_tersembunyi(): void
    {
        $pj = $this->masukSebagai(User::ROLE_MAHASISWA);
        PenugasanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $pj->id, 'mulai_pada' => now(), 'aktif' => 1]);

        foreach (['jenis=peminjaman', 'mata_kuliah_saya=1', "mata_kuliah_id={$this->praktikum->id}"] as $saringan) {
            $this->assertCount(0, $this->celah("tanggal=2026-08-31&$saringan"));
            $this->get("/mahasiswa/jadwal?tanggal=2026-08-31&$saringan")->assertSee('Hapus saringan dulu');
        }
        $this->assertCount(2, $this->celah('tanggal=2026-08-31&ruangan_id='.$this->ruangan('A12')->id));
    }

    public function test_tampilan_minggu_menawarkan_hari_yang_belum_lewat(): void
    {
        $this->pindahWaktu('2026-09-02 07:00');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertCount(3, $this->celah('view=mingguan&tanggal=2026-09-02&ruangan_id='.$this->ruangan('A12')->id));
        $this->assertCount(0, $this->celah('view=mingguan&tanggal=2026-08-26'));
        $this->assertCount(0, $this->celah('view=bulanan&tanggal=2026-09-02'));
    }
}

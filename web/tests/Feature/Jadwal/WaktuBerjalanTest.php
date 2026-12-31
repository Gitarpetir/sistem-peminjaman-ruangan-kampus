<?php

namespace Tests\Feature\Jadwal;

use App\Models\User;
use App\Services\KetersediaanService;
use App\Services\PenandaPerubahanService;
use PHPUnit\Framework\Attributes\DataProvider;

class WaktuBerjalanTest extends JadwalTestCase
{
    private function versiPada(string $waktu): string
    {
        $this->pindahWaktu($waktu);

        return app(PenandaPerubahanService::class)->versi($this->admin->id);
    }

    public function test_penanda_berubah_tepat_saat_kuliah_mulai_dan_selesai(): void
    {
        $this->buatJadwal();

        $sebelum = $this->versiPada('2026-08-24 07:59:59');
        $berlangsung = $this->versiPada('2026-08-24 08:00:00');
        $this->assertNotSame($sebelum, $berlangsung);
        $this->assertSame($berlangsung, $this->versiPada('2026-08-24 09:39:59'));
        $this->assertNotSame($berlangsung, $this->versiPada('2026-08-24 09:40:00'));
    }

    public function test_penanda_berubah_saat_peminjaman_mulai_dan_selesai(): void
    {
        $this->pinjam('disetujui', '2026-08-24', '11:00', '12:00');

        $versi = array_map($this->versiPada(...), ['2026-08-24 10:59:00', '2026-08-24 11:00:00', '2026-08-24 12:00:00']);

        $this->assertCount(3, array_unique($versi));
    }

    public function test_penanda_mengabaikan_peminjaman_batal_dan_jadwal_dihapus(): void
    {
        $jadwal = $this->buatJadwal();
        $jadwal->delete();
        $this->pinjam('menunggu', '2026-08-24', '10:00', '11:00');
        $this->pinjam('ditolak', '2026-08-24', '12:00', '13:00');
        $this->pinjam('dibatalkan', '2026-08-24', '14:00', '15:00');

        $versi = array_map($this->versiPada(...), [
            '2026-08-24 07:59:00',
            '2026-08-24 08:00:00',
            '2026-08-24 10:00:00',
            '2026-08-24 12:00:00',
            '2026-08-24 14:00:00',
        ]);

        $this->assertCount(1, array_unique($versi));
    }

    public function test_penanda_berubah_saat_ruangan_buka_tutup_dan_berganti_hari(): void
    {
        $versi = array_map($this->versiPada(...), ['2026-08-24 05:59:00', '2026-08-24 06:00:00', '2026-08-24 18:00:00', '2026-08-25 05:59:00']);

        $this->assertNotSame($versi[0], $versi[1]);
        $this->assertNotSame($versi[1], $versi[2]);
        $this->assertNotSame($versi[2], $versi[3]);
    }

    #[DataProvider('waktuBeranda')]
    public function test_beranda_menampilkan_hari_ini_sampai_ruangan_tutup(string $sekarang, string $tanggal): void
    {
        $this->pindahWaktu($sekarang);
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->get('/mahasiswa')->assertOk()->assertViewHas('tanggal', $tanggal)->assertSee('data-atur="sekarang"', false);
    }

    public static function waktuBeranda(): array
    {
        return [
            'pagi' => ['2026-08-24 05:30', '2026-08-24'],
            'menjelang tutup' => ['2026-08-24 17:59', '2026-08-24'],
            'sudah tutup' => ['2026-08-24 18:00', '2026-08-25'],
            'Sabtu malam' => ['2026-08-29 18:00', '2026-08-31'],
            'Minggu' => ['2026-08-30 10:00', '2026-08-31'],
        ];
    }

    public function test_pemakaian_hari_ini_mengikuti_jadwal_dan_peminjaman_disetujui(): void
    {
        $this->buatJadwal();
        $this->pinjam('disetujui', '2026-08-24', '10:00', '11:00');
        $this->pinjam('menunggu', '2026-08-24', '13:00', '14:00');
        $this->pindahWaktu('2026-08-24 08:30');

        $a12 = $this->ruangan('A12');
        $pemakaian = app(KetersediaanService::class)->pemakaianHariIni(collect([$a12]))[$a12->id];

        $this->assertSame('2026-08-24', $pemakaian['tanggal']);
        $this->assertFalse($pemakaian['tutup']);
        $this->assertSame([[480, 580], [600, 660]], $pemakaian['terisi']->all());
    }

    public function test_daftar_dan_rincian_ruangan_membawa_tanda_tanpa_data_peminjam(): void
    {
        $this->pinjam('disetujui', '2026-08-24', '10:00', '11:00');
        $this->pindahWaktu('2026-08-24 10:30');
        $isi = e('"terisi":[[600,660]]');

        $this->get('/admin/ruangan')->assertOk()->assertSee($isi, false);
        $this->masukSebagai(User::ROLE_MAHASISWA);
        foreach (['/mahasiswa/ruangan', "/mahasiswa/ruangan/{$this->ruangan('A12')->id}"] as $alamat) {
            $this->get($alamat)->assertOk()->assertSee($isi, false)->assertDontSee('Rapat himpunan');
        }
        $this->get('/mahasiswa/jadwal?view=harian&tanggal=2026-08-24')->assertOk()->assertSee($isi, false);
        $this->get('/mahasiswa/jadwal?view=harian&tanggal=2026-08-25')->assertOk()->assertDontSee('data-tanda-kini', false);
    }

    public function test_hasil_pencarian_menandai_ruangan_yang_dipilih(): void
    {
        $this->buatJadwal();
        $this->masukSebagai(User::ROLE_MAHASISWA);
        $status = fn (string $mulai, string $selesai) => $this->get('/mahasiswa/ketersediaan?'.http_build_query([
            'tanggal' => '2026-08-24', 'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'ruangan_id' => $this->ruangan('A12')->id,
        ]))->assertOk()->viewData('statusTerpilih');

        $this->assertSame('Terisi', $status('09:30', '10:30'));
        $this->assertSame('Kosong', $status('09:40', '10:30'));
    }

    public function test_pencarian_ruangan_tetap_membawa_tanda_kini_pada_kartu(): void
    {
        $this->pinjam('disetujui', '2026-08-24', '10:00', '11:00');
        $this->pindahWaktu('2026-08-24 10:30');
        $isi = e('"terisi":[[600,660]]');

        $this->get('/admin/ruangan?q=A1')->assertOk()->assertSee('data-tanda-kini', false)->assertSee($isi, false);
        $this->masukSebagai(User::ROLE_MAHASISWA);
        $this->get('/mahasiswa/ruangan?q=A1')
            ->assertOk()
            ->assertSee('data-tanda-kini', false)
            ->assertSee($isi, false)
            ->assertSee('data-tanggal-berjalan', false);
    }
}

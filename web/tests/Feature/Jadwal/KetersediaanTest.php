<?php

namespace Tests\Feature\Jadwal;

use App\Models\Fasilitas;
use App\Models\Pertemuan;
use App\Models\User;
use App\Services\BentrokService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

class KetersediaanTest extends JadwalTestCase
{
    private const HALAMAN = '/mahasiswa/ketersediaan';

    private const HALAMAN_ADMIN = '/admin/ketersediaan';

    private const LAB = ['Laboratorium Big Data', 'Laboratorium Komputer Dasar', 'Laboratorium Manajemen Teknologi Informasi'];

    private function halaman(string $tanggal, string $mulai, string $selesai, array $filter = [])
    {
        return $this->get(self::HALAMAN.'?'.http_build_query([
            'tanggal' => $tanggal, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai, ...$filter,
        ]))->assertOk();
    }

    private function tersedia(string $tanggal, string $mulai, string $selesai, array $filter = []): array
    {
        return $this->halaman($tanggal, $mulai, $selesai, $filter)->viewData('availableRooms')->pluck('nama')->all();
    }

    private function linimasa(string $tanggal, string $ruangan): Collection
    {
        return $this->halaman($tanggal, '17:00', '18:00', ['ruangan_id' => $this->ruangan($ruangan)->id])
            ->viewData('timelineSlots')
            ->map(fn (array $slot) => [$slot['status'], $slot['jam_mulai'], $slot['jam_selesai'], $slot['label'], $slot['has_pending']]);
    }

    public function test_ruangan_harus_kosong_sepanjang_rentang_yang_diminta(): void
    {
        $this->buatJadwal();
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertNotContains('A12', $this->tersedia('2026-08-24', '09:30', '10:30'));
        $this->assertContains('A13', $this->tersedia('2026-08-24', '09:30', '10:30'));
        $this->assertContains('A12', $this->tersedia('2026-08-24', '09:40', '10:30'));
        $this->assertContains('A12', $this->tersedia('2026-08-24', '07:00', '08:00'));
        $this->assertNotContains('A12', $this->tersedia('2026-08-24', '06:00', '18:00'));
        $this->assertContains('A12', $this->tersedia('2026-08-25', '08:00', '09:40'));
    }

    public function test_hanya_peminjaman_disetujui_yang_mengunci_ruangan(): void
    {
        foreach (['A12' => 'menunggu', 'A13' => 'disetujui', 'A14' => 'ditolak', 'A15' => 'dibatalkan', 'A16' => 'dialihkan'] as $ruangan => $status) {
            $this->pinjam($status, '2026-08-25', '08:00:00', '10:00:00', $ruangan);
        }
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertSame(['A12', 'A14', 'A15', 'A16'], $this->tersedia('2026-08-25', '09:00', '11:00', ['jenis' => 'kelas']));
    }

    public function test_pertemuan_yang_dipindahkan_mengunci_waktu_baru_saja(): void
    {
        $this->buatJadwal();
        Pertemuan::whereDate('tanggal', '2026-08-24')->sole()->update([
            'tanggal' => '2026-08-25', 'ruangan_id' => $this->ruangan('A13')->id, 'dipindahkan' => true,
        ]);
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertContains('A12', $this->tersedia('2026-08-24', '08:00', '09:40'));
        $this->assertNotContains('A13', $this->tersedia('2026-08-25', '08:00', '09:40'));
    }

    public function test_jadwal_terhapus_membebaskan_ruangan(): void
    {
        $jadwal = $this->buatJadwal();
        $this->deleteJson(self::URL."/{$jadwal->id}")->assertSuccessful();
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertContains('A12', $this->tersedia('2026-08-24', '08:00', '09:40'));
    }

    public function test_sabtu_hanya_laboratorium_dan_minggu_tutup(): void
    {
        $this->buatJadwal([
            'jenis_kegiatan' => 'praktikum', 'mata_kuliah_id' => $this->praktikum->id, 'hari' => 6,
            'ruangan_id' => $this->ruangan('Laboratorium Big Data')->id, 'jam_mulai' => '11:30', 'jam_selesai' => '13:30',
        ]);
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertSame(self::LAB, $this->tersedia('2026-08-29', '09:30', '11:30'));
        $this->assertSame(array_slice(self::LAB, 1), $this->tersedia('2026-08-29', '10:00', '12:00'));
        $this->assertSame([['diblokir', '06.00', '18.00', 'Ruangan digunakan untuk perkuliahan mahasiswa magister.', false]],
            $this->linimasa('2026-08-29', 'A14')->all());

        $this->assertSame([], $this->tersedia('2026-08-30', '10:00', '12:00'));
        $this->halaman('2026-08-30', '10:00', '12:00')->assertSee('Hari Minggu tutup');
    }

    public function test_filter_kapasitas_jenis_fasilitas_dan_status(): void
    {
        $proyektor = Fasilitas::create(['nama' => 'Proyektor']);
        $this->ruangan('A15')->fasilitas()->attach($proyektor);
        $this->ruangan('A16')->update(['is_aktif' => false]);
        $this->masukSebagai(User::ROLE_MAHASISWA);
        $cari = fn (array $filter) => $this->tersedia('2026-08-25', '08:00', '10:00', $filter);

        $this->assertSame(['A14', 'Laboratorium Big Data'], $cari(['kapasitas_min' => 45]));
        $this->assertSame(['Laboratorium Big Data'], $cari(['kapasitas_min' => 45, 'komputer' => 1]));
        $this->assertSame(['A12', 'A13', 'A14', 'A15'], $cari(['jenis' => 'kelas']));
        $this->assertSame(['A15'], $cari(['fasilitas' => [$proyektor->id]]));
        $this->assertSame([['diblokir', '06.00', '18.00', 'Ruangan sedang nonaktif.', false]], $this->linimasa('2026-08-25', 'A16')->all());
    }

    public function test_linimasa_membagi_hari_menjadi_waktu_terisi_dan_kosong(): void
    {
        $this->buatJadwal();
        $this->pinjam('disetujui', '2026-08-24', '09:40', '11:00');
        $this->pinjam('menunggu', '2026-08-24', '13:00', '14:00');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertSame([
            ['kosong', '06.00', '08.00', 'Kosong / Tersedia', false],
            ['kuliah', '08.00', '09.40', 'Basis Data (Paralel 1)', false],
            ['peminjaman', '09.40', '11.00', 'Peminjaman Ruangan', false],
            ['kosong', '11.00', '18.00', 'Kosong / Tersedia', true],
        ], $this->linimasa('2026-08-24', 'A12')->all());
        $this->halaman('2026-08-24', '12:00', '13:00', ['ruangan_id' => $this->ruangan('A12')->id])
            ->assertSee('Ada pengajuan yang masih menunggu')->assertDontSee('Rapat himpunan');
    }

    public function test_waktu_yang_sudah_lewat_tidak_ditawarkan(): void
    {
        $this->buatJadwal();
        $this->pindahWaktu('2026-08-24 10:15');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertSame([
            ['diblokir', '06.00', '08.00', 'Waktu sudah lewat', false],
            ['kuliah', '08.00', '09.40', 'Basis Data (Paralel 1)', false],
            ['diblokir', '09.40', '10.15', 'Waktu sudah lewat', false],
            ['kosong', '10.15', '18.00', 'Kosong / Tersedia', false],
        ], $this->linimasa('2026-08-24', 'A12')->all());

        $this->assertCount(8, $this->tersedia('2026-08-24', '10:15', '11:00'));
        $this->get(self::HALAMAN.'?tanggal=2026-08-24&jam_mulai=10:00&jam_selesai=11:00')->assertSessionHasErrors('jam_mulai');
    }

    public static function waktuAwal(): array
    {
        return [
            'pagi' => ['2026-08-24 06:30', '2026-08-24', '08:00', '10:00'],
            'tepat jam delapan' => ['2026-08-24 08:00', '2026-08-24', '08:00', '10:00'],
            'siang' => ['2026-08-24 13:20', '2026-08-24', '14:00', '16:00'],
            'sore' => ['2026-08-24 16:20', '2026-08-24', '17:00', '18:00'],
            'malam' => ['2026-08-24 19:00', '2026-08-25', '08:00', '10:00'],
            'sabtu malam' => ['2026-08-29 19:00', '2026-08-31', '08:00', '10:00'],
            'minggu' => ['2026-08-30 09:00', '2026-08-31', '08:00', '10:00'],
        ];
    }

    #[DataProvider('waktuAwal')]
    public function test_halaman_awal_memilih_waktu_terdekat(string $sekarang, string $tanggal, string $mulai, string $selesai): void
    {
        $this->pindahWaktu($sekarang);
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->get(self::HALAMAN)->assertOk()
            ->assertViewHas('selectedDate', $tanggal)
            ->assertViewHas('selectedStartTime', $mulai)
            ->assertViewHas('selectedEndTime', $selesai)
            ->assertViewHas('availableRooms', fn (Collection $ruangans) => $ruangans->count() === 8);
    }

    public function test_tautan_dengan_ruangan_atau_tanggal_saja_tetap_terbuka(): void
    {
        $this->pindahWaktu('2026-08-24 19:00');
        $this->masukSebagai(User::ROLE_MAHASISWA);
        $a14 = $this->ruangan('A14');

        $this->get(self::HALAMAN."?ruangan_id={$a14->id}")->assertOk()->assertViewHas('focusedRoom', fn ($ruangan) => $ruangan->is($a14));
        $this->get(self::HALAMAN.'?tanggal=2026-08-24')->assertOk()->assertViewHas('availableRooms', fn (Collection $ruangans) => $ruangans->isEmpty());
        $this->get(self::HALAMAN.'?tanggal=2026-08-26')->assertOk()->assertViewHas('selectedStartTime', '08:00');
    }

    public function test_jam_boleh_ditulis_dengan_titik(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);

        foreach (['8.00' => '08:00', '08.30' => '08:30', '9' => '09:00'] as $ditulis => $dibaca) {
            $this->halaman('2026-08-25', $ditulis, '10.40')
                ->assertViewHas('selectedStartTime', $dibaca)
                ->assertViewHas('selectedEndTime', '10:40');
        }
    }

    public function test_pilihan_ruangan_mempertahankan_waktu_dan_saringan(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);
        $a14 = $this->ruangan('A14');

        $this->halaman('2026-08-25', '08:00', '09:40', ['jenis' => 'kelas', 'kapasitas_min' => 75])
            ->assertSee(route('mahasiswa.ketersediaan.index', [
                'jenis' => 'kelas', 'kapasitas_min' => 75, 'tanggal' => '2026-08-25',
                'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'ruangan_id' => $a14->id,
            ]))
            ->assertSee('1 ruangan kosong');
    }

    public static function pencarianTidakSah(): array
    {
        $waktu = ['tanggal' => '2026-08-25', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'];

        return [
            'tanggal lampau' => [[...$waktu, 'tanggal' => '2026-08-09'], 'tanggal'],
            'tanggal mustahil' => [[...$waktu, 'tanggal' => '2026-02-31'], 'tanggal'],
            'tanpa tanggal' => [[...$waktu, 'tanggal' => ''], 'tanggal'],
            'tanpa jam mulai' => [[...$waktu, 'jam_mulai' => ''], 'jam_mulai'],
            'tanpa jam selesai' => [[...$waktu, 'jam_selesai' => ''], 'jam_selesai'],
            'jam selesai sama' => [[...$waktu, 'jam_selesai' => '08:00'], 'jam_selesai'],
            'jam terbalik' => [[...$waktu, 'jam_selesai' => '07:00'], 'jam_selesai'],
            'sebelum buka' => [[...$waktu, 'jam_mulai' => '05:59'], 'jam_mulai'],
            'setelah tutup' => [[...$waktu, 'jam_selesai' => '18:01'], 'jam_selesai'],
            'menit mustahil' => [[...$waktu, 'jam_mulai' => '08.75'], 'jam_mulai'],
            'format jam' => [[...$waktu, 'jam_mulai' => '8 pagi'], 'jam_mulai'],
            'jenis' => [[...$waktu, 'jenis' => 'aula'], 'jenis'],
            'kapasitas' => [[...$waktu, 'kapasitas_min' => 0], 'kapasitas_min'],
            'fasilitas' => [[...$waktu, 'fasilitas' => [999]], 'fasilitas.0'],
            'ruangan' => [[...$waktu, 'ruangan_id' => 999], 'ruangan_id'],
        ];
    }

    #[DataProvider('pencarianTidakSah')]
    public function test_pencarian_tidak_sah_ditolak(array $isian, string $kolom): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->get(self::HALAMAN.'?'.http_build_query($isian))->assertRedirect(self::HALAMAN)->assertSessionHasErrors($kolom);
    }

    public function test_hasil_pencarian_sama_dengan_pemeriksaan_bentrok(): void
    {
        $this->buatJadwal();
        $this->pinjam('disetujui', '2026-08-24', '13:00:00', '15:00:00', 'A13');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        foreach ([['07:00', '08:00'], ['09:39', '10:00'], ['12:00', '13:01'], ['15:00', '16:00']] as [$mulai, $selesai]) {
            $tersedia = $this->tersedia('2026-08-24', $mulai, $selesai);
            foreach (['A12', 'A13'] as $nama) {
                $bentrok = app(BentrokService::class)->cari($this->ruangan($nama)->id, ['2026-08-24'], "$mulai:00", "$selesai:00");
                $this->assertSame($bentrok->isEmpty(), in_array($nama, $tersedia, true), "$nama $mulai");
            }
        }
    }

    public function test_pencarian_hemat_query_dan_mengikuti_peran(): void
    {
        $this->buatJadwal();
        $this->masukSebagai(User::ROLE_MAHASISWA);
        DB::enableQueryLog();
        $this->tersedia('2026-08-24', '08:00', '10:00');
        $this->assertLessThanOrEqual(25, count(DB::getQueryLog()));

        foreach ([User::ROLE_DOSEN, User::ROLE_ADMIN] as $role) {
            $this->masukSebagai($role);
            $this->get(self::HALAMAN)->assertForbidden();
        }
        foreach ([User::ROLE_DOSEN, User::ROLE_MAHASISWA] as $role) {
            $this->masukSebagai($role);
            $this->get(self::HALAMAN_ADMIN)->assertForbidden();
        }
        Auth::logout();
        $this->get(self::HALAMAN)->assertRedirect('/login');
        $this->get(self::HALAMAN_ADMIN)->assertRedirect('/login');
    }

    public function test_admin_mencari_ruangan_kosong_tanpa_tombol_pinjam(): void
    {
        $this->buatJadwal();
        $this->masukSebagai(User::ROLE_ADMIN);
        $a13 = $this->ruangan('A13');
        $waktu = ['tanggal' => '2026-08-24', 'jam_mulai' => '09:30', 'jam_selesai' => '10:30'];

        $respons = $this->get(self::HALAMAN_ADMIN.'?'.http_build_query([...$waktu, 'ruangan_id' => $a13->id]))
            ->assertOk()
            ->assertSee(route('admin.ketersediaan.index', [...$waktu, 'ruangan_id' => $a13->id]))
            ->assertSee(route('admin.ruangan.edit', $a13))
            ->assertDontSee('/mahasiswa/')
            ->assertDontSee('>Pinjam', false);

        $tersedia = $respons->viewData('availableRooms')->pluck('nama');
        $this->assertContains('A13', $tersedia);
        $this->assertNotContains('A12', $tersedia);

        $this->get(route('admin.ruangan.index'))->assertSee(route('admin.ketersediaan.index'));
        $this->get(route('admin.ruangan.edit', $a13))->assertSee(route('admin.ketersediaan.index', ['ruangan_id' => $a13->id]));
    }

    public function test_denah_berisi_waktu_terpakai_tanpa_data_peminjam(): void
    {
        $this->buatJadwal();
        $this->pinjam('disetujui', '2026-08-24', '10:00', '12:00');
        $this->pinjam('menunggu', '2026-08-24', '13:00', '14:00');
        $this->ruangan('A16')->update(['is_aktif' => false]);
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $respons = $this->getJson(self::HALAMAN.'/denah?tanggal=2026-08-24')->assertOk()->assertJsonCount(7)->assertDontSee('Rapat himpunan');
        $denah = collect($respons->json())->keyBy('nama');

        $this->assertSame([[480, 580], [600, 720]], $denah['A12']['terisi']);
        $this->assertSame([[], false], [$denah['A13']['terisi'], $denah['A13']['tutup']]);
        $this->assertSame('50 komputer', $denah['Laboratorium Big Data']['fasilitas']);
    }

    public function test_denah_mengikuti_hari_operasional(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);
        $tutup = fn (string $tanggal) => collect($this->getJson(self::HALAMAN."/denah?tanggal=$tanggal")->assertOk()->json())
            ->where('tutup', true)->count();

        $this->assertSame([0, 5, 8], array_map($tutup, ['2026-08-28', '2026-08-29', '2026-08-30']));
        $this->getJson(self::HALAMAN.'/denah?tanggal=2026-08-09')->assertUnprocessable();
    }

    public function test_denah_hanya_untuk_mahasiswa(): void
    {
        $this->masukSebagai(User::ROLE_DOSEN);
        $this->getJson(self::HALAMAN.'/denah')->assertForbidden();
        Auth::logout();
        $this->getJson(self::HALAMAN.'/denah')->assertUnauthorized();
    }
}

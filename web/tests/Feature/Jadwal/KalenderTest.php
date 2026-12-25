<?php

namespace Tests\Feature\Jadwal;

use App\Models\JadwalUtama;
use App\Models\PenugasanPj;
use App\Models\PerpindahanPertemuan;
use App\Models\Pertemuan;
use App\Models\Semester;
use App\Models\User;
use App\Services\KalenderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

class KalenderTest extends JadwalTestCase
{
    private const MAHASISWA = '/mahasiswa/jadwal';

    private const DOSEN = '/dosen/jadwal';

    private function kegiatan(array $filter = [], string $url = self::MAHASISWA): Collection
    {
        return $this->get($url.'?'.http_build_query($filter))->assertOk()->viewData('events');
    }

    private function jadwalPraktikum(): JadwalUtama
    {
        return $this->buatJadwal([
            'jenis_kegiatan' => 'praktikum', 'mata_kuliah_id' => $this->praktikum->id,
            'ruangan_id' => $this->ruangan('Laboratorium Big Data')->id,
            'jam_mulai' => '16:00', 'jam_selesai' => '18:00',
        ]);
    }

    private function jadikanPj(User $mahasiswa): PenugasanPj
    {
        return PenugasanPj::create([
            'kelas_id' => $this->kelas->id, 'mahasiswa_id' => $mahasiswa->id, 'mulai_pada' => now(), 'aktif' => 1,
        ]);
    }

    private function pindahkan(Pertemuan $pertemuan, string $tanggal, string $ruangan, string $mulai, string $selesai): void
    {
        PerpindahanPertemuan::create([
            'pertemuan_id' => $pertemuan->id, 'diubah_oleh' => $this->admin->id, 'alasan' => 'Dosen dinas luar',
            'tanggal_asal' => $pertemuan->tanggal, 'ruangan_asal_id' => $pertemuan->ruangan_id,
            'jam_mulai_asal' => $pertemuan->jam_mulai, 'jam_selesai_asal' => $pertemuan->jam_selesai,
            'tanggal_baru' => $tanggal, 'ruangan_baru_id' => $this->ruangan($ruangan)->id,
            'jam_mulai_baru' => $mulai, 'jam_selesai_baru' => $selesai, 'status' => 'berlaku',
        ]);
        $pertemuan->update([
            'tanggal' => $tanggal, 'ruangan_id' => $this->ruangan($ruangan)->id,
            'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'dipindahkan' => true,
        ]);
    }

    public function test_halaman_awal_menampilkan_hari_ini_untuk_seluruh_ruangan(): void
    {
        $this->buatJadwal();
        $this->jadwalPraktikum();
        $this->buatJadwal(['hari' => 2]);
        $this->pindahWaktu('2026-08-31 07:00');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $respons = $this->get(self::MAHASISWA)->assertOk()
            ->assertViewHas('viewMode', 'harian')->assertViewHas('selectedDate', '2026-08-31')
            ->assertSee('Praktikum Basis Data')->assertSee('Laboratorium Komputer Dasar');

        $this->assertCount(8, $respons->viewData('ruangans'));
        $this->assertSame([
            'ruangan_id' => $this->ruangan('A12')->id, 'ruangan' => 'A12',
            'tanggal' => '2026-08-31', 'tanggal_label' => 'Senin, 31 Agustus 2026',
            'jam_mulai' => '08.00', 'jam_selesai' => '09.40',
            'jenis' => 'kuliah', 'jenis_kegiatan' => 'kuliah',
            'mata_kuliah' => 'Basis Data', 'kelas_id' => $this->kelas->id, 'kelas' => 'Paralel 1', 'pj' => null, 'keterangan_perubahan' => null,
        ], $respons->viewData('events')->first());
        $this->assertSame(['Basis Data', 'Praktikum Basis Data'], $respons->viewData('events')->pluck('mata_kuliah')->all());
    }

    public function test_tampilan_mingguan_dan_bulanan_memuat_rentang_yang_terlihat(): void
    {
        $this->buatJadwal();
        $this->buatJadwal(['hari' => 5]);
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $minggu = $this->kegiatan(['view' => 'mingguan', 'tanggal' => '2026-09-02']);
        $this->assertSame(['2026-08-31', '2026-09-04'], $minggu->pluck('tanggal')->all());

        $bulan = $this->kegiatan(['view' => 'bulanan', 'tanggal' => '2026-09-15'])->pluck('tanggal');
        $this->assertSame('2026-08-31', $bulan->first());
        $this->assertSame('2026-10-02', $bulan->last());
        $this->assertCount(10, $bulan);
    }

    public function test_perpindahan_membebaskan_waktu_asal_dan_menjelaskan_perubahan(): void
    {
        $pertemuan = $this->buatJadwal()->pertemuan()->orderBy('nomor_pertemuan')->first();
        $this->pindahkan($pertemuan, '2026-08-26', 'A13', '10:00', '11:40');
        $this->pindahkan($pertemuan, '2026-08-27', 'A14', '13:00', '14:40');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        foreach (['2026-08-24', '2026-08-26'] as $tanggal) {
            $this->assertEmpty($this->kegiatan(['tanggal' => $tanggal]));
        }
        $pengganti = $this->kegiatan(['tanggal' => '2026-08-27'])->sole();
        $this->assertSame(['perubahan_sementara', 'kuliah', 'A14', '13.00'], [
            $pengganti['jenis'], $pengganti['jenis_kegiatan'], $pengganti['ruangan'], $pengganti['jam_mulai'],
        ]);
        $this->assertSame(
            'Dipindahkan dari Senin, 24 Agustus 2026 pukul 08.00–09.40 WITA di A12.',
            $pengganti['keterangan_perubahan'],
        );
        $this->assertCount(1, $this->kegiatan(['tanggal' => '2026-08-31']));
    }

    public function test_alasan_perpindahan_hanya_terlihat_oleh_pj_kelas_dan_admin(): void
    {
        $pertemuan = $this->buatJadwal()->pertemuan()->orderBy('nomor_pertemuan')->first();
        $this->pindahkan($pertemuan, '2026-08-26', 'A13', '10:00', '11:40');
        $tanggal = ['tanggal' => '2026-08-26'];
        $pjKelasLain = User::factory()->create();
        PenugasanPj::create([
            'kelas_id' => $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2')->id,
            'mahasiswa_id' => $pjKelasLain->id, 'mulai_pada' => now(), 'aktif' => 1,
        ]);

        $this->masukSebagai(User::ROLE_DOSEN);
        $this->get(self::DOSEN.'?tanggal=2026-08-26')->assertSee('Dipindahkan dari')->assertDontSee('Dosen dinas luar');
        $this->actingAs($pjKelasLain);
        $this->assertStringNotContainsString('Alasan', $this->kegiatan($tanggal)->sole()['keterangan_perubahan']);

        $pj = $this->masukSebagai(User::ROLE_MAHASISWA);
        $penugasan = $this->jadikanPj($pj);
        $this->assertStringEndsWith('di A12. Alasan: Dosen dinas luar', $this->kegiatan($tanggal)->sole()['keterangan_perubahan']);
        $penugasan->update(['aktif' => null, 'berakhir_pada' => now()]);
        $this->assertStringNotContainsString('Alasan', $this->kegiatan($tanggal)->sole()['keterangan_perubahan']);

        $hari = $pertemuan->refresh()->tanggal;
        $this->assertStringContainsString('Dosen dinas luar',
            app(KalenderService::class)->kegiatan($hari, $hari, $this->admin)->sole()['keterangan_perubahan']);
    }

    public function test_hanya_peminjaman_yang_disetujui_atau_selesai_ditampilkan(): void
    {
        foreach (['menunggu', 'disetujui', 'ditolak', 'dibatalkan', 'dialihkan', 'selesai'] as $urutan => $status) {
            $this->pinjam($status, '2026-08-25', sprintf('%02d:00', 7 + $urutan), sprintf('%02d:00', 8 + $urutan));
        }
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->assertSame(['08.00', '12.00'], $this->kegiatan(['tanggal' => '2026-08-25'])->pluck('jam_mulai')->all());
    }

    public function test_identitas_peminjam_hanya_terlihat_oleh_pemohon_dan_admin(): void
    {
        $peminjaman = $this->pinjam('disetujui', '2026-08-25', '08:00', '10:00');
        $peminjaman->pemohon->update(['name' => 'Nama Rahasia']);
        $tanggal = ['tanggal' => '2026-08-25'];

        foreach ([User::ROLE_MAHASISWA => self::MAHASISWA, User::ROLE_DOSEN => self::DOSEN] as $role => $url) {
            $this->masukSebagai($role);
            $kegiatan = $this->kegiatan($tanggal, $url)->sole();
            $this->assertFalse($kegiatan['can_view_borrower']);
            $this->assertArrayNotHasKey('peminjam', $kegiatan);
            $this->assertArrayNotHasKey('keperluan', $kegiatan);
            $this->get($url.'?tanggal=2026-08-25')->assertSee('Peminjaman Ruangan')
                ->assertDontSee('Nama Rahasia')->assertDontSee('Rapat himpunan');
        }

        $this->actingAs($peminjaman->pemohon->refresh());
        $this->get(self::MAHASISWA.'?tanggal=2026-08-25')->assertSee('Nama Rahasia')->assertSee('Rapat himpunan');

        $hari = $peminjaman->tanggal;
        $untukAdmin = app(KalenderService::class)->kegiatan($hari, $hari, $this->admin)->sole();
        $this->assertSame(['Nama Rahasia', 'Rapat himpunan'], [$untukAdmin['peminjam'], $untukAdmin['keperluan']]);
    }

    public function test_filter_ruangan_mata_kuliah_dan_jenis(): void
    {
        $this->buatJadwal();
        $this->buatJadwal(['hari' => 2]);
        $this->jadwalPraktikum();
        $this->pinjam('disetujui', '2026-08-24', '10:00', '11:00', 'A13');
        $this->pindahkan(Pertemuan::whereDate('tanggal', '2026-08-25')->sole(), '2026-08-24', 'A15', '13:00', '14:40');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $jumlah = fn (array $filter) => $this->kegiatan(['tanggal' => '2026-08-24', ...$filter])->count();

        $this->assertSame(4, $jumlah([]));
        $this->assertSame(1, $jumlah(['ruangan_id' => $this->ruangan('A13')->id]));
        $this->assertSame(2, $jumlah(['mata_kuliah_id' => $this->kelas->mata_kuliah_id]));
        $this->assertSame(1, $jumlah(['mata_kuliah_id' => $this->praktikum->id]));
        $this->assertSame(2, $jumlah(['jenis' => 'kuliah']));
        $this->assertSame(1, $jumlah(['jenis' => 'praktikum']));
        $this->assertSame(1, $jumlah(['jenis' => 'perubahan_sementara']));
        $this->assertSame(1, $jumlah(['jenis' => 'peminjaman']));
        $this->assertSame(0, $jumlah(['jenis' => 'praktikum', 'ruangan_id' => $this->ruangan('A12')->id]));
    }

    public function test_mata_kuliah_saya_hanya_berlaku_untuk_pj_aktif(): void
    {
        $this->buatJadwal();
        $this->jadwalPraktikum();
        $kelasLain = $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2');
        $this->buatJadwal(['kelas_id' => $kelasLain->id, 'ruangan_id' => $this->ruangan('A13')->id]);
        $this->pinjam('disetujui', '2026-08-24', '10:00', '11:00');
        $filter = ['tanggal' => '2026-08-24', 'mata_kuliah_saya' => 1];

        $pj = $this->masukSebagai(User::ROLE_MAHASISWA);
        $this->assertCount(4, $this->kegiatan($filter));

        $penugasan = $this->jadikanPj($pj);
        $milikSaya = $this->kegiatan($filter);
        $this->assertSame(['Paralel 1'], $milikSaya->pluck('kelas')->unique()->all());
        $this->assertSame(['kuliah', 'praktikum'], $milikSaya->pluck('jenis')->all());
        $this->assertSame([$pj->name], $milikSaya->pluck('pj')->unique()->all());

        $penugasan->update(['aktif' => null, 'berakhir_pada' => now()]);
        $this->assertCount(4, $this->kegiatan($filter));
        $this->assertNull($this->kegiatan($filter)->first()['pj']);
    }

    public function test_jadwal_terhapus_menyisakan_riwayat_yang_sudah_berlangsung(): void
    {
        $jadwal = $this->buatJadwal();
        $this->pindahWaktu('2026-09-07 08:30');
        $this->deleteJson(self::URL."/{$jadwal->id}")->assertSuccessful();
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $tanggal = $this->kegiatan(['view' => 'bulanan', 'tanggal' => '2026-09-07'])->pluck('tanggal')->all();
        $this->assertSame(['2026-08-31', '2026-09-07'], $tanggal);
    }

    public function test_riwayat_semester_lama_tetap_dapat_dilihat(): void
    {
        $this->buatJadwal();
        $this->semester->update(['aktif' => null]);
        Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'genap', 'aktif' => 1,
            'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-18',
        ]);
        $this->pindahWaktu('2027-02-10 08:00');
        $this->masukSebagai(User::ROLE_DOSEN);

        $this->assertCount(1, $this->kegiatan(['tanggal' => '2026-08-24'], self::DOSEN));
        $this->assertEmpty($this->kegiatan([], self::DOSEN));
    }

    public static function filterTidakSah(): array
    {
        return [
            'tampilan' => ['view', 'tahunan'],
            'tanggal bukan tanggal' => ['tanggal', 'besok'],
            'tanggal mustahil' => ['tanggal', '2026-02-31'],
            'tanggal terlalu jauh' => ['tanggal', '9999-12-31'],
            'ruangan' => ['ruangan_id', '999'],
            'mata kuliah' => ['mata_kuliah_id', 'abc'],
            'jenis' => ['jenis', 'rapat'],
            'mata kuliah saya' => ['mata_kuliah_saya', 'mungkin'],
        ];
    }

    #[DataProvider('filterTidakSah')]
    public function test_filter_tidak_sah_dikembalikan_ke_kalender_awal(string $kolom, string $nilai): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->get(self::MAHASISWA."?$kolom=$nilai")->assertRedirect(self::MAHASISWA)->assertSessionHasErrors($kolom);
        $this->getJson(self::MAHASISWA."?$kolom=$nilai")->assertUnprocessable();
    }

    public function test_jumlah_query_tidak_bertambah_mengikuti_jumlah_kegiatan(): void
    {
        $this->buatJadwal();
        $this->pinjam('disetujui', '2026-08-24', '10:00', '11:00');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $hitung = function (string $tampilan): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->kegiatan(['view' => $tampilan, 'tanggal' => '2026-08-24']);

            return count(DB::getQueryLog());
        };

        $this->assertSame($hitung('harian'), $hitung('bulanan'));
    }

    public function test_akses_kalender_mengikuti_peran(): void
    {
        foreach ([
            [User::ROLE_MAHASISWA, self::DOSEN, 403], [User::ROLE_DOSEN, self::MAHASISWA, 403],
            [User::ROLE_ADMIN, self::MAHASISWA, 403], [User::ROLE_ADMIN, self::DOSEN, 403],
            [User::ROLE_DOSEN, self::DOSEN, 200], [User::ROLE_MAHASISWA, self::MAHASISWA, 200],
        ] as [$role, $url, $status]) {
            $this->masukSebagai($role);
            $this->get($url)->assertStatus($status);
        }
        $this->get(self::DOSEN)->assertDontSee('Pinjam ruangan');

        Auth::logout();
        $this->get(self::MAHASISWA)->assertRedirect('/login');
    }

    public function test_tampilan_mingguan_memakai_satu_ruangan_dan_menandai_hari_tutup(): void
    {
        $this->buatJadwal();
        $this->jadwalPraktikum();
        $this->masukSebagai(User::ROLE_MAHASISWA);
        $minggu = fn (array $filter = []) => $this->get(self::MAHASISWA.'?'.http_build_query([
            'view' => 'mingguan', 'tanggal' => '2026-08-24', ...$filter,
        ]))->assertOk();

        $minggu()->assertSee('24–29 Agustus')->assertSee('Ruangan digunakan untuk perkuliahan mahasiswa magister.')
            ->assertSee('data-kegiatan', false);
        $minggu(['ruangan_id' => $this->ruangan('Laboratorium Big Data')->id])
            ->assertSee('Praktikum Basis Data')->assertDontSee('mahasiswa magister');
        $minggu(['ruangan_id' => $this->ruangan('A13')->id])->assertDontSee('data-kegiatan', false);
    }

    public function test_pindah_tanggal_melewati_hari_minggu_dan_mempertahankan_filter(): void
    {
        $this->masukSebagai(User::ROLE_DOSEN);
        $tautan = fn (array $isian) => e(route('dosen.jadwal.index', $isian));

        $this->get(self::DOSEN.'?tanggal=2026-08-29&jenis=kuliah')
            ->assertSee($tautan(['view' => 'harian', 'tanggal' => '2026-08-31', 'jenis' => 'kuliah']), false)
            ->assertSee($tautan(['view' => 'harian', 'tanggal' => '2026-08-28', 'jenis' => 'kuliah']), false);
        $this->get(self::DOSEN.'?view=bulanan&tanggal=2026-08-30')
            ->assertSee($tautan(['view' => 'harian', 'tanggal' => '2026-08-31']), false)
            ->assertSee($tautan(['view' => 'bulanan', 'tanggal' => '2026-09-01']), false);
    }

    public function test_saringan_mata_kuliah_saya_hanya_ditawarkan_kepada_pj_aktif(): void
    {
        $mahasiswa = $this->masukSebagai(User::ROLE_MAHASISWA);
        $this->get(self::MAHASISWA)->assertDontSee('mata_kuliah_saya');

        $this->jadikanPj($mahasiswa);
        $this->get(self::MAHASISWA)->assertSee('mata_kuliah_saya');
    }

    public function test_kalender_tetap_terbuka_saat_semua_ruangan_nonaktif(): void
    {
        DB::table('ruangan')->update(['is_aktif' => false]);
        $this->masukSebagai(User::ROLE_DOSEN);

        $this->get(self::DOSEN.'?view=mingguan')->assertOk()->assertSee('Belum ada ruangan aktif');
        $this->get(self::DOSEN)->assertOk();
        $this->get(self::DOSEN.'?view=bulanan')->assertOk();
    }
}

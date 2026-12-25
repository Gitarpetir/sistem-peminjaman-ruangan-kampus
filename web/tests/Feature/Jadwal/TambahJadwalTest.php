<?php

namespace Tests\Feature\Jadwal;

use App\Models\JadwalUtama;
use App\Models\LogAktivitas;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class TambahJadwalTest extends JadwalTestCase
{
    public static function aktorTanpaAkses(): array
    {
        return [
            'mahasiswa' => [User::ROLE_MAHASISWA, true, 403],
            'dosen' => [User::ROLE_DOSEN, true, 403],
            'admin nonaktif' => [User::ROLE_ADMIN, false, 401],
        ];
    }

    #[DataProvider('aktorTanpaAkses')]
    public function test_selain_admin_aktif_ditolak(string $role, bool $aktif, int $status): void
    {
        $jadwal = $this->buatJadwal();
        $permintaan = [
            ['GET', self::URL, []],
            ['GET', self::URL.'/tambah', []],
            ['GET', self::URL."/{$jadwal->id}/edit", []],
            ['POST', self::URL, $this->isian(['jam_mulai' => '13:00'])],
            ['PUT', self::URL."/{$jadwal->id}", $this->isian(['jam_mulai' => '13:00'])],
            ['DELETE', self::URL."/{$jadwal->id}", []],
        ];

        foreach ($permintaan as [$metode, $url, $data]) {
            $this->masukSebagai($role, $aktif);
            $this->json($metode, $url, $data)->assertStatus($status);
        }

        $this->assertSame(1, JadwalUtama::count());
        $this->assertSame('08:00:00', $jadwal->fresh()->jam_mulai);
    }

    public function test_pengunjung_diarahkan_untuk_login(): void
    {
        Auth::logout();

        $this->get(self::URL)->assertRedirect('/login');
    }

    public function test_kuliah_dihitung_50_menit_per_sks_dan_membuat_pertemuan_satu_semester(): void
    {
        $jadwal = $this->buatJadwal(['jam_selesai' => '17:00']);

        $this->assertSame('09:40:00', $jadwal->jam_selesai);
        $this->assertSame('2026-08-24', $jadwal->berlaku_mulai->toDateString());
        $this->assertSame('2026-12-18', $jadwal->berlaku_sampai->toDateString());

        $tanggal = $this->tanggalPertemuan($jadwal);
        $this->assertSame(range(1, 17), array_keys($tanggal));
        $this->assertSame('2026-08-24', $tanggal[1]);
        $this->assertSame('2026-12-14', $tanggal[17]);

        $log = LogAktivitas::where('jenis_tindakan', 'jadwal.dibuat')->sole();
        $this->assertSame($this->admin->id, $log->pelaku_id);
        $this->assertSame($this->semester->id, $log->semester_id);
        $this->assertSame($jadwal->ruangan_id, $log->ruangan_id);
    }

    public function test_praktikum_memakai_jam_selesai_manual_dan_mata_kuliah_praktikum(): void
    {
        $data = ['jenis_kegiatan' => 'praktikum', 'jam_mulai' => '16:00'];
        $this->simpan($data)->assertUnprocessable()->assertJsonValidationErrors('jam_selesai');

        $jadwal = $this->buatJadwal([...$data, 'jam_selesai' => '18:00']);

        $this->assertSame($this->praktikum->id, $jadwal->mata_kuliah_id);
        $this->assertSame('18:00:00', $jadwal->jam_selesai);
    }

    public function test_kelas_dengan_beberapa_praktikum_wajib_memilih_salah_satu(): void
    {
        $lain = $this->buatMataKuliah('TI103', 'Praktikum Lanjut', 1, $this->kelas->mataKuliah);
        $data = ['jenis_kegiatan' => 'praktikum', 'jam_mulai' => '16:00', 'jam_selesai' => '18:00'];

        $this->simpan($data)->assertUnprocessable()->assertJsonValidationErrors('mata_kuliah_id');
        $this->assertSame($lain->id, $this->buatJadwal([...$data, 'mata_kuliah_id' => $lain->id])->mata_kuliah_id);
    }

    public function test_praktikum_ditolak_jika_mata_kuliah_tidak_memilikinya(): void
    {
        $kelas = $this->buatKelas($this->buatMataKuliah('TI200', 'Statistika', 3), 'Reguler');

        $this->simpan(['kelas_id' => $kelas->id, 'jenis_kegiatan' => 'praktikum', 'jam_selesai' => '10:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('jenis_kegiatan');
    }

    public static function waktuTidakSah(): array
    {
        return [
            'minggu' => [['hari' => 7], 'hari'],
            'ruang kelas pada sabtu' => [['hari' => 6], 'hari'],
            'sebelum jam buka' => [['jam_mulai' => '05:59'], 'jam_mulai'],
            'melewati jam tutup' => [['jam_mulai' => '16:21'], 'jam_mulai'],
            'melewati tengah malam' => [['jam_mulai' => '23:30'], 'jam_mulai'],
            'format jam salah' => [['jam_mulai' => 'pukul 8'], 'jam_mulai'],
            'selesai sebelum mulai' => [['jenis_kegiatan' => 'praktikum', 'jam_mulai' => '10:00', 'jam_selesai' => '09:00'], 'jam_mulai'],
            'selesai sama dengan mulai' => [['jenis_kegiatan' => 'praktikum', 'jam_mulai' => '10:00', 'jam_selesai' => '10:00'], 'jam_mulai'],
        ];
    }

    #[DataProvider('waktuTidakSah')]
    public function test_waktu_di_luar_aturan_ditolak(array $ubahan, string $kolom): void
    {
        $this->simpan($ubahan)->assertUnprocessable()->assertJsonValidationErrors($kolom);
        $this->assertSame(0, JadwalUtama::count());
    }

    public function test_batas_jam_operasional_dan_laboratorium_pada_sabtu_diterima(): void
    {
        $this->simpan(['jam_mulai' => '06:00'])->assertCreated();
        $this->simpan(['jam_mulai' => '16:20'])->assertCreated();
        $this->simpan(['hari' => 6, 'ruangan_id' => $this->ruangan('Laboratorium Big Data')->id])->assertCreated();
    }

    public function test_ruangan_nonaktif_ditolak(): void
    {
        $this->ruangan('A12')->update(['is_aktif' => false]);

        $this->simpan()->assertUnprocessable()->assertJsonValidationErrors('ruangan_id');
    }

    public function test_bentrok_dengan_jadwal_lain_ditolak_dan_tidak_menyimpan_apa_pun(): void
    {
        $this->buatJadwal();
        $kelasLain = $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2');

        $respons = $this->simpan(['kelas_id' => $kelasLain->id, 'jam_mulai' => '09:30'])->assertConflict();

        $respons->assertJsonCount(17, 'bentrok')->assertJsonPath('bentrok.0', [
            'tanggal' => '2026-08-24', 'ruangan' => 'A12', 'jam_mulai' => '08:00', 'jam_selesai' => '09:40',
            'jenis' => 'kuliah', 'keterangan' => 'Basis Data (Paralel 1)', 'penyebab' => 'ruangan',
        ]);
        $this->assertSame(1, JadwalUtama::withTrashed()->count());
        $this->assertSame(17, Pertemuan::count());
        $this->assertSame(1, LogAktivitas::count());

        $this->simpan(['kelas_id' => $kelasLain->id, 'jam_mulai' => '09:40'])->assertCreated();
        $this->simpan(['kelas_id' => $this->buatKelas($this->kelas->mataKuliah, 'Paralel 3')->id, 'jam_mulai' => '09:30', 'ruangan_id' => $this->ruangan('A13')->id])->assertCreated();
    }

    public function test_kelas_yang_sama_tidak_dapat_memiliki_dua_jadwal_pada_jam_yang_sama(): void
    {
        $this->buatJadwal();
        $praktikum = [
            'jenis_kegiatan' => 'praktikum', 'jam_selesai' => '11:00',
            'ruangan_id' => $this->ruangan('Laboratorium Big Data')->id,
        ];

        $this->simpan([...$praktikum, 'jam_mulai' => '09:00'])->assertConflict()
            ->assertJsonCount(17, 'bentrok')
            ->assertJsonPath('bentrok.0.ruangan', 'A12')
            ->assertJsonPath('bentrok.0.penyebab', 'kelas');
        $this->simpan([...$praktikum, 'jam_mulai' => '09:40'])->assertCreated();
        $this->simpan([...$praktikum, 'jam_mulai' => '09:00', 'hari' => 2])->assertCreated();
    }

    public function test_hanya_peminjaman_disetujui_yang_mengunci_waktu(): void
    {
        foreach (['menunggu', 'ditolak', 'dibatalkan', 'dialihkan'] as $status) {
            $this->pinjam($status, '2026-09-07', '08:30:00', '09:30:00');
        }
        $this->pinjam('disetujui', '2026-09-08', '08:30:00', '09:30:00');
        $this->buatJadwal();

        $this->simpan(['hari' => 2])->assertConflict()
            ->assertJsonCount(1, 'bentrok')
            ->assertJsonPath('bentrok.0.tanggal', '2026-09-08')
            ->assertJsonPath('bentrok.0.keterangan', 'Peminjaman Ruangan')
            ->assertDontSee('Rapat himpunan');
    }

    public function test_jadwal_di_tengah_semester_hanya_membuat_pertemuan_yang_belum_dimulai(): void
    {
        $this->pindahWaktu('2026-10-12 08:00');
        $jadwal = $this->buatJadwal();
        $this->assertSame('2026-10-19', $this->tanggalPertemuan($jadwal)[1]);

        $siang = $this->buatJadwal(['jam_mulai' => '13:00']);
        $this->assertSame('2026-10-12', $this->tanggalPertemuan($siang)[1]);
        $this->assertSame('2026-10-12', $siang->berlaku_mulai->toDateString());
    }

    public function test_semester_yang_sudah_selesai_ditolak(): void
    {
        $this->pindahWaktu('2026-12-19 08:00');

        $this->simpan()->assertUnprocessable()->assertJsonValidationErrors('hari');
        $this->assertSame(0, JadwalUtama::count());
    }

    public function test_jadwal_dibatalkan_jika_log_gagal(): void
    {
        LogAktivitas::creating(fn () => throw new RuntimeException('Log gagal'));

        $this->simpan()->assertServerError();
        $this->assertSame(0, JadwalUtama::withTrashed()->count());
        $this->assertSame(0, Pertemuan::count());
    }
}

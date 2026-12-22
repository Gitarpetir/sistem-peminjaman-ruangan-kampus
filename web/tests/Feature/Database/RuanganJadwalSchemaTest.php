<?php

namespace Tests\Feature\Database;

use App\Models\Fasilitas;
use App\Models\JadwalUtama;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\PengajuanJadwalPermanen;
use App\Models\PerpindahanPertemuan;
use App\Models\Pertemuan;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuanganJadwalSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function ruangan(string $nama = 'A12', ?string $kode = 'A12', string $jenis = 'kelas'): Ruangan
    {
        return Ruangan::create([
            'kode' => $kode,
            'nama' => $nama,
            'jenis' => $jenis,
            'kapasitas' => 40,
        ]);
    }

    private function kelas(string $kodeMk = 'STI1105'): Kelas
    {
        $semester = Semester::firstOrCreate(
            ['tahun_akademik' => '2026/2027', 'jenis' => 'ganjil'],
            ['tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18']
        );
        $mk = MataKuliah::create([
            'kode' => $kodeMk, 'nama' => 'MK '.$kodeMk, 'sks' => 2,
            'jenis' => 'teori', 'kategori' => 'wajib',
        ]);

        return Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Reguler']);
    }

    private function jadwal(Kelas $kelas, Ruangan $ruangan, array $extra = []): JadwalUtama
    {
        return JadwalUtama::create(array_merge([
            'kelas_id' => $kelas->id,
            'mata_kuliah_id' => $kelas->mata_kuliah_id,
            'jenis_kegiatan' => 'kuliah',
            'ruangan_id' => $ruangan->id,
            'hari' => 1,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:40:00',
            'berlaku_mulai' => '2026-08-24',
            'berlaku_sampai' => '2026-12-18',
            'dibuat_oleh' => User::factory()->create(['role' => User::ROLE_ADMIN])->id,
        ], $extra));
    }

    private function pertemuan(JadwalUtama $jadwal, int $nomor = 1, string $tanggal = '2026-08-24', ?JadwalUtama $induk = null): Pertemuan
    {
        return Pertemuan::create([
            'jadwal_induk_id' => ($induk ?? $jadwal)->id,
            'jadwal_id' => $jadwal->id,
            'nomor_pertemuan' => $nomor,
            'tanggal_asli' => $tanggal,
            'tanggal' => $tanggal,
            'ruangan_id' => $jadwal->ruangan_id,
            'jam_mulai' => $jadwal->jam_mulai,
            'jam_selesai' => $jadwal->jam_selesai,
        ]);
    }

    public function test_kode_dan_nama_ruangan_harus_unik_tetapi_kode_boleh_kosong(): void
    {
        $this->ruangan('A12', 'A12');
        $this->ruangan('Lab Komputer 1', null, 'laboratorium');
        $this->ruangan('Lab Komputer 2', null, 'laboratorium');

        $this->assertThrows(fn () => $this->ruangan('A99', 'A12'), QueryException::class);
        $this->assertThrows(fn () => $this->ruangan('A12', 'A98'), QueryException::class);
    }

    public function test_fasilitas_terhubung_ke_ruangan_tanpa_pasangan_ganda(): void
    {
        $ruangan = $this->ruangan();
        $tv = Fasilitas::create(['nama' => 'TV']);
        $ac = Fasilitas::create(['nama' => 'AC']);

        $ruangan->fasilitas()->attach([$tv->id, $ac->id]);

        $this->assertCount(2, $ruangan->fresh()->fasilitas);
        $this->assertTrue($tv->ruangan->first()->is($ruangan));
        $this->assertThrows(fn () => $ruangan->fasilitas()->attach($tv->id), QueryException::class);
    }

    public function test_ruangan_yang_memiliki_jadwal_tidak_dapat_terhapus(): void
    {
        $ruangan = $this->ruangan();
        $this->jadwal($this->kelas(), $ruangan);

        $this->assertThrows(fn () => $ruangan->delete(), QueryException::class);
    }

    public function test_kuliah_dan_praktikum_berpasangan_memakai_kelas_yang_sama(): void
    {
        $ruangan = $this->ruangan();
        $kelas = $this->kelas('STI1105');
        $praktikum = MataKuliah::create([
            'kode' => 'STI1206', 'nama' => 'Praktikum', 'sks' => 1, 'jenis' => 'praktikum',
            'kategori' => 'wajib', 'teori_id' => $kelas->mata_kuliah_id,
        ]);

        $kuliah = $this->jadwal($kelas, $ruangan);
        $prak = $this->jadwal($kelas, $ruangan, [
            'mata_kuliah_id' => $praktikum->id,
            'jenis_kegiatan' => 'praktikum',
            'hari' => 3,
        ]);

        $this->assertSame($kuliah->kelas_id, $prak->kelas_id);
        $this->assertTrue($prak->mataKuliah->teori->is($kuliah->mataKuliah));
        $this->assertSame(2, JadwalUtama::where('kelas_id', $kelas->id)->count());
    }

    public function test_identitas_pertemuan_bertahan_saat_jadwal_berubah_permanen(): void
    {
        $a12 = $this->ruangan('A12', 'A12');
        $a13 = $this->ruangan('A13', 'A13');
        $lama = $this->jadwal($this->kelas(), $a12);
        $pertemuan = $this->pertemuan($lama, 5, '2026-09-21');

        $baru = $this->jadwal($lama->kelas, $a13, ['menggantikan_id' => $lama->id, 'berlaku_mulai' => '2026-09-21']);
        $pertemuan->update(['jadwal_id' => $baru->id, 'ruangan_id' => $a13->id]);

        $baca = $pertemuan->fresh();
        $this->assertSame(5, $baca->nomor_pertemuan);
        $this->assertTrue($baca->jadwalInduk->is($lama));
        $this->assertTrue($baca->jadwal->is($baru));
        $this->assertTrue($baru->menggantikan->is($lama));
        $this->assertSame(1, Pertemuan::count());
    }

    public function test_nomor_pertemuan_tidak_boleh_ganda_dalam_satu_rangkaian_jadwal(): void
    {
        $jadwal = $this->jadwal($this->kelas(), $this->ruangan());
        $this->pertemuan($jadwal, 1, '2026-08-24');

        $this->assertThrows(fn () => $this->pertemuan($jadwal, 1, '2026-08-31'), QueryException::class);
    }

    public function test_tanggal_asli_tidak_boleh_ganda_pada_jadwal_yang_sama(): void
    {
        $jadwal = $this->jadwal($this->kelas(), $this->ruangan());
        $this->pertemuan($jadwal, 1, '2026-08-24');

        $this->assertThrows(fn () => $this->pertemuan($jadwal, 2, '2026-08-24'), QueryException::class);
    }

    public function test_perpindahan_sementara_tidak_mengubah_identitas_pertemuan(): void
    {
        $a12 = $this->ruangan('A12', 'A12');
        $a13 = $this->ruangan('A13', 'A13');
        $jadwal = $this->jadwal($this->kelas(), $a12);
        $pertemuan = $this->pertemuan($jadwal, 3, '2026-09-07');
        $pj = User::factory()->create();

        $perpindahan = PerpindahanPertemuan::create([
            'pertemuan_id' => $pertemuan->id,
            'diubah_oleh' => $pj->id,
            'tanggal_asal' => '2026-09-07',
            'ruangan_asal_id' => $a12->id,
            'jam_mulai_asal' => '08:00:00',
            'jam_selesai_asal' => '09:40:00',
            'tanggal_baru' => '2026-09-08',
            'ruangan_baru_id' => $a13->id,
            'jam_mulai_baru' => '10:00:00',
            'jam_selesai_baru' => '11:40:00',
            'alasan' => 'Ruangan dipakai kegiatan lain',
        ]);
        $pertemuan->update([
            'tanggal' => '2026-09-08',
            'ruangan_id' => $a13->id,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:40:00',
            'dipindahkan' => true,
        ]);

        $baca = $pertemuan->fresh();
        $this->assertSame($pertemuan->id, $baca->id);
        $this->assertSame(3, $baca->nomor_pertemuan);
        $this->assertSame($jadwal->id, $baca->jadwal_induk_id);
        $this->assertTrue($baca->dipindahkan);
        $this->assertSame('berlaku', $perpindahan->fresh()->status);
        $this->assertTrue($perpindahan->ruanganAsal->is($a12));
        $this->assertTrue($perpindahan->ruanganBaru->is($a13));
        $this->assertCount(1, $baca->perpindahan);
    }

    public function test_jadwal_yang_dihapus_tetap_tersimpan_sebagai_riwayat(): void
    {
        $jadwal = $this->jadwal($this->kelas(), $this->ruangan());
        $pertemuan = $this->pertemuan($jadwal);

        $jadwal->delete();

        $this->assertSame(0, JadwalUtama::count());
        $this->assertSame(1, JadwalUtama::withTrashed()->count());
        $this->assertTrue($pertemuan->fresh()->jadwal->is($jadwal));
        $this->assertThrows(fn () => $jadwal->forceDelete(), QueryException::class);
    }

    public function test_pengajuan_perubahan_permanen_berstatus_menunggu_dan_terhubung_ke_jadwal(): void
    {
        $a12 = $this->ruangan('A12', 'A12');
        $a13 = $this->ruangan('A13', 'A13');
        $lama = $this->jadwal($this->kelas(), $a12);

        $pengajuan = PengajuanJadwalPermanen::create([
            'jadwal_id' => $lama->id,
            'diajukan_oleh' => User::factory()->create()->id,
            'ruangan_baru_id' => $a13->id,
            'hari_baru' => 2,
            'jam_mulai_baru' => '10:00:00',
            'jam_selesai_baru' => '11:40:00',
            'tanggal_efektif' => '2026-10-05',
            'alasan' => 'Bentrok dengan kegiatan prodi',
        ]);

        $this->assertSame('menunggu', $pengajuan->fresh()->status);
        $this->assertTrue($pengajuan->jadwal->is($lama));
        $this->assertTrue($pengajuan->ruanganBaru->is($a13));

        $baru = $this->jadwal($lama->kelas, $a13, ['menggantikan_id' => $lama->id, 'hari' => 2]);
        $pengajuan->update(['status' => 'disetujui', 'jadwal_baru_id' => $baru->id]);

        $this->assertTrue($pengajuan->fresh()->jadwalBaru->is($baru));
    }
}

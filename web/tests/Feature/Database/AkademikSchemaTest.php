<?php

namespace Tests\Feature\Database;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkademikSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function semester(string $tahun = '2026/2027', string $jenis = 'ganjil', ?int $aktif = null): Semester
    {
        return Semester::create([
            'tahun_akademik' => $tahun,
            'jenis' => $jenis,
            'tanggal_mulai' => '2026-08-24',
            'tanggal_selesai' => '2026-12-18',
            'aktif' => $aktif,
        ]);
    }

    private function mataKuliah(string $kode = 'STI1105', string $jenis = 'teori', ?int $teoriId = null): MataKuliah
    {
        return MataKuliah::create([
            'kode' => $kode,
            'nama' => 'Mata Kuliah '.$kode,
            'sks' => 3,
            'jenis' => $jenis,
            'kategori' => 'wajib',
            'semester_kurikulum' => 1,
            'teori_id' => $teoriId,
        ]);
    }

    private function kelas(Semester $s, MataKuliah $mk, string $nama = 'Reguler'): Kelas
    {
        return Kelas::create(['semester_id' => $s->id, 'mata_kuliah_id' => $mk->id, 'nama' => $nama]);
    }

    private function penugasan(Kelas $kelas, User $mhs, ?int $aktif = 1, array $extra = []): PenugasanPj
    {
        return PenugasanPj::create(array_merge([
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => $mhs->id,
            'mulai_pada' => now(),
            'aktif' => $aktif,
        ], $extra));
    }

    public function test_hanya_satu_semester_yang_boleh_aktif(): void
    {
        $this->semester('2026/2027', 'ganjil', 1);
        $this->semester('2025/2026', 'genap', null);
        $this->semester('2025/2026', 'ganjil', null);

        $this->assertThrows(
            fn () => $this->semester('2026/2027', 'genap', 1),
            QueryException::class
        );
    }

    public function test_kode_mata_kuliah_harus_unik(): void
    {
        $this->mataKuliah('STI1105');

        $this->assertThrows(fn () => $this->mataKuliah('STI1105'), QueryException::class);
    }

    public function test_praktikum_terhubung_ke_teori(): void
    {
        $teori = $this->mataKuliah('STI1105');
        $praktikum = $this->mataKuliah('STI1206', 'praktikum', $teori->id);

        $this->assertTrue($praktikum->teori->is($teori));
        $this->assertTrue($teori->praktikum->first()->is($praktikum));
    }

    public function test_nama_paralel_tidak_boleh_ganda_pada_mata_kuliah_dan_semester_yang_sama(): void
    {
        $s = $this->semester();
        $mk = $this->mataKuliah();
        $this->kelas($s, $mk, 'Paralel 1');
        $this->kelas($s, $mk, 'Paralel 2');

        $this->assertThrows(fn () => $this->kelas($s, $mk, 'Paralel 1'), QueryException::class);
    }

    public function test_satu_mahasiswa_dapat_menjadi_pj_beberapa_kelas(): void
    {
        $s = $this->semester();
        $mhs = User::factory()->create();
        $k1 = $this->kelas($s, $this->mataKuliah('STI1105'));
        $k2 = $this->kelas($s, $this->mataKuliah('STI1106'));

        $this->penugasan($k1, $mhs);
        $this->penugasan($k2, $mhs);

        $this->assertCount(2, $mhs->penugasanPjAktif);
    }

    public function test_dua_pj_aktif_pada_kelas_yang_sama_ditolak(): void
    {
        $kelas = $this->kelas($this->semester(), $this->mataKuliah());
        $this->penugasan($kelas, User::factory()->create());

        $this->assertThrows(
            fn () => $this->penugasan($kelas, User::factory()->create()),
            QueryException::class
        );
    }

    public function test_kelas_paralel_berbeda_dapat_memiliki_pj_masing_masing(): void
    {
        $s = $this->semester();
        $mk = $this->mataKuliah();
        $a = $this->kelas($s, $mk, 'Paralel 1');
        $b = $this->kelas($s, $mk, 'Paralel 2');

        $this->penugasan($a, User::factory()->create());
        $this->penugasan($b, User::factory()->create());

        $this->assertNotNull($a->penugasanAktif);
        $this->assertNotNull($b->penugasanAktif);
        $this->assertFalse($a->penugasanAktif->is($b->penugasanAktif));
    }

    public function test_riwayat_penugasan_tersimpan_setelah_berakhir(): void
    {
        $kelas = $this->kelas($this->semester(), $this->mataKuliah());
        $lama = $this->penugasan($kelas, User::factory()->create());

        $lama->update([
            'aktif' => null,
            'berakhir_pada' => now(),
            'alasan_berakhir' => 'mundur',
        ]);
        $baru = $this->penugasan($kelas, User::factory()->create());

        $this->assertCount(2, $kelas->penugasanPj);
        $this->assertTrue($kelas->penugasanAktif->is($baru));
        $this->assertSame('mundur', $lama->fresh()->alasan_berakhir);
    }

    public function test_satu_pengajuan_hanya_menghasilkan_satu_penugasan(): void
    {
        $kelas = $this->kelas($this->semester(), $this->mataKuliah());
        $mhs = User::factory()->create();
        $pengajuan = PengajuanPj::create([
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => $mhs->id,
            'status' => 'disetujui',
        ]);

        $this->penugasan($kelas, $mhs, null, ['pengajuan_id' => $pengajuan->id]);

        $this->assertThrows(
            fn () => $this->penugasan($kelas, $mhs, null, ['pengajuan_id' => $pengajuan->id]),
            QueryException::class
        );
    }

    public function test_pengajuan_baru_berstatus_menunggu(): void
    {
        $kelas = $this->kelas($this->semester(), $this->mataKuliah());
        $pengajuan = PengajuanPj::create([
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => User::factory()->create()->id,
        ]);

        $this->assertSame('menunggu', $pengajuan->fresh()->status);
    }

    public function test_kelas_dengan_riwayat_tidak_bisa_terhapus(): void
    {
        $s = $this->semester();
        $kelas = $this->kelas($s, $this->mataKuliah());
        $this->penugasan($kelas, User::factory()->create());

        $this->assertThrows(fn () => $kelas->delete(), QueryException::class);
        $this->assertThrows(fn () => $s->delete(), QueryException::class);
    }
}

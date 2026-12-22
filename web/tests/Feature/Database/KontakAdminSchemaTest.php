<?php

namespace Tests\Feature\Database;

use App\Models\Kelas;
use App\Models\KontakAdmin;
use App\Models\MataKuliah;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KontakAdminSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_laporan_baru_berstatus_baru_dan_boleh_tanpa_penugasan(): void
    {
        $laporan = KontakAdmin::create([
            'pelapor_id' => User::factory()->create()->id,
            'pesan' => 'Mohon periksa data akun saya.',
        ]);

        $baca = $laporan->fresh();
        $this->assertSame('baru', $baca->status);
        $this->assertNull($baca->penugasan_id);
    }

    public function test_laporan_penugasan_keliru_terhubung_ke_penugasan_dan_penangan(): void
    {
        $semester = Semester::create([
            'tahun_akademik' => '2026/2027',
            'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24',
            'tanggal_selesai' => '2026-12-18',
        ]);
        $mk = MataKuliah::create([
            'kode' => 'STI1105', 'nama' => 'Uji', 'sks' => 3,
            'jenis' => 'teori', 'kategori' => 'wajib',
        ]);
        $kelas = Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Reguler']);
        $mhs = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $penugasan = PenugasanPj::create([
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => $mhs->id,
            'mulai_pada' => now(),
            'aktif' => 1,
        ]);

        $laporan = KontakAdmin::create([
            'pelapor_id' => $mhs->id,
            'penugasan_id' => $penugasan->id,
            'pesan' => 'Saya tidak ditugaskan sebagai PJ.',
            'status' => 'ditangani',
            'ditangani_oleh' => $admin->id,
            'ditangani_pada' => now(),
        ]);

        $this->assertTrue($laporan->pelapor->is($mhs));
        $this->assertTrue($laporan->penugasan->is($penugasan));
        $this->assertTrue($laporan->penangan->is($admin));
        $this->assertThrows(fn () => $penugasan->delete(), QueryException::class);
    }
}

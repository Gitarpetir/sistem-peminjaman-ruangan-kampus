<?php

namespace Tests\Feature\Database;

use App\Models\LogAktivitas;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class LogAktivitasSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function catat(array $extra = []): LogAktivitas
    {
        $user = User::factory()->create();

        return LogAktivitas::create(array_merge([
            'pelaku_id' => $user->id,
            'jenis_tindakan' => 'pj.dicabut',
            'subjek_type' => User::class,
            'subjek_id' => $user->id,
        ], $extra));
    }

    public function test_log_tersimpan_beserta_waktu_dan_data_tambahan(): void
    {
        $log = $this->catat([
            'status_sebelum' => 'aktif',
            'status_sesudah' => 'dicabut',
            'alasan' => 'Penugasan keliru',
            'data' => ['kelas_id' => 7, 'catatan' => 'uji'],
        ]);

        $baca = $log->fresh();
        $this->assertNotNull($baca->created_at);
        $this->assertSame(['kelas_id' => 7, 'catatan' => 'uji'], $baca->data);
        $this->assertSame('dicabut', $baca->status_sesudah);
    }

    public function test_tindakan_sistem_boleh_tanpa_pelaku(): void
    {
        $user = User::factory()->create();
        $log = LogAktivitas::create([
            'jenis_tindakan' => 'peminjaman.selesai',
            'subjek_type' => User::class,
            'subjek_id' => $user->id,
        ]);

        $this->assertNull($log->fresh()->pelaku_id);
    }

    public function test_relasi_pelaku_dan_subjek_dapat_dipakai(): void
    {
        $log = $this->catat();

        $this->assertTrue($log->pelaku->is($log->subjek));
    }

    public function test_log_tidak_dapat_diubah(): void
    {
        $log = $this->catat();

        $this->assertThrows(fn () => $log->update(['alasan' => 'diubah']), LogicException::class);
    }

    public function test_log_tidak_dapat_dihapus(): void
    {
        $log = $this->catat();

        $this->assertThrows(fn () => $log->delete(), LogicException::class);
        $this->assertDatabaseCount('log_aktivitas', 1);
    }

    public function test_pengguna_yang_memiliki_log_tidak_dapat_terhapus(): void
    {
        $log = $this->catat();

        $this->assertThrows(fn () => $log->pelaku->delete(), QueryException::class);
    }

    public function test_log_dapat_dikaitkan_ke_semester(): void
    {
        $semester = Semester::create([
            'tahun_akademik' => '2026/2027',
            'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24',
            'tanggal_selesai' => '2026-12-18',
        ]);
        $log = $this->catat(['semester_id' => $semester->id]);

        $this->assertTrue($log->semester->is($semester));
    }
}

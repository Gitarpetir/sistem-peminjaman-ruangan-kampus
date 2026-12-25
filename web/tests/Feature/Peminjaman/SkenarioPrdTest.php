<?php

namespace Tests\Feature\Peminjaman;

use App\Models\Peminjaman;
use App\Models\PenugasanPj;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Jadwal\JadwalTestCase;

class SkenarioPrdTest extends JadwalTestCase
{
    private function ajukan(string $ruangan, string $tanggal, string $mulai, string $selesai): TestResponse
    {
        return $this->post('/mahasiswa/peminjaman', [
            'ruangan_id' => $this->ruangan($ruangan)->id, 'tanggal' => $tanggal,
            'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'keperluan' => 'Belajar kelompok',
        ]);
    }

    public static function permintaan(): array
    {
        return [
            'waktu sama persis' => ['A12', '08:00', '09:40', false],
            'beririsan sepuluh menit' => ['A12', '09:30', '10:30', false],
            'di dalam jam kuliah' => ['A12', '08:15', '09:00', false],
            'mencakup seluruh jam kuliah' => ['A12', '07:30', '10:30', false],
            'mulai saat kelas selesai' => ['A12', '09:40', '11:00', true],
            'ruangan berbeda' => ['A13', '08:00', '09:40', true],
        ];
    }

    #[DataProvider('permintaan')]
    public function test_pengajuan_di_sekitar_jam_kuliah(string $ruangan, string $mulai, string $selesai, bool $diterima): void
    {
        $this->buatJadwal();
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $respons = $this->ajukan($ruangan, '2026-08-24', $mulai, $selesai);

        $diterima ? $respons->assertSessionHasNoErrors() : $respons->assertSessionHasErrors('ruangan_id');
        $this->assertDatabaseCount('peminjaman', $diterima ? 1 : 0);
    }

    public function test_kelas_yang_pindah_hanya_membebaskan_senin_pertama(): void
    {
        $pertemuan = $this->buatJadwal()->pertemuan()->orderBy('tanggal')->first();
        $pj = User::factory()->create();
        PenugasanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $pj->id, 'mulai_pada' => now(), 'aktif' => 1]);

        $this->actingAs($pj)->patch("/mahasiswa/pertemuan/{$pertemuan->id}/pindah", [
            'ruangan_id' => $this->ruangan('A13')->id, 'tanggal' => '2026-08-24', 'jam_mulai' => '08:00', 'alasan' => 'Proyektor rusak',
        ])->assertSessionHas('success');

        $this->masukSebagai(User::ROLE_MAHASISWA);
        $this->ajukan('A13', '2026-08-24', '08:00', '09:40')->assertSessionHasErrors('ruangan_id');
        $this->ajukan('A12', '2026-08-31', '08:00', '09:40')->assertSessionHasErrors('ruangan_id');
        $this->ajukan('A12', '2026-08-24', '08:00', '09:40')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('peminjaman', 1);
    }

    public function test_durasi_nol_ditolak(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->ajukan('A13', '2026-08-24', '10:00', '10:00')->assertSessionHasErrors('jam_selesai');
        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_target_demo_pertama(): void
    {
        $pertama = $this->pinjam('menunggu', '2026-08-25', '13:00:00', '15:00:00', 'A14');
        $kedua = $this->pinjam('menunggu', '2026-08-25', '13:00:00', '15:00:00', 'A14');
        $setujui = fn (Peminjaman $peminjaman) => $this->from('/admin/peminjaman')->patch("/admin/peminjaman/{$peminjaman->id}/setujui");

        $setujui($pertama)->assertSessionHas('success');
        $this->actingAs(User::factory()->admin()->create());
        $setujui($kedua)->assertSessionHas('error');

        $this->assertSame(['disetujui', 'menunggu'], [$pertama->fresh()->status, $kedua->fresh()->status]);
        $this->assertSame([1, 0], [$pertama->pemohon->notifications()->count(), $kedua->pemohon->notifications()->count()]);
        $this->actingAs($kedua->pemohon)->get('/mahasiswa/jadwal?view=harian&tanggal=2026-08-25')
            ->assertSee('Peminjaman Ruangan')->assertDontSee($pertama->pemohon->name);
    }
}

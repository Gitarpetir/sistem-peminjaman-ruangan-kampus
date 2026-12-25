<?php

namespace Tests\Feature\Jadwal;

use App\Models\Peminjaman;
use App\Models\PenugasanPj;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;

class DashboardMahasiswaTest extends JadwalTestCase
{
    private const HALAMAN = '/mahasiswa';

    private function dashboard(): TestResponse
    {
        return $this->get(self::HALAMAN)->assertOk()->assertViewIs('mahasiswa.dashboard');
    }

    private function pinjamAtasNama(User $mahasiswa, string $status, string $tanggal, string $mulai, string $selesai, string $ruangan = 'A12'): Peminjaman
    {
        $peminjaman = $this->pinjam($status, $tanggal, $mulai, $selesai, $ruangan);
        $peminjaman->update(['pemohon_id' => $mahasiswa->id]);

        return $peminjaman;
    }

    private function jadikanPj(User $mahasiswa): void
    {
        PenugasanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $mahasiswa->id, 'mulai_pada' => now(), 'aktif' => 1]);
    }

    public function test_beranda_kosong_menampilkan_denah_semua_ruangan(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $respons = $this->dashboard()
            ->assertViewHas('kelasBerikutnya', null)
            ->assertViewHas('akhirSemester', '2026-12-18')
            ->assertSee('Belum ada peminjaman');

        $this->assertCount(8, $respons->viewData('denah'));
    }

    public function test_peminjaman_terbaru_hanya_milik_sendiri(): void
    {
        $saya = User::factory()->create();
        foreach (['menunggu', 'disetujui', 'ditolak', 'dibatalkan'] as $urutan => $status) {
            $this->pinjamAtasNama($saya, $status, '2026-08-2'.($urutan + 4), '08:00', '10:00');
        }
        $this->pinjam('menunggu', '2026-08-25', '13:00', '14:00', 'A15')->update(['keperluan' => 'Milik orang lain']);
        $this->actingAs($saya);

        $respons = $this->dashboard()->assertSee('Kamis, 08.00–10.00 di A12')->assertDontSee('Milik orang lain');

        $this->assertSame(['dibatalkan', 'ditolak', 'disetujui'], $respons->viewData('pengajuanTerbaru')->pluck('status')->all());
    }

    public function test_kelas_berikutnya_mengikuti_kelas_yang_dipegang_pj(): void
    {
        $this->buatJadwal();
        $saya = User::factory()->create();
        $this->pinjamAtasNama($saya, 'disetujui', '2026-08-24', '06:00', '07:00');
        $this->actingAs($saya);
        $this->pindahWaktu('2026-08-24 06:45');
        $this->dashboard()->assertViewHas('kelasBerikutnya', null);

        $this->jadikanPj($saya);

        foreach ([
            '2026-08-23 10:00' => ['2026-08-24', 'Besok'],
            '2026-08-24 06:45' => ['2026-08-24', '1 jam 15 menit lagi'],
            '2026-08-24 07:59' => ['2026-08-24', '1 menit lagi'],
            '2026-08-24 08:00' => ['2026-08-31', 'Senin, 31 Agustus'],
        ] as $waktu => [$tanggal, $mulaiDalam]) {
            $this->pindahWaktu($waktu);
            $kelas = $this->dashboard()->viewData('kelasBerikutnya');
            $this->assertSame([$tanggal, $mulaiDalam], [$kelas['tanggal'], $kelas['mulai_dalam']], $waktu);
        }

        $this->dashboard()->assertSee(e(route('mahasiswa.jadwal.index', ['tanggal' => '2026-08-31', 'mata_kuliah_saya' => 1])), false);
    }

    public function test_mahasiswa_diarahkan_ke_dashboard_dan_peran_lain_ditolak(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);
        $this->get('/')->assertRedirect(self::HALAMAN);

        foreach ([[User::ROLE_DOSEN, true, 403], [User::ROLE_ADMIN, true, 403], [User::ROLE_MAHASISWA, false, 401]] as [$role, $aktif, $status]) {
            $this->masukSebagai($role, $aktif);
            $this->getJson(self::HALAMAN)->assertStatus($status);
        }
        Auth::logout();
        $this->get(self::HALAMAN)->assertRedirect('/login');
    }
}

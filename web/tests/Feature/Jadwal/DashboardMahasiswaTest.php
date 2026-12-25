<?php

namespace Tests\Feature\Jadwal;

use App\Models\Peminjaman;
use App\Models\PenugasanPj;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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

    private function beriNotifikasi(User $mahasiswa, string $pesan, bool $dibaca = false): void
    {
        $mahasiswa->notifications()->create([
            'id' => Str::uuid(), 'type' => 'uji', 'data' => ['pesan' => $pesan], 'read_at' => $dibaca ? now() : null,
        ]);
    }

    public function test_dashboard_kosong_tetap_dapat_dibuka(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->dashboard()
            ->assertViewHas('stats', ['total_ruangan' => 8, 'menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0])
            ->assertViewHas('unreadCount', 0)
            ->assertSee('Belum ada jadwal tercatat hari ini')
            ->assertSee('Belum ada pengajuan peminjaman');
    }

    public function test_statistik_dan_pengajuan_hanya_milik_sendiri(): void
    {
        $this->ruangan('A16')->update(['is_aktif' => false]);
        $saya = User::factory()->create();
        foreach (['menunggu', 'menunggu', 'disetujui', 'ditolak', 'dibatalkan', 'selesai'] as $urutan => $status) {
            $this->pinjamAtasNama($saya, $status, '2026-08-2'.($urutan + 4), '08:00', '10:00');
        }
        $this->pinjam('menunggu', '2026-08-25', '13:00', '14:00', 'A15');
        $this->actingAs($saya);

        $respons = $this->dashboard()
            ->assertViewHas('stats', ['total_ruangan' => 7, 'menunggu' => 2, 'disetujui' => 1, 'ditolak' => 1])
            ->assertDontSee('A15');
        $terbaru = $respons->viewData('pengajuanTerbaru');
        $this->assertSame(['selesai', 'dibatalkan', 'ditolak', 'disetujui', 'menunggu'], $terbaru->pluck('status')->all());
        $this->assertSame(['A12', 'Sabtu, 29 Agustus 2026', '08.00–10.00'], [
            $terbaru->first()['ruangan'], $terbaru->first()['tanggal'], $terbaru->first()['jam'],
        ]);
    }

    public function test_jadwal_hari_ini_menjaga_privasi_peminjam(): void
    {
        $this->buatJadwal();
        $this->pinjam('disetujui', '2026-08-24', '10:00', '12:00', 'A13');
        $this->pinjam('menunggu', '2026-08-24', '13:00', '14:00', 'A13');
        $this->pindahWaktu('2026-08-24 07:00');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $respons = $this->dashboard()->assertSee('Basis Data (Paralel 1)')->assertDontSee('Rapat himpunan');
        $this->assertSame([
            ['kuliah', '08.00–09.40', 'A12', 'Basis Data (Paralel 1)'],
            ['peminjaman', '10.00–12.00', 'A13', 'Peminjaman Ruangan'],
        ], $respons->viewData('jadwalHariIni')->map(fn (array $baris) => [
            $baris['jenis'], $baris['jam'], $baris['ruangan'], $baris['keterangan'],
        ])->all());
        $this->assertEmpty($respons->viewData('jadwalTerdekat'));
        $this->assertEmpty($respons->viewData('kelasPj'));
    }

    public function test_jadwal_terdekat_berisi_kelas_pj_dan_pinjaman_sendiri(): void
    {
        $this->buatJadwal();
        $saya = User::factory()->create();
        $this->pinjamAtasNama($saya, 'disetujui', '2026-08-25', '10:00', '12:00');
        $this->pinjamAtasNama($saya, 'disetujui', '2026-10-01', '10:00', '12:00');
        $this->pinjam('disetujui', '2026-08-25', '13:00', '14:00');
        PenugasanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $saya->id, 'mulai_pada' => now(), 'aktif' => 1]);
        $this->actingAs($saya);

        $this->pindahWaktu('2026-08-24 09:39');
        $respons = $this->dashboard();
        $this->assertSame(['2026-08-24', '2026-08-25', '2026-08-31', '2026-09-07'], $respons->viewData('jadwalTerdekat')->pluck('tanggal')->all());
        $this->assertSame([['id' => $this->kelas->id, 'kelas' => 'Paralel 1', 'kode' => 'TI101', 'mata_kuliah' => 'Basis Data']],
            $respons->viewData('kelasPj')->all());

        $this->pindahWaktu('2026-08-24 09:40');
        $this->assertSame('2026-08-25', $this->dashboard()->viewData('jadwalTerdekat')->first()['tanggal']);
    }

    public function test_notifikasi_terbaru_hanya_milik_sendiri(): void
    {
        $saya = $this->masukSebagai(User::ROLE_MAHASISWA);
        $this->beriNotifikasi($saya, 'Peminjaman A12 disetujui.');
        $this->beriNotifikasi($saya, 'Peminjaman A13 ditolak.', dibaca: true);
        $this->beriNotifikasi(User::factory()->create(), 'Milik orang lain.');

        $respons = $this->dashboard()->assertViewHas('unreadCount', 1)
            ->assertSee('Peminjaman A12 disetujui.')->assertSee('Peminjaman A13 ditolak.')->assertDontSee('Milik orang lain.');
        $this->assertCount(2, $respons->viewData('notifications'));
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

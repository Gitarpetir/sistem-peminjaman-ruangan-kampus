<?php

namespace Tests\Feature\Database;

use App\Models\JadwalUtama;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Peminjaman;
use App\Models\PerpindahanPertemuan;
use App\Models\Pertemuan;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use App\Models\VerifikasiSurat;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class PeminjamanSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function ruangan(string $nama = 'A12'): Ruangan
    {
        return Ruangan::create(['kode' => $nama, 'nama' => $nama, 'jenis' => 'kelas', 'kapasitas' => 40]);
    }

    private function pinjam(?User $pemohon = null, ?Ruangan $ruangan = null, array $extra = []): Peminjaman
    {
        return Peminjaman::create(array_merge([
            'pemohon_id' => ($pemohon ?? User::factory()->create())->id,
            'ruangan_id' => ($ruangan ?? $this->ruangan())->id,
            'tanggal' => '2026-10-12',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'keperluan' => 'Rapat himpunan',
        ], $extra));
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_peminjaman_baru_berstatus_menunggu_dan_terhubung_ke_pemohon_dan_ruangan(): void
    {
        $pemohon = User::factory()->create();
        $ruangan = $this->ruangan();

        $pinjam = $this->pinjam($pemohon, $ruangan);

        $this->assertSame('menunggu', $pinjam->fresh()->status);
        $this->assertTrue($pinjam->pemohon->is($pemohon));
        $this->assertTrue($pinjam->ruangan->is($ruangan));
    }

    public function test_status_di_luar_daftar_ditolak(): void
    {
        $this->assertThrows(fn () => $this->pinjam(null, null, ['status' => 'tidak-dikenal']), QueryException::class);
    }

    public function test_keputusan_admin_tersimpan_beserta_alasan(): void
    {
        $admin = $this->admin();
        $pinjam = $this->pinjam();

        $pinjam->update([
            'status' => 'ditolak',
            'diputuskan_oleh' => $admin->id,
            'diputuskan_pada' => now(),
            'alasan_keputusan' => 'Ruangan dipakai kegiatan prodi',
        ]);

        $baca = $pinjam->fresh();
        $this->assertTrue($baca->pemutus->is($admin));
        $this->assertSame('Ruangan dipakai kegiatan prodi', $baca->alasan_keputusan);
    }

    public function test_verifikasi_surat_hanya_satu_per_peminjaman(): void
    {
        $admin = $this->admin();
        $pinjam = $this->pinjam();
        VerifikasiSurat::create([
            'peminjaman_id' => $pinjam->id,
            'status' => 'terverifikasi',
            'diperiksa_oleh' => $admin->id,
            'diperiksa_pada' => now(),
        ]);

        $this->assertSame('terverifikasi', $pinjam->verifikasiSurat->status);
        $this->assertTrue($pinjam->verifikasiSurat->pemeriksa->is($admin));
        $this->assertThrows(fn () => VerifikasiSurat::create([
            'peminjaman_id' => $pinjam->id,
            'status' => 'tidak_valid',
            'diperiksa_oleh' => $admin->id,
            'diperiksa_pada' => now(),
        ]), QueryException::class);
    }

    public function test_peminjaman_yang_dialihkan_terhubung_ke_perpindahan_pertemuan(): void
    {
        $semester = Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil',
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ]);
        $mk = MataKuliah::create([
            'kode' => 'STI1105', 'nama' => 'Uji', 'sks' => 2, 'jenis' => 'teori', 'kategori' => 'wajib',
        ]);
        $kelas = Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'Reguler']);
        $a12 = $this->ruangan('A12');
        $a13 = $this->ruangan('A13');
        $pj = User::factory()->create();
        $jadwal = JadwalUtama::create([
            'kelas_id' => $kelas->id, 'mata_kuliah_id' => $mk->id, 'jenis_kegiatan' => 'kuliah',
            'ruangan_id' => $a12->id, 'hari' => 1, 'jam_mulai' => '13:00:00', 'jam_selesai' => '14:40:00',
            'berlaku_mulai' => '2026-08-24', 'berlaku_sampai' => '2026-12-18', 'dibuat_oleh' => $this->admin()->id,
        ]);
        $pertemuan = Pertemuan::create([
            'jadwal_induk_id' => $jadwal->id, 'jadwal_id' => $jadwal->id, 'nomor_pertemuan' => 7,
            'tanggal_asli' => '2026-10-12', 'tanggal' => '2026-10-12', 'ruangan_id' => $a12->id,
            'jam_mulai' => '13:00:00', 'jam_selesai' => '14:40:00',
        ]);
        $perpindahan = PerpindahanPertemuan::create([
            'pertemuan_id' => $pertemuan->id, 'diubah_oleh' => $pj->id,
            'tanggal_asal' => '2026-10-12', 'ruangan_asal_id' => $a13->id,
            'jam_mulai_asal' => '10:00:00', 'jam_selesai_asal' => '11:40:00',
            'tanggal_baru' => '2026-10-12', 'ruangan_baru_id' => $a12->id,
            'jam_mulai_baru' => '13:00:00', 'jam_selesai_baru' => '14:40:00',
            'alasan' => 'Ruangan semula tidak tersedia',
        ]);

        $pinjam = $this->pinjam(null, $a12, ['status' => 'disetujui']);
        $pinjam->update(['status' => 'dialihkan', 'perpindahan_id' => $perpindahan->id]);

        $baca = $pinjam->fresh();
        $this->assertSame('dialihkan', $baca->status);
        $this->assertTrue($baca->perpindahan->is($perpindahan));
        $this->assertThrows(fn () => $perpindahan->delete(), QueryException::class);
    }

    public function test_data_yang_memiliki_riwayat_peminjaman_tidak_dapat_terhapus(): void
    {
        $pemohon = User::factory()->create();
        $ruangan = $this->ruangan();
        $pinjam = $this->pinjam($pemohon, $ruangan);
        VerifikasiSurat::create([
            'peminjaman_id' => $pinjam->id,
            'status' => 'terverifikasi',
            'diperiksa_oleh' => $this->admin()->id,
            'diperiksa_pada' => now(),
        ]);

        $this->assertThrows(fn () => $pemohon->delete(), QueryException::class);
        $this->assertThrows(fn () => $ruangan->delete(), QueryException::class);
        $this->assertThrows(fn () => $pinjam->delete(), QueryException::class);
    }

    public function test_notifikasi_tersimpan_dan_dapat_ditandai_dibaca(): void
    {
        $user = User::factory()->create();
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'peminjaman.disetujui',
            'data' => ['ruangan' => 'A12', 'tanggal' => '2026-10-12', 'status' => 'disetujui'],
        ]);

        $this->assertCount(1, $user->unreadNotifications);
        $this->assertSame('A12', $user->notifications->first()->data['ruangan']);

        $user->unreadNotifications->markAsRead();

        $this->assertCount(0, $user->fresh()->unreadNotifications);
        $this->assertSame(1, DatabaseNotification::count());
    }
}

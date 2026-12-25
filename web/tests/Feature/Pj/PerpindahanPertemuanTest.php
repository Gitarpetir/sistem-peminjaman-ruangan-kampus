<?php

namespace Tests\Feature\Pj;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\PenugasanPj;
use App\Models\PerpindahanPertemuan;
use App\Models\Pertemuan;
use App\Models\User;
use App\Models\VerifikasiSurat;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Feature\Jadwal\JadwalTestCase;

class PerpindahanPertemuanTest extends JadwalTestCase
{
    private User $pj;

    private Pertemuan $pertemuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pertemuan = $this->buatJadwal()->pertemuan()->orderBy('tanggal')->first();
        $this->pj = User::factory()->create();
        PenugasanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $this->pj->id, 'mulai_pada' => now(), 'aktif' => 1]);
        $this->actingAs($this->pj);
    }

    private function alamat(string $aksi, ?Pertemuan $pertemuan = null): string
    {
        return '/mahasiswa/pertemuan/'.($pertemuan ?? $this->pertemuan)->id.'/'.$aksi;
    }

    private function tujuan(array $ubahan = []): array
    {
        return [
            'ruangan_id' => $this->ruangan('A13')->id,
            'tanggal' => '2026-08-25',
            'jam_mulai' => '13:00',
            'alasan' => 'Dosen berhalangan hadir',
            ...$ubahan,
        ];
    }

    private function pindah(array $ubahan = [], ?Pertemuan $pertemuan = null): TestResponse
    {
        return $this->patch($this->alamat('pindah', $pertemuan), $this->tujuan($ubahan));
    }

    private function pratinjau(array $ubahan = []): TestResponse
    {
        return $this->getJson($this->alamat('pratinjau').'?'.http_build_query($this->tujuan($ubahan)));
    }

    private function letak(?Pertemuan $pertemuan = null): array
    {
        $kini = ($pertemuan ?? $this->pertemuan)->fresh('ruangan');

        return [$kini->ruangan->nama, $kini->tanggal->toDateString(), substr($kini->jam_mulai, 0, 5), substr($kini->jam_selesai, 0, 5), $kini->dipindahkan];
    }

    private function assertTetap(): void
    {
        $this->assertSame(['A12', '2026-08-24', '08:00', '09:40', false], $this->letak());
        $this->assertDatabaseCount('perpindahan_pertemuan', 0);
    }

    private function dipinjam(string $mulai = '13:00:00', string $selesai = '15:00:00'): Peminjaman
    {
        return $this->pinjam('disetujui', '2026-08-25', $mulai, $selesai, 'A13');
    }

    private function verifikasi(Peminjaman $peminjaman): void
    {
        VerifikasiSurat::create([
            'peminjaman_id' => $peminjaman->id, 'status' => 'terverifikasi', 'diperiksa_oleh' => $this->admin->id, 'diperiksa_pada' => now(),
        ]);
    }

    public function test_hanya_pj_aktif_kelas_itu_yang_dapat_memindahkan(): void
    {
        $lain = User::factory()->create();
        $kelasLain = $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2');
        PenugasanPj::create(['kelas_id' => $kelasLain->id, 'mahasiswa_id' => $lain->id, 'mulai_pada' => now(), 'aktif' => 1]);

        foreach ([$lain, $this->admin, User::factory()->dosen()->create()] as $pengguna) {
            $this->actingAs($pengguna);
            $this->get($this->alamat('pindah'))->assertForbidden();
            $this->pratinjau()->assertForbidden();
            $this->pindah()->assertForbidden();
            $this->patch($this->alamat('kembalikan'))->assertForbidden();
        }

        PenugasanPj::where('mahasiswa_id', $this->pj->id)->update(['aktif' => null, 'berakhir_pada' => now()]);
        $this->actingAs($this->pj);
        $this->get($this->alamat('pindah'))->assertForbidden();
        $this->pindah()->assertForbidden();

        auth()->logout();
        $this->pindah()->assertRedirectToRoute('login');
        $this->assertTetap();
    }

    public function test_memindahkan_satu_pertemuan_saja_dengan_durasi_sks(): void
    {
        $this->get($this->alamat('pindah'))->assertOk()->assertSee(['Pindahkan pertemuan', 'Senin, 24 Agustus, 08.00–09.40', '2 SKS']);

        $this->pindah(['jam_selesai' => '17:00'])
            ->assertRedirect('/mahasiswa/jadwal?view=harian&tanggal=2026-08-25')->assertSessionHas('success');

        $this->assertSame(['A13', '2026-08-25', '13:00', '14:40', true], $this->letak());
        $this->assertSame(1, Pertemuan::where('dipindahkan', true)->count());
        $this->assertSame('2026-08-24', $this->pertemuan->fresh()->tanggal_asli->toDateString());

        $catatan = PerpindahanPertemuan::sole();
        $this->assertSame([$this->pj->id, 'berlaku', 'Dosen berhalangan hadir'], [$catatan->diubah_oleh, $catatan->status, $catatan->alasan]);
        $this->assertSame(['2026-08-24', '2026-08-25'], [$catatan->tanggal_asal->toDateString(), $catatan->tanggal_baru->toDateString()]);

        $log = LogAktivitas::where('jenis_tindakan', 'pertemuan.dipindahkan')->sole();
        $this->assertSame([$this->pj->id, 'A12', 'A13'], [$log->pelaku_id, $log->data['sebelum']['ruangan'], $log->data['sesudah']['ruangan']]);

        $this->get('/mahasiswa/jadwal?view=harian&tanggal=2026-08-24')->assertDontSee('Basis Data, Kuliah');
        $this->get('/mahasiswa/jadwal?view=harian&tanggal=2026-08-25')->assertSee(['Dosen berhalangan hadir', 'Kembalikan ke jadwal asal']);
        $this->actingAs(User::factory()->create())->get('/mahasiswa/jadwal?view=harian&tanggal=2026-08-25')
            ->assertSee('Dipindahkan dari Senin, 24 Agustus 2026')->assertDontSee('Dosen berhalangan hadir')
            ->assertDontSee($this->alamat('kembalikan'), false);
    }

    public function test_praktikum_memakai_jam_selesai_yang_diisi(): void
    {
        $this->actingAs($this->admin);
        $praktikum = $this->buatJadwal([
            'jenis_kegiatan' => 'praktikum', 'mata_kuliah_id' => $this->praktikum->id, 'hari' => 3,
            'ruangan_id' => $this->ruangan('Laboratorium Big Data')->id, 'jam_mulai' => '16:00', 'jam_selesai' => '18:00',
        ])->pertemuan()->orderBy('tanggal')->first();
        $this->actingAs($this->pj);

        $this->pindah([], $praktikum)->assertSessionHasErrors('jam_selesai');
        $this->pindah(['jam_mulai' => '10:00', 'jam_selesai' => '12:30'], $praktikum)->assertSessionHas('success');
        $this->assertSame(['A13', '2026-08-25', '10:00', '12:30', true], $this->letak($praktikum));
    }

    public function test_pratinjau_sebelum_ada_perubahan_ditandai(): void
    {
        $sekarang = ['ruangan_id' => $this->ruangan('A12')->id, 'tanggal' => '2026-08-24', 'jam_mulai' => '08:00'];

        $this->pratinjau($sekarang)->assertOk()->assertJson(['boleh' => false, 'belum_diubah' => true]);
        $this->pratinjau()->assertOk()->assertJson(['boleh' => true, 'belum_diubah' => false]);
    }

    public static function tujuanSalah(): array
    {
        return [
            'tanpa alasan' => [['alasan' => ' '], 'alasan'],
            'sama dengan sekarang' => [['ruangan' => 'A12', 'tanggal' => '2026-08-24', 'jam_mulai' => '08:00'], 'ruangan_id'],
            'sebelum semester' => [['tanggal' => '2026-08-21'], 'tanggal'],
            'setelah semester' => [['tanggal' => '2026-12-21'], 'tanggal'],
            'minggu' => [['tanggal' => '2026-08-30'], 'tanggal'],
            'sabtu di ruang kelas' => [['tanggal' => '2026-08-29'], 'tanggal'],
            'selesai lewat jam tutup' => [['jam_mulai' => '17:00'], 'jam_mulai'],
            'sebelum buka' => [['jam_mulai' => '05:30'], 'jam_mulai'],
        ];
    }

    #[DataProvider('tujuanSalah')]
    public function test_tujuan_yang_melanggar_aturan_ditolak(array $ubahan, string $kolom): void
    {
        if (isset($ubahan['ruangan'])) {
            $ubahan['ruangan_id'] = $this->ruangan($ubahan['ruangan'])->id;
        }
        $this->pindah($ubahan)->assertRedirect($this->alamat('pindah'))->assertSessionHasErrors($kolom);
        $this->assertTetap();
    }

    public function test_sabtu_boleh_di_laboratorium_dan_ruang_nonaktif_ditolak(): void
    {
        $this->ruangan('A13')->update(['is_aktif' => false]);
        $this->pindah()->assertSessionHasErrors('ruangan_id');
        $this->assertTetap();

        $this->pindah(['tanggal' => '2026-08-29', 'ruangan_id' => $this->ruangan('Laboratorium Big Data')->id])->assertSessionHas('success');
    }

    public function test_bentrok_kuliah_lain_ditolak_dan_batas_jam_diizinkan(): void
    {
        $this->actingAs($this->admin);
        $lain = $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2');
        $this->buatJadwal(['kelas_id' => $lain->id, 'hari' => 2]);
        $this->actingAs($this->pj);

        $a12 = $this->ruangan('A12')->id;
        $this->pindah(['ruangan_id' => $a12, 'jam_mulai' => '09:30'])->assertSessionHasErrors('ruangan_id');
        $this->assertTetap();
        $this->pindah(['ruangan_id' => $a12, 'jam_mulai' => '09:40'])->assertSessionHas('success');
        $this->assertSame(['A12', '2026-08-25', '09:40', '11:20', true], $this->letak());
    }

    public function test_geser_sedikit_di_ruang_yang_sama_mengabaikan_pertemuan_asal(): void
    {
        $this->pindah(['ruangan_id' => $this->ruangan('A12')->id, 'tanggal' => '2026-08-24', 'jam_mulai' => '08:30'])->assertSessionHas('success');
        $this->assertSame(['A12', '2026-08-24', '08:30', '10:10', true], $this->letak());
    }

    public function test_kelas_yang_sama_tidak_boleh_punya_dua_kegiatan_bersamaan(): void
    {
        $this->pindah(['tanggal' => '2026-08-31', 'jam_mulai' => '09:00'])->assertSessionHasErrors('ruangan_id');
        $this->assertTetap();
    }

    public function test_boleh_mendadak_tetapi_tidak_setelah_kelas_mulai(): void
    {
        $this->pindahWaktu('2026-08-24 07:58');
        $this->pindah(['tanggal' => '2026-08-24', 'jam_mulai' => '07:50'])->assertSessionHasErrors('jam_mulai');
        $this->pindah(['tanggal' => '2026-08-24', 'jam_mulai' => '08:00'])->assertSessionHas('success');

        $this->pindahWaktu('2026-08-24 08:00');
        $this->get($this->alamat('pindah'))->assertRedirect('/mahasiswa/mata-kuliah')->assertSessionHas('error');
        $this->pindah()->assertSessionHas('error');
        $this->patch($this->alamat('kembalikan'))->assertSessionHas('error');
        $this->assertSame(['A13', '2026-08-24', '08:00', '09:40', true], $this->letak());
    }

    public function test_mengambil_alih_peminjaman_hanya_setelah_konfirmasi(): void
    {
        $a = $this->dipinjam('12:00:00', '13:30:00');
        $b = $this->dipinjam('14:00:00', '16:00:00');
        $aman = $this->dipinjam('16:00:00', '17:00:00');
        $menunggu = $this->pinjam('menunggu', '2026-08-25', '13:00:00', '14:00:00', 'A13');

        $hasil = $this->pratinjau()->assertOk()
            ->assertJson(['boleh' => true, 'dialihkan' => "{$a->id},{$b->id}", 'jam_selesai' => '14.40'])
            ->assertDontSee('Rapat himpunan')->assertDontSee($a->pemohon->name);
        $this->assertSame('Dipinjam', $hasil->json("status.{$a->ruangan_id}"));

        $this->pindah()->assertSessionHasErrors('dialihkan');
        $this->pindah(['dialihkan' => (string) $a->id])->assertSessionHasErrors('dialihkan');
        $this->assertTetap();
        $this->assertSame('disetujui', $a->fresh()->status);

        $this->pindah(['dialihkan' => "{$a->id},{$b->id}"])->assertSessionHas('success');

        $perpindahan = PerpindahanPertemuan::sole();
        foreach ([$a, $b] as $peminjaman) {
            $this->assertSame(['dialihkan', $perpindahan->id], [$peminjaman->refresh()->status, $peminjaman->perpindahan_id]);
            $kabar = $peminjaman->pemohon->notifications()->sole()->data;
            $this->assertSame('dialihkan', $kabar['status']);
            $this->assertStringNotContainsString('Dosen berhalangan', json_encode($kabar));
        }
        $this->assertSame(['disetujui', 'menunggu'], [$aman->fresh()->status, $menunggu->fresh()->status]);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertSame(2, LogAktivitas::where('jenis_tindakan', 'peminjaman.dialihkan')->where('pelaku_id', $this->pj->id)->count());
    }

    public function test_surat_yang_diverifikasi_saat_peringatan_terbuka_tetap_melindungi(): void
    {
        $peminjaman = $this->dipinjam();
        $konfirmasi = $this->pratinjau()->json('dialihkan');
        $this->assertSame((string) $peminjaman->id, $konfirmasi);
        $this->verifikasi($peminjaman);

        $this->pindah(['dialihkan' => $konfirmasi])->assertSessionHasErrors('ruangan_id');
        $this->pratinjau()->assertJson(['boleh' => false, 'dialihkan' => ''])->assertJsonPath("status.{$peminjaman->ruangan_id}", 'Terisi');
        $this->assertTetap();
        $this->assertSame('disetujui', $peminjaman->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_gagal_mencatat_membatalkan_seluruh_perubahan(): void
    {
        $peminjaman = $this->dipinjam();
        LogAktivitas::creating(fn (LogAktivitas $log) => $log->jenis_tindakan === 'pertemuan.dipindahkan' ? throw new RuntimeException('Log gagal') : null);

        $this->pindah(['dialihkan' => (string) $peminjaman->id])->assertServerError();

        $this->assertTetap();
        $this->assertSame('disetujui', $peminjaman->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_mengembalikan_ke_jadwal_asal_setelah_dua_kali_pindah(): void
    {
        $this->patch($this->alamat('kembalikan'))->assertSessionHas('error');
        $this->pindah();
        $this->pindah(['tanggal' => '2026-08-26']);
        $this->pindah(['ruangan_id' => $this->ruangan('A12')->id, 'tanggal' => '2026-08-24', 'jam_mulai' => '08:00'])->assertSessionHasErrors('ruangan_id');

        $this->patch($this->alamat('kembalikan'))->assertRedirect('/mahasiswa/jadwal?view=harian&tanggal=2026-08-24')->assertSessionHas('success');

        $this->assertSame(['A12', '2026-08-24', '08:00', '09:40', false], $this->letak());
        $this->assertSame(2, PerpindahanPertemuan::where('status', 'dibatalkan')->whereNotNull('dibatalkan_pada')->count());
        $this->assertDatabaseHas('log_aktivitas', ['jenis_tindakan' => 'pertemuan.dikembalikan', 'pelaku_id' => $this->pj->id]);

        $this->pindah()->assertSessionHas('success');
        $this->assertSame('2026-08-24', $this->pertemuan->fresh()->asal->tanggal_asal->toDateString());
    }

    public function test_tidak_dapat_kembali_jika_ruang_asal_terpakai_atau_waktunya_lewat(): void
    {
        $this->pindah();
        $peminjaman = $this->pinjam('disetujui', '2026-08-24', '09:00:00', '10:00:00');
        $this->patch($this->alamat('kembalikan'))->assertRedirect('/mahasiswa/mata-kuliah')->assertSessionHas('error');
        $this->assertSame(['disetujui', 'A13'], [$peminjaman->fresh()->status, $this->letak()[0]]);

        $peminjaman->update(['status' => 'dibatalkan']);
        $this->pindahWaktu('2026-08-24 08:01');
        $this->patch($this->alamat('kembalikan'))->assertSessionHas('error');
        $this->assertSame('A13', $this->letak()[0]);
    }

    public function test_ruang_asal_langsung_bebas_untuk_dipinjam(): void
    {
        $this->pindah()->assertSessionHas('success');
        $this->actingAs(User::factory()->create())->post('/mahasiswa/peminjaman', [
            'ruangan_id' => $this->ruangan('A12')->id, 'tanggal' => '2026-08-24', 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'keperluan' => 'Belajar kelompok',
        ])->assertSessionHasNoErrors();
        $this->assertSame('menunggu', Peminjaman::sole()->status);
    }
}

<?php

namespace Tests\Feature\Riwayat;

use App\Models\LogAktivitas;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use App\Services\PenugasanPjService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Jadwal\JadwalTestCase;

class RiwayatTest extends JadwalTestCase
{
    private const ADMIN = '/admin/riwayat';

    private const MAHASISWA = '/mahasiswa/riwayat';

    private User $pj;

    private User $peminjam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pj = User::factory()->create(['name' => 'PJ Rahasia', 'username' => '2410001']);
        $this->peminjam = User::factory()->create(['name' => 'Peminjam Rahasia', 'username' => '2410002']);
    }

    private function catatan(string $alamat): Collection
    {
        return $this->get($alamat)->assertOk()->viewData('daftar')->getCollection();
    }

    private function alihkan(): void
    {
        $jadwal = $this->buatJadwal();
        PenugasanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $this->pj->id, 'mulai_pada' => now(), 'aktif' => 1]);
        $pinjaman = $this->pinjam('disetujui', '2026-10-13', '13:00:00', '15:00:00', 'A14');
        $pinjaman->update(['pemohon_id' => $this->peminjam->id]);
        $pertemuan = $jadwal->pertemuan()->whereDate('tanggal', '2026-10-12')->sole();

        $this->actingAs($this->pj)->patch("/mahasiswa/pertemuan/{$pertemuan->id}/pindah", [
            'ruangan_id' => $this->ruangan('A14')->id, 'tanggal' => '2026-10-13', 'jam_mulai' => '13:00',
            'alasan' => 'Dosen berhalangan', 'dialihkan' => (string) $pinjaman->id,
        ])->assertSessionHas('success');
    }

    public function test_hak_akses_dan_tidak_ada_jalan_menghapus(): void
    {
        $this->actingAs($this->admin)->get(self::MAHASISWA)->assertForbidden();
        $this->actingAs($this->pj)->get(self::ADMIN)->assertForbidden();
        $this->actingAs(User::factory()->dosen()->create());
        $this->get(self::ADMIN)->assertForbidden();
        $this->get(self::MAHASISWA)->assertForbidden();
        $this->actingAs($this->admin)->delete(self::ADMIN)->assertStatus(405);
        auth()->logout();
        $this->get(self::ADMIN)->assertRedirectToRoute('login');
    }

    public function test_pengalihan_dapat_ditelusuri_admin_dan_tetap_menjaga_privasi_mahasiswa(): void
    {
        $this->alihkan();

        $this->actingAs($this->admin);
        $pengalihan = $this->catatan(self::ADMIN.'?jenis=peminjaman')->sole();
        $this->assertSame('Peminjaman dialihkan', $pengalihan['judul']);
        $this->assertSame(['PJ Rahasia, 2410001', 'Peminjam Rahasia, 2410002', 'Basis Data, Paralel 1', 'Disetujui menjadi dialihkan'], [
            $pengalihan['rincian']['Dilakukan oleh'], $pengalihan['rincian']['Mahasiswa'], $pengalihan['rincian']['Dipakai untuk kelas'], $pengalihan['rincian']['Status'],
        ]);
        $perpindahan = $this->catatan(self::ADMIN.'?jenis=jadwal')->firstWhere('judul', 'Pertemuan dipindahkan');
        $this->assertSame(['Sen, 12 Okt 2026, 08.00–09.40 di A12', 'Sel, 13 Okt 2026, 13.00–14.40 di A14', 'Dosen berhalangan'], [
            $perpindahan['rincian']['Semula'], $perpindahan['rincian']['Menjadi'], $perpindahan['rincian']['Alasan'],
        ]);

        $this->actingAs($this->peminjam)->get(self::MAHASISWA)->assertSee(['Peminjaman dialihkan', 'PJ kelas', 'Basis Data, Paralel 1'])
            ->assertDontSee(['PJ Rahasia', 'Pertemuan dipindahkan', $this->admin->name]);
        $this->actingAs($this->pj)->get(self::MAHASISWA)->assertSee(['Pertemuan dipindahkan', 'Kamu'])
            ->assertDontSee(['Peminjam Rahasia', 'Peminjaman dialihkan', 'Jadwal ditambahkan']);
        $this->assertCount(1, $this->catatan(self::MAHASISWA));
    }

    public function test_riwayat_pj_tetap_ada_setelah_tugas_dan_semester_berakhir(): void
    {
        $this->actingAs($this->pj)->post("/mahasiswa/kelas/{$this->kelas->id}/pengajuan-pj")->assertSessionHas('success');
        $this->actingAs($this->admin);
        app(PenugasanPjService::class)->setujui(DB::table('pengajuan_pj')->value('id'));
        $berikut = Semester::create(['tahun_akademik' => '2026/2027', 'jenis' => 'genap', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-18']);
        app(PenugasanPjService::class)->gantiSemester($this->semester->id, $berikut->id);

        $this->actingAs($this->pj);
        $daftar = $this->catatan(self::MAHASISWA."?jenis=pj&semester_id={$this->semester->id}");
        $this->assertSame(['Tugas PJ selesai', 'Pengajuan PJ disetujui', 'Pengajuan PJ dikirim'], $daftar->pluck('judul')->all());
        $this->assertSame(['Admin Prodi', 'Admin Prodi', 'Kamu'], $daftar->pluck('pelaku')->all());
        $this->assertSame(['Basis Data, Paralel 1'], $daftar->pluck('objek')->unique()->all());
        $this->assertCount(0, $this->catatan(self::MAHASISWA."?semester_id={$berikut->id}"));
        $this->get(route('mahasiswa.pj.kelas', ['buka' => 9]))->assertRedirectToRoute('mahasiswa.riwayat.index', ['jenis' => 'jadwal']);
    }

    public function test_perubahan_data_ditulis_per_kolom(): void
    {
        $this->actingAs($this->admin);
        $jadwal = $this->buatJadwal();
        $this->ubah($jadwal, ['hari' => 2, 'ruangan_id' => $this->ruangan('A13')->id])->assertOk();

        $rincian = $this->catatan(self::ADMIN.'?jenis=jadwal')->firstWhere('judul', 'Jadwal diubah')['rincian'];
        $this->assertSame(['A12 menjadi A13', 'Senin menjadi Selasa'], [$rincian['Ruangan'], $rincian['Hari']]);
        $this->assertArrayNotHasKey('Jam mulai', $rincian);
        $this->assertArrayNotHasKey('Status', $rincian);
        $this->assertSame('Senin, 08.00–09.40 di A12', $this->catatan(self::ADMIN)->firstWhere('judul', 'Jadwal ditambahkan')['rincian']['Jadwal']);
    }

    public function test_perubahan_akun_tercatat_tanpa_isi_data(): void
    {
        $this->actingAs($this->admin);
        $isian = ['nip' => '199001012020011001', 'nama' => 'Dosen Uji', 'email' => 'dosen.uji@example.test'];
        $sandi = ['password' => 'SandiAwal123', 'password_confirmation' => 'SandiAwal123'];
        $this->postJson('/admin/dosen', $isian + $sandi)->assertCreated();
        $dosen = User::firstWhere('username', $isian['nip']);
        $this->putJson("/admin/dosen/{$dosen->id}", ['email' => 'baru@example.test'] + $isian)->assertOk();
        $this->patchJson("/admin/dosen/{$dosen->id}/password", ['password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'])->assertOk();

        $daftar = $this->catatan(self::ADMIN.'?jenis=akun');
        $this->assertSame(['Kata sandi dosen diganti', 'Data dosen diubah', 'Akun dosen ditambahkan'], $daftar->pluck('judul')->all());
        $this->assertSame('Dosen Uji, 199001012020011001', $daftar->first()['objek']);
        $this->assertSame('Email', $daftar->firstWhere('judul', 'Data dosen diubah')['rincian']['Yang diubah']);
        $isi = json_encode(DB::table('log_aktivitas')->get());
        foreach (['SandiAwal123', 'SandiBaru123', 'baru@example.test', $dosen->fresh()->password] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $isi);
        }

        LogAktivitas::create(['pelaku_id' => $this->admin->id, 'jenis_tindakan' => 'akun.mahasiswa.diubah', 'subjek_type' => User::class, 'subjek_id' => $this->pj->id, 'pengguna_terkait_id' => $this->pj->id, 'data' => ['kolom_berubah' => ['name']]]);
        $this->actingAs($this->pj)->get(self::MAHASISWA)->assertDontSee('Data mahasiswa diubah');
    }

    public function test_saringan_dapat_digabung(): void
    {
        $this->alihkan();
        $this->actingAs($this->admin);
        $a14 = $this->ruangan('A14')->id;
        $hariIni = now()->toDateString();

        $this->assertCount(2, $this->catatan(self::ADMIN."?q=2410001&tanggal={$hariIni}&ruangan_id={$a14}&semester_id={$this->semester->id}"));
        $this->assertCount(1, $this->catatan(self::ADMIN.'?q=peminjam'));
        $this->assertCount(0, $this->catatan(self::ADMIN.'?q=%25'));
        $this->assertCount(0, $this->catatan(self::ADMIN.'?tanggal='.now()->subDay()->toDateString()));
        $this->get(self::ADMIN.'?ruangan_id='.$this->ruangan('A16')->id)->assertSee(['Tidak ada catatan yang cocok', 'Hapus saringan']);
        $this->get(self::ADMIN.'?jenis=salah&tanggal=kemarin')->assertRedirect(self::ADMIN)->assertSessionHasErrors(['jenis', 'tanggal']);

        $this->actingAs($this->pj);
        $this->assertCount(1, $this->catatan(self::MAHASISWA.'?q=peminjam'));
    }

    public function test_jumlah_kueri_tidak_bertambah_mengikuti_jumlah_catatan(): void
    {
        $this->alihkan();
        $this->actingAs($this->admin);
        $hitung = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(self::ADMIN)->assertOk();

            return count(DB::getQueryLog());
        };
        $sedikit = $hitung();
        foreach (LogAktivitas::query()->get() as $log) {
            foreach (range(1, 4) as $_) {
                $log->replicate()->save();
            }
        }

        $this->assertSame($sedikit, $hitung());
    }

    public function test_setiap_tindakan_yang_dicatat_punya_nama(): void
    {
        $kode = collect(glob(app_path('{Services,Listeners}/*.php'), GLOB_BRACE))->map(file_get_contents(...))->implode('');
        preg_match_all("/'((?:peminjaman|surat|jadwal|pertemuan|jadwal_permanen|pj|ruangan|kelas|semester)\\.(?:di[a-z]+|mundur))'/", $kode, $temuan);

        $terdaftar = collect(LogAktivitas::TINDAKAN)->flatMap(fn (array $tindakan) => array_keys($tindakan));
        $this->assertNotEmpty($temuan[1]);
        $this->assertSame([], collect($temuan[1])->unique()->diff($terdaftar)->values()->all());
        $this->assertSame(array_keys(LogAktivitas::JENIS), array_keys(LogAktivitas::TINDAKAN));
    }
}

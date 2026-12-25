<?php

namespace Tests\Feature\Kontak;

use App\Models\KontakAdmin;
use App\Models\PenugasanPj;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Jadwal\JadwalTestCase;

class KontakAdminTest extends JadwalTestCase
{
    private const ADMIN = '/admin/kontak-admin';

    private const MAHASISWA = '/mahasiswa/kontak-admin';

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mahasiswa = User::factory()->create(['name' => 'Pelapor Uji', 'username' => '2410003']);
    }

    private function tugaskan(): PenugasanPj
    {
        return PenugasanPj::create([
            'kelas_id' => $this->kelas->id, 'mahasiswa_id' => User::factory()->create(['name' => 'PJ Dilaporkan', 'username' => '2410004'])->id,
            'mulai_pada' => now(), 'aktif' => 1,
        ]);
    }

    private function kirim(array $isian = []): TestResponse
    {
        return $this->actingAs($this->mahasiswa)->post(self::MAHASISWA, ['topik' => 'jadwal', 'pesan' => 'Jadwal kelas saya belum ada.', ...$isian]);
    }

    private function balas(KontakAdmin $pesan, string $balasan = 'Sudah kami tambahkan.'): TestResponse
    {
        return $this->actingAs($this->admin)->from(self::ADMIN)->patch(self::ADMIN."/{$pesan->id}/balas", ['balasan' => $balasan]);
    }

    public function test_hak_akses_sesuai_peran_dan_status_akun(): void
    {
        $this->kirim();
        $pesan = KontakAdmin::sole();

        $this->get(self::ADMIN)->assertForbidden();
        $this->patch(self::ADMIN."/{$pesan->id}/balas", ['balasan' => 'x'])->assertForbidden();
        $this->actingAs($this->admin)->get(self::MAHASISWA)->assertForbidden();
        $this->post(self::MAHASISWA, ['topik' => 'jadwal', 'pesan' => 'x'])->assertForbidden();
        $this->actingAs(User::factory()->dosen()->create());
        $this->get(self::ADMIN)->assertForbidden();
        $this->get(self::MAHASISWA)->assertForbidden();
        $this->mahasiswa->update(['is_active' => false]);
        $this->actingAs($this->mahasiswa)->get(self::MAHASISWA)->assertRedirectToRoute('login');
        $this->assertSame('baru', $pesan->fresh()->status);
    }

    public function test_pesan_dikirim_dibalas_lalu_dikabarkan(): void
    {
        $this->kirim(['pelapor_id' => $this->admin->id, 'status' => 'ditangani', 'balasan' => 'palsu'])->assertRedirect(self::MAHASISWA)->assertSessionHas('success');
        $pesan = KontakAdmin::sole();
        $this->assertSame([$this->mahasiswa->id, 'baru', null], [$pesan->pelapor_id, $pesan->status, $pesan->balasan]);

        $this->actingAs($this->admin)->get('/admin')->assertSee('1 pesan mahasiswa');
        $this->get('/admin/peminjaman')->assertSee('Pesan (1)');
        $this->get(self::ADMIN)->assertOk()->assertSee(['Pelapor Uji, jadwal', 'Pelapor Uji, 2410003', 'Kirim balasan']);

        $this->balas($pesan)->assertRedirect(self::ADMIN)->assertSessionHas('success');
        $this->balas($pesan, 'Balasan kedua')->assertSessionHas('error');

        $this->assertSame(['ditangani', 'Sudah kami tambahkan.', $this->admin->id], [$pesan->refresh()->status, $pesan->balasan, $pesan->ditangani_oleh]);
        $kabar = $this->mahasiswa->notifications()->sole();
        $this->assertSame(['Admin membalas pesanmu', 'Sudah kami tambahkan.'], [$kabar->data['judul'], $kabar->data['pesan']]);
        $this->actingAs($this->mahasiswa)->get('/mahasiswa/notifikasi')->assertSee(route('mahasiswa.kontak-admin.index', ['buka' => $pesan->id]));
        $this->get(self::MAHASISWA."?buka={$pesan->id}")->assertSee(['Sudah dibalas', 'Sudah kami tambahkan.', 'data-terbuka="data-terbuka"'], false)->assertDontSee($this->admin->name);
    }

    public function test_laporan_pj_keliru_menyebut_kelas_dan_membantu_admin_memeriksa(): void
    {
        $penugasan = $this->tugaskan();
        $this->actingAs($this->mahasiswa)->get(self::MAHASISWA)->assertSee('Basis Data, Paralel 1')->assertDontSee('PJ Dilaporkan');

        $this->kirim(['topik' => 'pj'])->assertSessionHasErrors('penugasan_id');
        $this->kirim(['topik' => 'pj', 'penugasan_id' => 999])->assertSessionHasErrors('penugasan_id');
        $this->kirim(['topik' => 'pj', 'penugasan_id' => $penugasan->id])->assertSessionHas('success');

        $this->actingAs($this->admin)->get(self::ADMIN)->assertSee(['PJ Dilaporkan, 2410004', 'Periksa PJ kelas ini', route('admin.pj.aktif', ['q' => '2410004'])]);
        $this->patch("/admin/pj/penugasan/{$penugasan->id}/cabut", ['alasan' => 'Keliru'])->assertSessionHas('success');
        $this->get(self::ADMIN)->assertSee('PJ Dilaporkan, 2410004')->assertDontSee('Periksa PJ kelas ini');
        $this->kirim(['topik' => 'pj', 'penugasan_id' => $penugasan->id])->assertSessionHasErrors('penugasan_id');
    }

    public function test_kelas_hanya_disimpan_untuk_topik_pj_dan_tidak_wajib_saat_belum_ada_pj(): void
    {
        $this->kirim(['topik' => 'pj'])->assertSessionHas('success');
        $penugasan = $this->tugaskan();
        $this->kirim(['topik' => 'akun', 'penugasan_id' => $penugasan->id])->assertSessionHas('success');

        $this->assertSame([null, null], KontakAdmin::pluck('penugasan_id')->all());
    }

    public static function isianSalah(): array
    {
        return [
            'tanpa topik' => [['topik' => ''], 'topik'],
            'topik asing' => [['topik' => 'nilai'], 'topik'],
            'pesan kosong' => [['pesan' => '   '], 'pesan'],
            'pesan terlalu panjang' => [['pesan' => str_repeat('a', 2001)], 'pesan'],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_isian_salah_ditolak(array $isian, string $kolom): void
    {
        $this->kirim($isian)->assertRedirect(self::MAHASISWA)->assertSessionHasErrors($kolom);
        $this->assertDatabaseCount('kontak_admin', 0);
    }

    public function test_balasan_wajib_diisi(): void
    {
        $this->kirim();
        $this->balas(KontakAdmin::sole(), ' ')->assertSessionHasErrors('balasan');
        $this->assertSame('baru', KontakAdmin::sole()->status);
    }

    public function test_mahasiswa_hanya_melihat_pesannya_dan_isi_pesan_aman_ditampilkan(): void
    {
        $this->kirim(['pesan' => '<script>alert(1)</script>']);
        $this->get(self::MAHASISWA)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)', false);
        $this->actingAs(User::factory()->create())->get(self::MAHASISWA)->assertDontSee('alert(1)')->assertSee('Pesan dan balasannya akan muncul di sini.');
    }

    public function test_admin_dapat_mencari_dan_menyaring(): void
    {
        $this->kirim();
        $this->kirim(['topik' => 'ruangan', 'pesan' => 'AC A12 mati.']);
        $this->balas(KontakAdmin::first());

        $this->get(self::ADMIN.'?q=2410003')->assertViewHas('daftar', fn ($daftar) => $daftar->pluck('topik')->all() === ['ruangan', 'jadwal']);
        foreach (['?q=AC' => ['ruangan'], '?status=ditangani' => ['jadwal'], '?topik=ruangan&status=baru' => ['ruangan'], '?q=%25' => []] as $isian => $hasil) {
            $this->get(self::ADMIN.$isian)->assertOk()->assertViewHas('daftar', fn ($daftar) => $daftar->pluck('topik')->all() === $hasil);
        }
    }

    public function test_tercatat_di_riwayat_tanpa_isi_pesan(): void
    {
        $this->kirim();
        $this->balas(KontakAdmin::sole());

        $this->assertStringNotContainsString('Jadwal kelas saya', json_encode(DB::table('log_aktivitas')->get()));
        $this->get('/admin/riwayat?jenis=pesan')->assertSee(['Pesan ke admin dikirim', 'Pesan ke admin dibalas', 'Pelapor Uji, 2410003']);
        $this->actingAs($this->mahasiswa)->get('/mahasiswa/riwayat?jenis=pesan')->assertSee(['Pesan ke admin dibalas', 'Admin Prodi']);
    }
}

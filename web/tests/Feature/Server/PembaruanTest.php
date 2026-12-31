<?php

namespace Tests\Feature\Server;

use App\Models\LogAktivitas;
use App\Models\User;
use App\Services\PenandaPerubahanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PembaruanTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
    }

    private function versi(User $pengguna): string
    {
        return $this->getJson(app(PenandaPerubahanService::class)->alamat($pengguna))->assertOk()->json('versi');
    }

    private function beriNotifikasi(User $penerima): void
    {
        $penerima->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => 'uji',
            'data' => ['judul' => 'Kabar', 'pesan' => 'Isi kabar'],
        ]);
    }

    private function catatAktivitas(): void
    {
        LogAktivitas::create([
            'pelaku_id' => $this->mahasiswa->id,
            'jenis_tindakan' => 'pesan.dikirim',
            'subjek_type' => 'user',
            'subjek_id' => $this->mahasiswa->id,
        ]);
    }

    public function test_alamat_tanpa_tanda_tangan_yang_sah_ditolak(): void
    {
        $this->getJson("/pembaruan/{$this->mahasiswa->id}")->assertForbidden();

        $alamat = app(PenandaPerubahanService::class)->alamat($this->mahasiswa);
        $orangLain = User::factory()->create();
        $this->getJson(str_replace("/{$this->mahasiswa->id}?", "/{$orangLain->id}?", $alamat))->assertForbidden();
    }

    public function test_penanda_tetap_sama_selama_tidak_ada_perubahan(): void
    {
        $this->assertSame($this->versi($this->mahasiswa), $this->versi($this->mahasiswa));
    }

    public function test_aktivitas_baru_mengubah_penanda_semua_pengguna(): void
    {
        $dosen = User::factory()->create(['role' => User::ROLE_DOSEN]);
        $semula = [$this->versi($this->mahasiswa), $this->versi($dosen)];

        $this->catatAktivitas();

        $this->assertNotSame($semula[0], $this->versi($this->mahasiswa));
        $this->assertNotSame($semula[1], $this->versi($dosen));
    }

    public function test_notifikasi_hanya_mengubah_penanda_penerimanya(): void
    {
        $lain = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $semula = [$this->versi($this->mahasiswa), $this->versi($lain)];

        $this->beriNotifikasi($this->mahasiswa);

        $sesudahKirim = [$this->versi($this->mahasiswa), $this->versi($lain)];
        $this->assertNotSame($semula[0], $sesudahKirim[0]);
        $this->assertSame($semula[1], $sesudahKirim[1]);

        $this->mahasiswa->unreadNotifications()->update(['read_at' => now()]);

        $this->assertNotSame($sesudahKirim[0], $this->versi($this->mahasiswa));
        $this->assertSame($semula[1], $this->versi($lain));
    }

    public function test_pemeriksaan_tidak_membuka_sesi_dan_tidak_membocorkan_data(): void
    {
        $this->freezeTime();
        $this->catatAktivitas();

        $jawaban = $this->getJson(app(PenandaPerubahanService::class)->alamat($this->mahasiswa));

        $jawaban->assertExactJson([
            'versi' => app(PenandaPerubahanService::class)->versi($this->mahasiswa->id),
            'waktu' => now()->getTimestampMs(),
        ]);
        $this->assertEmpty($jawaban->headers->getCookies());
    }

    public function test_halaman_membawa_alamat_dan_penanda_terkini(): void
    {
        $this->freezeTime();
        $penanda = app(PenandaPerubahanService::class);

        $this->actingAs($this->mahasiswa)->get('/profil')
            ->assertOk()
            ->assertSee('data-pembaruan="'.e($penanda->alamat($this->mahasiswa)).'"', false)
            ->assertSee('data-versi="'.$penanda->versi($this->mahasiswa->id).'"', false)
            ->assertSee('data-waktu="'.now()->getTimestampMs().'"', false)
            ->assertSee('data-jam-berjalan', false);
    }
}

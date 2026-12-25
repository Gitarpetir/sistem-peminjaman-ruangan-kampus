<?php

namespace Tests\Feature\Pj;

use App\Models\Kelas;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\User;
use Illuminate\Support\Collection;
use Tests\Feature\Jadwal\JadwalTestCase;

class HalamanPjMahasiswaTest extends JadwalTestCase
{
    private const PENGAJUAN = '/mahasiswa/pengajuan-pj';

    private const KELAS = '/mahasiswa/mata-kuliah';

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mahasiswa = $this->masukSebagai(User::ROLE_MAHASISWA);
    }

    private function tugaskan(User $mahasiswa, ?Kelas $kelas = null): PenugasanPj
    {
        return PenugasanPj::create([
            'kelas_id' => ($kelas ?? $this->kelas)->id, 'mahasiswa_id' => $mahasiswa->id, 'mulai_pada' => now(), 'aktif' => 1,
        ]);
    }

    private function jadwalkan(array $ubahan = []): void
    {
        $this->actingAs($this->admin);
        $this->buatJadwal($ubahan);
        $this->actingAs($this->mahasiswa);
    }

    private function daftar(string $isian = ''): Collection
    {
        return $this->get(self::PENGAJUAN.$isian)->assertOk()->viewData('daftar')->getCollection();
    }

    public function test_halaman_hanya_untuk_mahasiswa(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_DOSEN] as $peran) {
            $this->masukSebagai($peran);
            $this->get(self::KELAS)->assertForbidden();
            $this->get(self::PENGAJUAN)->assertForbidden();
        }
        auth()->logout();
        $this->get(self::KELAS)->assertRedirectToRoute('login');
    }

    public function test_menu_dan_halaman_mengikuti_penugasan_aktif(): void
    {
        $this->get(self::KELAS)->assertRedirect(self::PENGAJUAN);
        $this->get(self::PENGAJUAN)->assertOk()->assertSee('Jadi PJ')->assertDontSee('Mata kuliah saya');

        $penugasan = $this->tugaskan($this->mahasiswa);
        $this->get(self::KELAS)->assertOk()->assertSee(['Mata kuliah saya', 'Basis Data, Paralel 1', 'Belum ada pertemuan mendatang.']);

        $this->from(self::KELAS)->post("/mahasiswa/penugasan-pj/{$penugasan->id}/mundur", ['konfirmasi' => 1])
            ->assertRedirect(self::PENGAJUAN)->assertSessionHas('success');
        $this->get(self::KELAS)->assertRedirect(self::PENGAJUAN);
    }

    public function test_mundur_dari_satu_kelas_tetap_di_halaman_kelas_lain(): void
    {
        $lain = $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2');
        $penugasan = $this->tugaskan($this->mahasiswa);
        $this->tugaskan($this->mahasiswa, $lain);

        $this->post("/mahasiswa/penugasan-pj/{$penugasan->id}/mundur")->assertSessionHasErrors('konfirmasi');
        $this->post("/mahasiswa/penugasan-pj/{$penugasan->id}/mundur", ['konfirmasi' => 1])->assertRedirect(self::KELAS);
        $this->get(self::KELAS)->assertSee('Basis Data, Paralel 2')->assertDontSee('Basis Data, Paralel 1');
        $this->post("/mahasiswa/penugasan-pj/{$penugasan->id}/mundur", ['konfirmasi' => 1])->assertSessionHas('error');
    }

    public function test_menampilkan_empat_pertemuan_mendatang_kuliah_dan_praktikum_kelas_sendiri(): void
    {
        $lain = $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2');
        $this->jadwalkan();
        $this->jadwalkan([
            'jenis_kegiatan' => 'praktikum', 'mata_kuliah_id' => $this->praktikum->id, 'hari' => 3,
            'ruangan_id' => $this->ruangan('Laboratorium Big Data')->id, 'jam_mulai' => '16:00', 'jam_selesai' => '18:00',
        ]);
        $this->jadwalkan(['kelas_id' => $lain->id, 'ruangan_id' => $this->ruangan('A13')->id]);
        $this->tugaskan($this->mahasiswa);
        $this->tugaskan(User::factory()->create(), $lain);
        $this->pindahWaktu('2026-08-24 09:40');

        $daftar = $this->get(self::KELAS)->assertOk()->assertDontSee('Paralel 2')->viewData('daftar');

        $this->assertCount(1, $daftar);
        $this->assertSame(
            ['2026-08-26 Praktikum Basis Data', '2026-08-31 Basis Data', '2026-09-02 Praktikum Basis Data', '2026-09-07 Basis Data'],
            $daftar[0]['pertemuan']->map(fn (array $kegiatan) => "{$kegiatan['tanggal']} {$kegiatan['mata_kuliah']}")->values()->all(),
        );
    }

    public function test_hanya_kelas_teori_semester_aktif_tanpa_pj_yang_ditawarkan(): void
    {
        $terisi = $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2');
        $this->tugaskan(User::factory()->create(), $terisi);
        $this->buatKelas($this->praktikum, 'Praktikum');
        $web = $this->buatKelas($this->buatMataKuliah('TI103', 'Pemrograman Web', 3), 'Paralel 1');

        $this->assertSame([$this->kelas->id, $web->id], $this->daftar()->modelKeys());
        $this->assertSame([$web->id], $this->daftar('?q=web')->modelKeys());
        $this->assertSame([$this->kelas->id], $this->daftar('?q=TI101')->modelKeys());
        $this->assertSame([], $this->daftar('?q=%25')->modelKeys());
        $this->get(self::PENGAJUAN.'?q=zzz')->assertSee('Tidak ada kelas yang cocok');

        $this->semester->update(['aktif' => null]);
        $this->get(self::PENGAJUAN)->assertSee('Belum ada semester aktif');
    }

    public function test_mengajukan_dan_membatalkan_dari_halaman(): void
    {
        $saingan = User::factory()->create(['name' => 'Nama Rahasia']);
        PengajuanPj::create(['kelas_id' => $this->kelas->id, 'mahasiswa_id' => $saingan->id, 'status' => 'menunggu']);

        $this->get(self::PENGAJUAN)->assertSee(['Belum ada PJ', '1 mahasiswa', 'Ajukan diri'])->assertDontSee('Nama Rahasia');
        $this->from(self::PENGAJUAN)->post("/mahasiswa/kelas/{$this->kelas->id}/pengajuan-pj")
            ->assertRedirect(self::PENGAJUAN)->assertSessionHas('success');
        $pengajuan = PengajuanPj::where('mahasiswa_id', $this->mahasiswa->id)->sole();

        $this->get(self::PENGAJUAN)->assertSee([route('mahasiswa.pj.batalkan', $pengajuan), 'Pengajuanmu (1)'])
            ->assertDontSee(route('mahasiswa.pj.ajukan', $this->kelas));
        $this->from(self::PENGAJUAN)->post(route('mahasiswa.pj.batalkan', $pengajuan))->assertSessionHas('success');
        $this->from(self::PENGAJUAN)->post(route('mahasiswa.pj.batalkan', $pengajuan))->assertRedirect(self::PENGAJUAN)->assertSessionHas('error');
        $this->get(self::PENGAJUAN)->assertSee(route('mahasiswa.pj.ajukan', $this->kelas));
    }

    public function test_pengajuanmu_hanya_berisi_milik_sendiri_dengan_alasan_penolakan(): void
    {
        $buat = fn (User $mahasiswa, string $status, ?string $alasan = null) => PengajuanPj::create([
            'kelas_id' => $this->kelas->id, 'mahasiswa_id' => $mahasiswa->id, 'status' => $status, 'alasan' => $alasan,
        ]);
        $menunggu = $buat($this->mahasiswa, 'menunggu');
        $ditolak = $buat($this->mahasiswa, 'ditolak', 'Kelas sudah penuh.');
        $buat(User::factory()->create(), 'ditolak', 'Alasan orang lain.');

        $this->assertSame([$menunggu->id, $ditolak->id], $this->daftar('?tab=saya')->modelKeys());
        $this->get(self::PENGAJUAN.'?tab=saya')->assertSee(['Kelas sudah penuh.', 'Ditolak'])->assertDontSee('Alasan orang lain.');
    }
}

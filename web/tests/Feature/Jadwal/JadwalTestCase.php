<?php

namespace Tests\Feature\Jadwal;

use App\Models\JadwalUtama;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Ruangan\RuanganTestCase;

abstract class JadwalTestCase extends RuanganTestCase
{
    protected const URL = '/admin/jadwal';

    protected User $admin;

    protected Semester $semester;

    protected Kelas $kelas;

    protected MataKuliah $praktikum;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pindahWaktu('2026-08-10 09:00');
        $this->admin = $this->masukSebagai(User::ROLE_ADMIN);
        $this->semester = Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil', 'aktif' => 1,
            'tanggal_mulai' => '2026-08-24', 'tanggal_selesai' => '2026-12-18',
        ]);
        $teori = $this->buatMataKuliah('TI101', 'Basis Data', 2);
        $this->praktikum = $this->buatMataKuliah('TI102', 'Praktikum Basis Data', 1, $teori);
        $this->kelas = $this->buatKelas($teori, 'Paralel 1');
    }

    protected function pindahWaktu(string $waktu): void
    {
        $this->travelTo(Carbon::parse($waktu, 'Asia/Makassar'));
    }

    protected function buatMataKuliah(string $kode, string $nama, int $sks, ?MataKuliah $teori = null): MataKuliah
    {
        return MataKuliah::create([
            'kode' => $kode, 'nama' => $nama, 'sks' => $sks, 'kategori' => 'wajib',
            'jenis' => $teori ? 'praktikum' : 'teori', 'teori_id' => $teori?->id,
        ]);
    }

    protected function buatKelas(MataKuliah $mataKuliah, string $nama): Kelas
    {
        return Kelas::create(['semester_id' => $this->semester->id, 'mata_kuliah_id' => $mataKuliah->id, 'nama' => $nama]);
    }

    protected function ruangan(string $nama): Ruangan
    {
        return Ruangan::where('nama', $nama)->firstOrFail();
    }

    protected function isian(array $ubahan = []): array
    {
        return [
            'kelas_id' => $this->kelas->id,
            'jenis_kegiatan' => 'kuliah',
            'ruangan_id' => $this->ruangan('A12')->id,
            'hari' => 1,
            'jam_mulai' => '08:00',
            ...$ubahan,
        ];
    }

    protected function simpan(array $ubahan = []): TestResponse
    {
        return $this->postJson(self::URL, $this->isian($ubahan));
    }

    protected function buatJadwal(array $ubahan = []): JadwalUtama
    {
        return JadwalUtama::findOrFail($this->simpan($ubahan)->assertCreated()->json('id'));
    }

    protected function ubah(JadwalUtama $jadwal, array $ubahan = []): TestResponse
    {
        return $this->putJson(self::URL."/{$jadwal->id}", $this->isian($ubahan));
    }

    protected function tanggalPertemuan(JadwalUtama $jadwal): array
    {
        return $jadwal->pertemuan()->orderBy('nomor_pertemuan')->get()
            ->mapWithKeys(fn ($pertemuan) => [$pertemuan->nomor_pertemuan => $pertemuan->tanggal->format('Y-m-d')])
            ->all();
    }

    protected function pinjam(string $status, string $tanggal, string $mulai, string $selesai, string $ruangan = 'A12'): Peminjaman
    {
        return Peminjaman::create([
            'pemohon_id' => User::factory()->create()->id, 'ruangan_id' => $this->ruangan($ruangan)->id,
            'tanggal' => $tanggal, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai,
            'keperluan' => 'Rapat himpunan', 'status' => $status,
        ]);
    }
}

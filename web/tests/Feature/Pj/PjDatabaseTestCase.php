<?php

namespace Tests\Feature\Pj;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Semester;
use App\Models\User;
use App\Services\PenugasanPjService;
use Tests\Feature\Auth\AuthDatabaseTestCase;

abstract class PjDatabaseTestCase extends AuthDatabaseTestCase
{
    protected PenugasanPjService $pj;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pj = app(PenugasanPjService::class);
        User::factory()->admin()->create(['id' => 1]);
        User::factory()->create(['id' => 2]);
        User::factory()->create(['id' => 3]);
        User::factory()->dosen()->create(['id' => 4]);
        User::factory()->admin()->create(['id' => 5, 'username' => 'admin-uji']);

        foreach ([
            [1, '2026/2027', 'ganjil', '2026-08-24', '2026-12-18'],
            [2, '2026/2027', 'genap', '2027-02-01', '2027-06-18'],
            [3, '2027/2028', 'ganjil', '2027-08-23', '2027-12-17'],
        ] as [$id, $tahun, $jenis, $mulai, $selesai]) {
            Semester::forceCreate([
                'id' => $id, 'tahun_akademik' => $tahun, 'jenis' => $jenis,
                'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai,
                'aktif' => $id === 1 ? 1 : null,
            ]);
        }
        $teori = MataKuliah::create([
            'kode' => 'TI101', 'nama' => 'Basis Data', 'sks' => 3,
            'jenis' => 'teori', 'kategori' => 'wajib',
        ]);
        foreach ([[11, 1, 'A'], [12, 1, 'B'], [21, 2, 'A']] as [$id, $semester, $nama]) {
            Kelas::forceCreate([
                'id' => $id, 'semester_id' => $semester, 'mata_kuliah_id' => $teori->id, 'nama' => $nama,
            ]);
        }
    }

    protected function masuk(int $id): void
    {
        $this->actingAs(User::findOrFail($id));
    }

    protected function ajukan(int $user, int $kelas = 11): int
    {
        $this->masuk($user);

        return $this->pj->ajukan($kelas);
    }

    protected function praktikum(MataKuliah $teori): MataKuliah
    {
        return MataKuliah::create([
            'kode' => 'TI101P', 'nama' => 'Praktikum Basis Data', 'sks' => 1,
            'jenis' => 'praktikum', 'kategori' => 'wajib', 'teori_id' => $teori->id,
        ]);
    }

    protected function kelasPraktikumTerpisah(): Kelas
    {
        $teori = Kelas::findOrFail(11);
        $praktikum = $this->praktikum($teori->mataKuliah);

        return $praktikum->kelas()->create(['semester_id' => $teori->semester_id, 'nama' => 'A']);
    }
}

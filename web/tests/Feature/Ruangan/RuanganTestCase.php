<?php

namespace Tests\Feature\Ruangan;

use App\Models\Fasilitas;
use App\Models\Ruangan;
use App\Models\User;
use Tests\Feature\Auth\AuthDatabaseTestCase;

abstract class RuanganTestCase extends AuthDatabaseTestCase
{
    private const FASILITAS_KELAS = ['TV', 'AC', 'Kursi Lipat', 'Meja Dosen', 'Papan Tulis'];

    private const KAPASITAS_KELAS = ['A12' => 40, 'A13' => 40, 'A14' => 75, 'A15' => 40, 'A16' => 40];

    private const KAPASITAS_LABORATORIUM = [
        'Laboratorium Big Data' => 50,
        'Laboratorium Manajemen Teknologi Informasi' => 40,
        'Laboratorium Komputer Dasar' => 40,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->buatRuanganKelas();
        $this->buatLaboratorium();
    }

    protected function masukSebagai(string $role, bool $aktif = true): User
    {
        $user = new User(User::factory()->raw(['role' => $role, 'is_active' => $aktif]));
        $user->save();
        $this->actingAs($user);

        return $user;
    }

    private function buatRuanganKelas(): void
    {
        $fasilitas = array_map(
            fn (string $nama) => Fasilitas::create(['nama' => $nama])->id,
            self::FASILITAS_KELAS,
        );

        foreach (self::KAPASITAS_KELAS as $nama => $kapasitas) {
            Ruangan::create(['kode' => $nama, 'nama' => $nama, 'jenis' => 'kelas', 'kapasitas' => $kapasitas])
                ->fasilitas()
                ->attach($fasilitas);
        }
    }

    private function buatLaboratorium(): void
    {
        foreach (self::KAPASITAS_LABORATORIUM as $nama => $kapasitas) {
            Ruangan::create([
                'nama' => $nama,
                'jenis' => 'laboratorium',
                'kapasitas' => $kapasitas,
                'jumlah_komputer' => $kapasitas,
            ]);
        }
    }
}

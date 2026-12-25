<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use Illuminate\Database\Seeder;

class FasilitasSeeder extends Seeder
{
    public const RUANG_KELAS = ['TV', 'AC', 'Kursi lipat', 'Meja dosen', 'Papan tulis'];

    public function run(): void
    {
        foreach (self::RUANG_KELAS as $nama) {
            Fasilitas::firstOrCreate(['nama' => $nama]);
        }
    }
}

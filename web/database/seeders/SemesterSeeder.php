<?php

namespace Database\Seeders;

use App\Models\Semester;
use Illuminate\Database\Seeder;

class SemesterSeeder extends Seeder
{
    public function run(): void
    {
        if (Semester::where('aktif', 1)->exists()) {
            return;
        }

        Semester::firstOrCreate(
            ['tahun_akademik' => '2026/2027', 'jenis' => 'ganjil'],
            ['tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-01-31', 'aktif' => 1],
        );
    }
}

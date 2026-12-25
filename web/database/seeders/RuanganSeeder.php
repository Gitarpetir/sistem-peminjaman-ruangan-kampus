<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use App\Models\Ruangan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RuanganSeeder extends Seeder
{
    private const KELAS = ['A12' => 40, 'A13' => 40, 'A14' => 75, 'A15' => 40, 'A16' => 40];

    private const LABORATORIUM = [
        'Laboratorium Big Data' => 50,
        'Laboratorium Manajemen Teknologi Informasi' => 40,
        'Laboratorium Komputer Dasar' => 40,
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $fasilitas = Fasilitas::whereIn('nama', FasilitasSeeder::RUANG_KELAS)->pluck('id');

            foreach (self::KELAS as $kode => $kapasitas) {
                if (Ruangan::where('kode', $kode)->orWhere('nama', $kode)->exists()) {
                    continue;
                }

                Ruangan::create([
                    'kode' => $kode,
                    'nama' => $kode,
                    'jenis' => 'kelas',
                    'kapasitas' => $kapasitas,
                ])->fasilitas()->attach($fasilitas);
            }

            foreach (self::LABORATORIUM as $nama => $kapasitas) {
                Ruangan::firstOrCreate(['nama' => $nama], [
                    'jenis' => 'laboratorium',
                    'kapasitas' => $kapasitas,
                    'jumlah_komputer' => $kapasitas,
                ]);
            }
        });
    }
}

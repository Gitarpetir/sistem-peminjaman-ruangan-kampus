<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use App\Models\Ruangan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RuanganSeeder extends Seeder
{
    private const FASILITAS_KELAS = ['TV', 'AC', 'Kursi Lipat', 'Meja Dosen', 'Papan Tulis'];

    private const RUANGAN = [
        ['kode' => 'A12', 'nama' => 'A12', 'jenis' => 'kelas', 'kapasitas' => 40, 'jumlah_komputer' => 0],
        ['kode' => 'A13', 'nama' => 'A13', 'jenis' => 'kelas', 'kapasitas' => 40, 'jumlah_komputer' => 0],
        ['kode' => 'A14', 'nama' => 'A14', 'jenis' => 'kelas', 'kapasitas' => 75, 'jumlah_komputer' => 0],
        ['kode' => 'A15', 'nama' => 'A15', 'jenis' => 'kelas', 'kapasitas' => 40, 'jumlah_komputer' => 0],
        ['kode' => 'A16', 'nama' => 'A16', 'jenis' => 'kelas', 'kapasitas' => 40, 'jumlah_komputer' => 0],
        ['kode' => null, 'nama' => 'Laboratorium Big Data', 'jenis' => 'laboratorium', 'kapasitas' => 50, 'jumlah_komputer' => 50],
        ['kode' => null, 'nama' => 'Laboratorium Manajemen Teknologi Informasi', 'jenis' => 'laboratorium', 'kapasitas' => 40, 'jumlah_komputer' => 40],
        ['kode' => null, 'nama' => 'Laboratorium Komputer Dasar', 'jenis' => 'laboratorium', 'kapasitas' => 40, 'jumlah_komputer' => 40],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $fasilitasKelas = $this->buatFasilitasKelas();

            foreach (self::RUANGAN as $data) {
                if ($this->sudahAda($data)) {
                    continue;
                }

                $ruangan = Ruangan::create([...$data, 'is_aktif' => true]);

                if ($ruangan->jenis === 'kelas') {
                    $ruangan->fasilitas()->attach($fasilitasKelas);
                }
            }
        });
    }

    private function buatFasilitasKelas(): array
    {
        return array_map(
            fn (string $nama) => Fasilitas::firstOrCreate(['nama' => $nama])->id,
            self::FASILITAS_KELAS,
        );
    }

    private function sudahAda(array $data): bool
    {
        return Ruangan::query()
            ->where('nama', $data['nama'])
            ->when($data['kode'], fn ($query, $kode) => $query->orWhere('kode', $kode))
            ->exists();
    }
}

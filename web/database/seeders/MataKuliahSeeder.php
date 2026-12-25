<?php

namespace Database\Seeders;

use App\Models\MataKuliah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MataKuliahSeeder extends Seeder
{
    private const AWALAN_PRAKTIKUM = 'Praktikum ';

    private const WAJIB = [
        1 => [
            ['HULM1151', 'Bahasa Inggris I', 2],
            ['HULM1115', 'Pengantar Lingkungan Lahan Basah', 2],
            ['STI1101', 'Aljabar Linier', 3],
            ['STI1102', 'Kalkulus', 3],
            ['STI1103', 'Berpikir Komputasional', 2],
            ['STI1104', 'Arsitektur dan Organisasi Komputer', 3],
            ['STI1105', 'Pemrograman I', 2],
            ['STI1206', 'Praktikum Pemrograman I', 1],
        ],
        2 => [
            ['HULM1252', 'Bahasa Inggris II', 2],
            ['STI2107', 'Matematika Diskrit', 3],
            ['STI2108', 'Etika Profesi TI', 3],
            ['STI2109', 'Sistem Operasi', 3],
            ['STI2110', 'Basis Data I', 2],
            ['STI2211', 'Praktikum Basis Data I', 1],
            ['STI2112', 'Pemrograman Web I', 2],
            ['STI2213', 'Praktikum Pemrograman Web I', 1],
            ['STI2114', 'Algoritma dan Struktur Data', 2],
            ['STI2215', 'Praktikum Algoritma dan Struktur Data', 1],
        ],
        3 => [
            ['STI3116', 'Statistika dan Probabilitas', 3],
            ['STI3117', 'Interaksi Manusia Komputer', 3],
            ['STI3118', 'Geoinformatika', 3],
            ['STI3119', 'Analisis dan Perancangan Sistem', 3],
            ['STI3120', 'Jaringan Komputer dan Komunikasi Data', 2],
            ['STI3221', 'Praktikum Jaringan Komputer dan Komunikasi Data', 1],
            ['STI3122', 'Pemrograman II', 2],
            ['STI3223', 'Praktikum Pemrograman II', 1],
            ['STI3124', 'Basis Data II', 2],
            ['STI3225', 'Praktikum Basis Data II', 1],
        ],
        4 => [
            ['HULM1251', 'Kewirausahaan', 2],
            ['STI4126', 'Keterampilan Berkomunikasi', 3],
            ['STI4127', 'Administrasi Sistem dan Jaringan', 3],
            ['STI4128', 'Keamanan Siber', 3],
            ['STI4129', 'Rekayasa Perangkat Lunak', 3],
            ['STI4130', 'Pemrograman Mobile', 2],
            ['STI4231', 'Praktikum Pemrograman Mobile', 1],
            ['STI4132', 'Pemrograman Web II', 2],
            ['STI4233', 'Praktikum Pemrograman Web II', 1],
        ],
        5 => [
            ['HULM1171', 'Pancasila', 2],
            ['STI5134', 'Layanan dan Sistem Virtual', 3],
            ['STI5135', 'Kecerdasan Bisnis', 3],
            ['STI5136', 'Manajemen Proyek TI', 3],
            ['STI5137', 'Metodologi Penelitian', 2],
        ],
        6 => [
            ['HULM1152', 'Bahasa Indonesia', 3],
            ['HULM1272', 'Kewarganegaraan', 2],
            ['STI6138', 'Komputasi Awan', 3],
            ['STI6139', 'Integrasi Sistem', 3],
            ['STI6140', 'Pengujian dan Penjaminan Kualitas Perangkat Lunak', 3],
            ['STI6141', 'Desain Pengalaman Pengguna', 3],
        ],
        7 => [
            ['HULM1161', 'Agama', 3],
            ['STI7142', 'Praktik Kerja Lapangan', 3],
            ['STI7143', 'Pra Skripsi', 2],
        ],
        8 => [
            ['STI8144', 'Skripsi', 6],
        ],
    ];

    private const OPSI = [
        'konsentrasi_mti' => [
            ['STI5445', 'Manajemen Layanan Teknologi Informasi', 3],
            ['STI5446', 'Manajemen Resiko Teknologi Informasi', 3],
            ['STI6447', 'Arsitektur Enterprise', 3],
            ['STI7448', 'Manajemen Keamanan Informasi', 3],
            ['STI7449', 'Audit Teknologi Informasi', 3],
        ],
        'konsentrasi_big_data' => [
            ['STI5550', 'Data Analitik', 3],
            ['STI5551', 'Visualisasi Data', 3],
            ['STI6552', 'Pembelajaran Mesin I', 3],
            ['STI7553', 'Internet of Things', 3],
            ['STI7554', 'Pembelajaran Mesin II', 3],
        ],
        'pilihan' => [
            ['STI7355', 'Jaringan Nirkabel', 3],
            ['STI7356', 'Pengembangan Aplikasi Game', 3],
            ['STI7357', 'Pengolahan Citra Digital', 3],
            ['STI8358', 'Blockchain', 3],
            ['STI8359', 'Augmented dan Virtual Reality', 3],
            ['STI8360', 'Sistem Tertanam', 3],
        ],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::WAJIB as $semester => $daftar) {
                $this->simpan($daftar, 'wajib', $semester);
            }

            foreach (self::OPSI as $kategori => $daftar) {
                $this->simpan($daftar, $kategori);
            }
        });
    }

    private function simpan(array $daftar, string $kategori, ?int $semester = null): void
    {
        $teori = [];

        foreach ($daftar as [$kode, $nama, $sks]) {
            $praktikum = Str::startsWith($nama, self::AWALAN_PRAKTIKUM);

            $mataKuliah = MataKuliah::updateOrCreate(['kode' => $kode], [
                'nama' => $nama,
                'sks' => $sks,
                'jenis' => $praktikum ? 'praktikum' : 'teori',
                'kategori' => $kategori,
                'semester_kurikulum' => $semester,
                'teori_id' => $praktikum ? $teori[Str::after($nama, self::AWALAN_PRAKTIKUM)] : null,
            ]);

            $teori[$nama] = $mataKuliah->id;
        }
    }
}

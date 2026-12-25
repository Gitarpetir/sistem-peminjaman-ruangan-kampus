<?php

namespace Tests\Feature\Database;

use App\Models\Fasilitas;
use App\Models\MataKuliah;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataMasterSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_dua_kali_tidak_menggandakan_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $sebelum = $this->isi();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($sebelum, $this->isi());
        $this->assertSame(
            [1, 5, 8, 68, 0],
            [Semester::count(), Fasilitas::count(), Ruangan::count(), MataKuliah::count(), User::count()],
        );
    }

    public function test_ruangan_sesuai_katalog(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals([365, 130, 8], [Ruangan::sum('kapasitas'), Ruangan::sum('jumlah_komputer'), Ruangan::where('is_aktif', true)->count()]);
        $this->assertSame(
            ['A12', 'A13', 'A14', 'A15', 'A16'],
            Ruangan::has('fasilitas', '=', 5)->orderBy('nama')->pluck('nama')->all(),
        );
        $this->assertSame(3, Ruangan::where('jenis', 'laboratorium')->whereNull('kode')->doesntHave('fasilitas')->count());
        $this->assertSame(75, Ruangan::firstWhere('kode', 'A14')->kapasitas);
        $this->assertSame(['Laboratorium Big Data'], Ruangan::where('kapasitas', '>=', 45)->where('jumlah_komputer', '>', 0)->pluck('nama')->all());
    }

    public function test_mata_kuliah_sesuai_kurikulum(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals(
            ['wajib' => 52, 'konsentrasi_mti' => 5, 'konsentrasi_big_data' => 5, 'pilihan' => 6],
            MataKuliah::selectRaw('kategori, count(*) as jumlah')->groupBy('kategori')->pluck('jumlah', 'kategori')->all(),
        );
        $this->assertEquals(123, MataKuliah::where('kategori', 'wajib')->sum('sks'));
        $this->assertEquals([1, 2, 3, 4, 5, 6, 7, 8], MataKuliah::where('kategori', 'wajib')->distinct()->orderBy('semester_kurikulum')->pluck('semester_kurikulum')->all());
        $this->assertSame(16, MataKuliah::where('kategori', '!=', 'wajib')->whereNull('semester_kurikulum')->count());
    }

    public function test_setiap_praktikum_terhubung_ke_teorinya(): void
    {
        $this->seed(DatabaseSeeder::class);

        $praktikum = MataKuliah::with('teori')->where('jenis', 'praktikum')->get();
        $this->assertCount(9, $praktikum);
        $praktikum->each(function (MataKuliah $mataKuliah) {
            $this->assertSame('Praktikum '.$mataKuliah->teori->nama, $mataKuliah->nama);
            $this->assertSame('teori', $mataKuliah->teori->jenis);
        });
        $this->assertSame('STI1105', $praktikum->firstWhere('kode', 'STI1206')->teori->kode);
        $this->assertSame(0, MataKuliah::where('jenis', 'teori')->whereNotNull('teori_id')->count());
    }

    public function test_semester_aktif_yang_sudah_ada_tidak_diganti(): void
    {
        $semester = Semester::create(['tahun_akademik' => '2026/2027', 'jenis' => 'genap', 'tanggal_mulai' => '2027-02-08', 'tanggal_selesai' => '2027-06-30', 'aktif' => 1]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame([$semester->id], Semester::pluck('id')->all());
    }

    public function test_perubahan_admin_pada_ruangan_dipertahankan(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ruangan = Ruangan::firstWhere('kode', 'A12');
        $ruangan->update(['nama' => 'Ruang A12', 'kapasitas' => 35, 'is_aktif' => false]);
        $ruangan->fasilitas()->detach();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, Ruangan::count());
        $this->assertSame(['Ruang A12', 35, false], array_values($ruangan->refresh()->only('nama', 'kapasitas', 'is_aktif')));
        $this->assertSame(0, $ruangan->fasilitas()->count());
    }

    private function isi(): array
    {
        return [
            Semester::orderBy('id')->get()->toArray(),
            Ruangan::with('fasilitas')->orderBy('id')->get()->toArray(),
            MataKuliah::orderBy('id')->get()->toArray(),
        ];
    }
}

<?php

namespace Tests\Feature\Ruangan;

use App\Models\Fasilitas;
use App\Models\Ruangan;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;

class DaftarRuanganTest extends RuanganTestCase
{
    private const URL = '/mahasiswa/ruangan';

    private const LAB = ['Laboratorium Big Data', 'Laboratorium Komputer Dasar', 'Laboratorium Manajemen Teknologi Informasi'];

    private function halamanRuangan(): array
    {
        return [self::URL, self::URL.'/'.Ruangan::value('id')];
    }

    public function test_pengunjung_harus_login(): void
    {
        foreach ($this->halamanRuangan() as $url) {
            $this->get($url)->assertRedirectToRoute('login');
        }
    }

    public function test_mahasiswa_dapat_melihat_ruangan(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);

        foreach ($this->halamanRuangan() as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_dosen_tidak_dapat_melihat_ruangan(): void
    {
        $this->masukSebagai(User::ROLE_DOSEN);

        foreach ($this->halamanRuangan() as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_mahasiswa_nonaktif_diarahkan_ke_login(): void
    {
        foreach ($this->halamanRuangan() as $url) {
            $this->masukSebagai(User::ROLE_MAHASISWA, aktif: false);
            $this->get($url)->assertRedirectToRoute('login');
        }
    }

    #[DataProvider('filter')]
    public function test_pencarian_dan_kombinasi_filter(array $filter, array $hasil): void
    {
        $filter['fasilitas'] = array_map(fn ($nama) => Fasilitas::where('nama', $nama)->value('id'), $filter['fasilitas'] ?? []);

        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->get(self::URL.'?'.http_build_query($filter))
            ->assertOk()
            ->assertViewHas('ruangans', fn ($ruangans) => $ruangans->pluck('nama')->all() === $hasil);
    }

    public static function filter(): array
    {
        $kelas = ['A12', 'A13', 'A14', 'A15', 'A16'];

        return [
            'tanpa filter' => [[], [...$kelas, ...self::LAB]],
            'formulir kosong' => [['q' => '', 'jenis' => '', 'kapasitas_min' => ''], [...$kelas, ...self::LAB]],
            'kode' => [['q' => 'a14'], ['A14']],
            'nama' => [['q' => 'big data'], ['Laboratorium Big Data']],
            'karakter pola dianggap teks biasa' => [['q' => '%'], []],
            'angka nol tetap dicari' => [['q' => '0'], []],
            'jenis' => [['jenis' => 'laboratorium'], self::LAB],
            'contoh FR-02 minimal 45' => [['kapasitas_min' => 45], ['A14', 'Laboratorium Big Data']],
            'contoh FR-02 minimal 45 dengan komputer' => [['kapasitas_min' => 45, 'komputer' => 1], ['Laboratorium Big Data']],
            'semua fasilitas harus ada' => [['fasilitas' => ['TV', 'AC'], 'kapasitas_min' => 50], ['A14']],
            'fasilitas dan komputer tidak ada yang cocok' => [['fasilitas' => ['TV'], 'komputer' => 1], []],
            'pencarian digabung jenis' => [['q' => 'komputer', 'jenis' => 'kelas'], []],
        ];
    }

    public function test_filter_fasilitas_tidak_menerima_ruangan_yang_hanya_memiliki_sebagian(): void
    {
        $tv = Fasilitas::firstWhere('nama', 'TV');
        $ac = Fasilitas::firstWhere('nama', 'AC');
        Ruangan::firstWhere('nama', 'A12')->fasilitas()->sync([$tv->id]);

        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->get(self::URL.'?'.http_build_query(['fasilitas' => [$tv->id, $ac->id]]))
            ->assertViewHas('ruangans', fn ($r) => $r->pluck('nama')->all() === ['A13', 'A14', 'A15', 'A16']);
    }

    public function test_pilihan_saringan_mengikuti_data_dan_saringan_aktif(): void
    {
        $tv = Fasilitas::firstWhere('nama', 'TV');
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->get(self::URL.'?'.http_build_query(['q' => '0', 'kapasitas_min' => 45, 'fasilitas' => [$tv->id], 'komputer' => 1]))
            ->assertOk()
            ->assertSee(['Minimal 45 orang', 'Minimal 50 orang', 'Minimal 75 orang', '2 fasilitas', 'Saring (3)'])
            ->assertSee('value="0"', false)
            ->assertSee('Tidak ada ruangan yang cocok');
        $this->get(self::URL)->assertDontSee('Minimal 45 orang')->assertDontSee('Saring (');
    }

    public function test_tautan_kembali_mempertahankan_pencarian(): void
    {
        $detail = self::URL.'/'.Ruangan::firstWhere('nama', 'A14')->id;
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->from(self::URL.'?q=A14')->get($detail)->assertViewHas('kembali', url(self::URL.'?q=A14'));
        $this->from('/mahasiswa')->get($detail)->assertViewHas('kembali', route('mahasiswa.ruangan.index'));
    }

    public function test_filter_tidak_valid_kembali_ke_daftar(): void
    {
        $this->masukSebagai(User::ROLE_MAHASISWA);
        foreach (['jenis=gudang', 'kapasitas_min=abc', 'kapasitas_min=0', 'q[]=a', 'fasilitas=TV', 'fasilitas[]=999', 'fasilitas[0][]=1'] as $query) {
            $this->get(self::URL.'?'.$query)->assertRedirect(self::URL);
        }
    }

    public function test_daftar_dan_detail_menampilkan_data_dan_status(): void
    {
        $a14 = Ruangan::firstWhere('nama', 'A14');
        $a14->update(['is_aktif' => false]);
        $this->masukSebagai(User::ROLE_MAHASISWA);

        $this->get(self::URL.'?q=A14')->assertOk()->assertSee('75 orang')->assertSee('Nonaktif');
        $this->get(self::URL."/$a14->id")->assertOk()
            ->assertSeeInOrder(['A14', '75 orang'])
            ->assertSee(['TV', 'AC', 'Kursi Lipat', 'Meja Dosen', 'Papan Tulis', 'Ruangan sedang nonaktif'])
            ->assertDontSee('Cek ketersediaan');
        $this->get(self::URL.'/'.Ruangan::firstWhere('nama', 'Laboratorium Big Data')->id)
            ->assertOk()->assertSee('50 unit')->assertDontSee('Kursi Lipat');
        $this->get(self::URL.'/999')->assertNotFound();
    }
}

<?php

namespace Tests\Feature\Jadwal;

use App\Models\JadwalUtama;
use App\Models\LogAktivitas;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class ImporJadwalTest extends JadwalTestCase
{
    private const HEADER = ['Kode Mata Kuliah', 'Kelas', 'Jenis Kegiatan', 'Ruangan', 'Hari', 'Jam Mulai', 'Jam Selesai'];

    private const KULIAH = ['TI101', 'Paralel 1', 'Kuliah', 'A12', 'Senin', '08:00', ''];

    private const PRAKTIKUM = ['TI102', 'Paralel 1', 'Praktikum', 'Laboratorium Big Data', 'Jumat', '16:00', '18:00'];

    private function berkas(array $baris, array $header = self::HEADER): UploadedFile
    {
        $buku = new Spreadsheet;
        $buku->getActiveSheet()->fromArray([$header, ...$baris], null, 'A1', true);

        return $this->keBerkas($buku);
    }

    private function keBerkas(Spreadsheet $buku): UploadedFile
    {
        $aliran = fopen('php://memory', 'w+b');
        (new Writer($buku))->setPreCalculateFormulas(false)->save($aliran);
        rewind($aliran);
        $berkas = UploadedFile::fake()->createWithContent('jadwal.xlsx', stream_get_contents($aliran));
        fclose($aliran);
        $buku->disconnectWorksheets();

        return $berkas;
    }

    private function impor(array $baris): TestResponse
    {
        return $this->postJson(self::URL.'/impor', ['semester_id' => $this->semester->id, 'file' => $this->berkas($baris)]);
    }

    private function pastikanTidakAdaDataTersimpan(): void
    {
        $this->assertSame(0, JadwalUtama::withTrashed()->count());
        $this->assertSame(0, Pertemuan::count());
        $this->assertSame(0, LogAktivitas::count());
    }

    public function test_template_dapat_diisi_dan_diimpor_kembali(): void
    {
        $respons = $this->get(self::URL.'/template')->assertOk()->assertDownload('template-jadwal.xlsx');
        $berkas = UploadedFile::fake()->createWithContent('t.xlsx', $respons->getContent());
        $buku = (new Reader)->load($berkas->getPathname());
        $lembar = $buku->getSheetByName('Jadwal');
        $referensi = $buku->getSheetByName('Referensi');

        $this->assertSame(self::HEADER, $lembar->rangeToArray('A1:G1')[0]);
        $this->assertSame(['TI101', 'Basis Data', 'Paralel 1', null, 'A12'], $referensi->rangeToArray('A9:E9')[0]);
        $this->assertSame('"Kuliah,Praktikum"', $lembar->getDataValidation('C2')->getFormula1());
        $this->assertStringContainsString('$E$9:$E$16', $lembar->getDataValidation('D2')->getFormula1());

        $lembar->fromArray(self::KULIAH, null, 'A2');
        $this->postJson(self::URL.'/impor', ['semester_id' => $this->semester->id, 'file' => $this->keBerkas($buku)])
            ->assertCreated()->assertJson(['jumlah' => 1]);
    }

    public function test_impor_membuat_jadwal_pertemuan_dan_log(): void
    {
        $this->impor([self::KULIAH, array_fill(0, 7, null), self::PRAKTIKUM])->assertCreated()->assertJson(['jumlah' => 2]);

        [$kuliah, $praktikum] = JadwalUtama::orderBy('id')->get();
        $this->assertSame(['08:00:00', '09:40:00', 1], [$kuliah->jam_mulai, $kuliah->jam_selesai, $kuliah->hari]);
        $this->assertSame([$this->praktikum->id, $this->kelas->id, 5], [$praktikum->mata_kuliah_id, $praktikum->kelas_id, $praktikum->hari]);
        $this->assertSame(34, Pertemuan::count());
        $this->assertSame(2, LogAktivitas::where('jenis_tindakan', 'jadwal.dibuat')->count());
        $this->assertSame(2, LogAktivitas::where('jenis_tindakan', 'jadwal.diimpor')->sole()->data['jumlah']);
    }

    public function test_penulisan_yang_umum_di_excel_diterima(): void
    {
        $this->impor([
            ['ti101', 'paralel 1', 'KULIAH', 'a12', 'senin', 8 / 24, '09.40'],
            ['TI101', 'Paralel  1', 'praktikum', 'laboratorium big data', "Jum'at", '16.00', '18:00:00'],
            ['TI101', 'Paralel 1', 'Kuliah', 'A13', 'Rabu', 8.3, 10.1],
        ])->assertCreated();

        $this->assertSame(['08:00:00', '16:00:00', '08:30:00'], JadwalUtama::orderBy('id')->pluck('jam_mulai')->all());
        $this->assertSame($this->praktikum->id, JadwalUtama::orderBy('id')->skip(1)->first()->mata_kuliah_id);
    }

    public function test_seluruh_kesalahan_isian_dilaporkan_per_baris(): void
    {
        $this->impor([
            self::KULIAH,
            ['XX999', 'Paralel 1', 'Kuliah', 'A99', 'Minggu', 'pagi', ''],
            ['TI101', 'Paralel 9', 'Seminar', 'A12', 'Senin', '25:00', '26:00'],
            ['TI102', 'Paralel 1', 'Kuliah', 'A12', 'Selasa', '08:00', ''],
            ['TI101', 'Paralel 1', 'Kuliah', 'A12', 'Rabu', '08:00', '10:30'],
            ['TI102', 'Paralel 1', 'Praktikum', 'A12', 'Kamis', '08:00', ''],
            ['', '', '', 'A12', '', '', ''],
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'baris.3.kode_mata_kuliah', 'baris.3.ruangan', 'baris.3.hari', 'baris.3.jam_mulai',
            'baris.4.kelas', 'baris.4.jenis_kegiatan', 'baris.4.jam_mulai', 'baris.4.jam_selesai',
            'baris.5.kode_mata_kuliah',
            'baris.6.jam_selesai',
            'baris.7.jam_selesai',
            'baris.8.kode_mata_kuliah', 'baris.8.kelas', 'baris.8.jenis_kegiatan', 'baris.8.hari', 'baris.8.jam_mulai',
        ])->assertJsonMissingValidationErrors(['baris.2.kode_mata_kuliah', 'baris.2.jam_mulai']);

        $this->pastikanTidakAdaDataTersimpan();
    }

    public function test_bentrok_antarbaris_dan_aturan_ruangan_membatalkan_semua(): void
    {
        $this->buatKelas($this->kelas->mataKuliah, 'Paralel 2');

        $respons = $this->impor([
            self::KULIAH,
            ['TI101', 'Paralel 2', 'Kuliah', 'A12', 'Senin', '09:00', ''],
            ['TI101', 'Paralel 1', 'Praktikum', 'Laboratorium Big Data', 'Senin', '09:00', '11:00'],
            ['TI101', 'Paralel 2', 'Kuliah', 'A13', 'Sabtu', '08:00', ''],
            ['TI101', 'Paralel 2', 'Kuliah', 'A13', 'Senin', '17:00', ''],
        ])->assertUnprocessable()->assertJsonValidationErrors(['baris.3.jam_mulai', 'baris.4.jam_mulai', 'baris.5.hari', 'baris.6.jam_mulai']);

        $this->assertStringContainsString('Basis Data (Paralel 1) di A12 pukul 08:00–09:40 pada 17 tanggal, mulai 24 Agustus 2026', $respons->json('errors')['baris.3.jam_mulai'][0]);
        $this->pastikanTidakAdaDataTersimpan();
    }

    public function test_impor_ditolak_jika_bentrok_dengan_jadwal_tersimpan(): void
    {
        $this->buatJadwal();

        $this->impor([self::PRAKTIKUM, self::KULIAH])->assertUnprocessable()->assertJsonValidationErrors('baris.3.jam_mulai');
        $this->assertSame(1, JadwalUtama::count());
        $this->assertSame(17, Pertemuan::count());
    }

    public static function berkasTidakSah(): array
    {
        return [
            'bukan excel' => [fn (self $tes) => UploadedFile::fake()->createWithContent('palsu.xlsx', 'bukan Excel')],
            'csv' => [fn (self $tes) => UploadedFile::fake()->create('data.csv')],
            'terlalu besar' => [fn (self $tes) => UploadedFile::fake()->create('besar.xlsx', 2049)],
            'kosong' => [fn (self $tes) => $tes->berkas([])],
            'header tertukar' => [fn (self $tes) => $tes->berkas([self::KULIAH], array_reverse(self::HEADER))],
            'kolom tambahan' => [fn (self $tes) => $tes->berkas([[...self::KULIAH, 'x']])],
            'melebihi batas baris' => [fn (self $tes) => $tes->berkas([...array_fill(0, 300, array_fill(0, 7, null)), self::KULIAH])],
            'formula' => [fn (self $tes) => $tes->berkas([['TI101', 'Paralel 1', 'Kuliah', '=1+1', 'Senin', '08:00', '']])],
        ];
    }

    #[DataProvider('berkasTidakSah')]
    public function test_berkas_tidak_sah_ditolak(callable $berkas): void
    {
        $this->postJson(self::URL.'/impor', ['semester_id' => $this->semester->id, 'file' => $berkas($this)])->assertUnprocessable();
        $this->pastikanTidakAdaDataTersimpan();
    }

    public function test_semester_wajib_dipilih(): void
    {
        $this->postJson(self::URL.'/impor', ['file' => $this->berkas([self::KULIAH])])->assertJsonValidationErrors('semester_id');
    }

    public function test_log_impor_yang_gagal_membatalkan_semua(): void
    {
        LogAktivitas::creating(fn (LogAktivitas $log) => $log->jenis_tindakan === 'jadwal.diimpor' ? throw new RuntimeException('Log gagal') : null);

        $this->impor([self::KULIAH])->assertServerError();
        $this->pastikanTidakAdaDataTersimpan();
    }

    public function test_formulir_web_menampilkan_hasil_atau_kesalahan(): void
    {
        $halaman = self::URL.'/impor';
        $this->get($halaman)->assertOk()->assertSee(['Impor jadwal', 'Unduh template']);

        $kirim = fn (array $baris) => $this->from($halaman)->post($halaman, ['semester_id' => $this->semester->id, 'file' => $this->berkas($baris)]);
        $kirim([self::KULIAH, self::KULIAH])->assertRedirect($halaman)->assertSessionHasErrors('baris.3.jam_mulai');
        $this->followingRedirects();
        $kirim([self::KULIAH, self::KULIAH])->assertSee(['1 isian perlu diperbaiki', 'Baris 3, Jam Mulai: Bentrok dengan Basis Data']);
        $this->followRedirects = false;
        $kirim([self::KULIAH])->assertRedirect(self::URL.'?semester_id='.$this->semester->id)->assertSessionHas('success', '1 jadwal berhasil diimpor.');
    }

    public function test_hanya_admin_aktif_yang_dapat_mengimpor(): void
    {
        foreach ([[User::ROLE_MAHASISWA, true, 403], [User::ROLE_DOSEN, true, 403], [User::ROLE_ADMIN, false, 401]] as [$role, $aktif, $status]) {
            foreach ([['GET', '/impor'], ['GET', '/template'], ['POST', '/impor']] as [$metode, $alamat]) {
                $this->masukSebagai($role, $aktif);
                $this->json($metode, self::URL.$alamat)->assertStatus($status);
            }
        }

        Auth::logout();
        $this->get(self::URL.'/template')->assertRedirect('/login');
    }
}

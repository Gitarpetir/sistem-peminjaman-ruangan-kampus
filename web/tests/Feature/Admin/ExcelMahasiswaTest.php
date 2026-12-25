<?php

namespace Tests\Feature\Admin;

use App\Events\AktivitasExcelMahasiswa;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\BerkasExcelMahasiswa;
use App\Services\TautanKataSandiService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class ExcelMahasiswaTest extends AuthDatabaseTestCase
{
    private const BASE = '/admin/mahasiswa';

    private const HEADER = ['NIM', 'Nama', 'Email', 'Angkatan'];

    private const FIRST = ['0000123', 'Nama Uji', 'uji@example.test', 2025];

    private const SECOND = ['0000456', 'Nama Kedua', 'kedua@example.test', 2026];

    private function admin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function upload(array $rows, array $headers = self::HEADER): UploadedFile
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([$headers, ...$rows]);

        return $this->file($book);
    }

    private function file(Spreadsheet $book): UploadedFile
    {
        $stream = fopen('php://memory', 'w+b');
        (new Writer($book))->setPreCalculateFormulas(false)->save($stream);
        rewind($stream);
        $file = UploadedFile::fake()->createWithContent('data.xlsx', stream_get_contents($stream));
        fclose($stream);
        $book->disconnectWorksheets();

        return $file;
    }

    private function read(string $bytes): Spreadsheet
    {
        $file = UploadedFile::fake()->createWithContent('hasil.xlsx', $bytes);

        return (new Reader)->load($file->getPathname());
    }

    private function student(int $year = 2025): User
    {
        $user = User::factory()->belumAktif()->create();
        $user->profilMahasiswa()->create(['angkatan' => $year]);

        return $user;
    }

    public function test_halaman_impor_memuat_kesalahan_baris_dan_jumlah_berhasil(): void
    {
        $this->withoutVite();
        $this->admin();
        $halaman = self::BASE.'/impor';
        $this->get(self::BASE)->assertSee($halaman)->assertSee('sudah membuat kata sandi');
        $this->get($halaman)->assertSee(route('admin.mahasiswa.template'))->assertSee('multipart/form-data');
        $this->from($halaman)->post(self::BASE.'/impor', ['file' => $this->upload([self::FIRST, self::FIRST])])
            ->assertRedirect($halaman)->assertSessionHasErrors(['baris.3.nim', 'baris.3.email']);
        $this->assertDatabaseCount('profil_mahasiswa', 0);
        $this->withCookie(config('session.cookie'), session()->getId())->get($halaman)
            ->assertSee(['2 isian perlu diperbaiki', 'Baris 3, NIM', 'Baris 3, Email']);
        $this->post(self::BASE.'/impor', ['file' => $this->upload([self::FIRST, self::SECOND])])
            ->assertRedirect(self::BASE)->assertSessionHas('success');
        $this->get(self::BASE)->assertSee('2 mahasiswa berhasil diimpor')->assertSee('0000123');
        $this->assertDatabaseCount('tautan_kata_sandi', 0);
    }

    public function test_konfirmasi_dan_ekspor_browser_tidak_menampilkan_tautan_mentah(): void
    {
        $this->withoutVite();
        $this->admin();
        $student = $this->student();
        $url = self::BASE.'/'.$student->id.'/aktivasi';
        $this->get(self::BASE)->assertSee('action="'.url($url).'"', false)
            ->assertSee(route('admin.mahasiswa.aktivasi.angkatan'))
            ->assertSee(['1 belum aktivasi', '24 jam', 'Tautan lama angkatan ini tidak bisa dipakai lagi']);
        $this->post($url)->assertDownload('aktivasi-mahasiswa.xlsx');
        $this->post(self::BASE.'/aktivasi/angkatan', ['angkatan' => 2025])->assertDownload('aktivasi-angkatan.xlsx');
        $this->get(self::BASE)->assertDontSee('/atur-kata-sandi/')->assertDontSee('token_hash');
        $this->from(self::BASE)->post(self::BASE.'/aktivasi/angkatan', ['angkatan' => 2026])
            ->assertRedirect(self::BASE)->assertSessionHas('error');
    }

    public function test_template_dan_impor_valid_menjaga_nim_dan_melewati_baris_kosong(): void
    {
        $this->admin();
        Event::fake([AktivitasExcelMahasiswa::class]);
        $template = $this->get(self::BASE.'/template')->assertOk()->assertDownload('template-mahasiswa.xlsx');
        $book = $this->read($template->getContent());
        $sheet = $book->getActiveSheet();
        $this->assertSame(self::HEADER, $sheet->rangeToArray('A1:D1')[0]);
        $style = $sheet->getColumnDimension('A')->getXfIndex();
        $this->assertNotNull($style);
        $this->assertSame('@', $book->getCellXfByIndex($style)->getNumberFormat()->getFormatCode());
        $sheet->fromArray([self::FIRST, [], self::SECOND], null, 'A2');
        $this->postJson(self::BASE.'/impor', ['file' => $this->file($book)])
            ->assertCreated()->assertJsonPath('jumlah', 2);
        $student = User::where('username', '0000123')->sole();
        $this->assertSame(User::ROLE_MAHASISWA, $student->role);
        $this->assertNull($student->password);
        $this->assertTrue($student->is_active);
        $this->assertSame(2025, $student->profilMahasiswa->angkatan);
        $this->assertDatabaseCount('profil_mahasiswa', 2);
        $this->assertDatabaseCount('tautan_kata_sandi', 0);
        Event::assertDispatched(AktivitasExcelMahasiswa::class, fn ($e) => $e->tindakan === 'mahasiswa.diimpor' && $e->jumlah === 2);
    }

    public function test_duplikasi_file_dan_database_dilaporkan_dengan_posisi_asli(): void
    {
        $this->admin();
        $existing = User::factory()->dosen()->create(['username' => '0000456', 'email' => self::SECOND[2]]);
        $file = $this->upload([self::FIRST, [], ['0000123', 'Duplikat', 'UJI@example.test', 2025], self::SECOND]);
        $this->postJson(self::BASE.'/impor', ['file' => $file])->assertUnprocessable()
            ->assertJsonValidationErrors(['baris.4.nim', 'baris.4.email', 'baris.5.nim', 'baris.5.email']);
        $this->assertDatabaseCount('users', 2);
        $this->assertSame(User::ROLE_DOSEN, $existing->refresh()->role);
        $this->assertDatabaseCount('profil_mahasiswa', 0);
    }

    public function test_format_header_batas_dan_data_tidak_valid_ditolak(): void
    {
        $this->admin();
        foreach ([
            UploadedFile::fake()->createWithContent('palsu.xlsx', 'bukan Excel'),
            UploadedFile::fake()->create('terlalu-besar.xlsx', 2049),
            UploadedFile::fake()->create('data.csv'),
            $this->upload([]),
            $this->upload([self::FIRST], ['Nama', 'NIM', 'Email', 'Angkatan']),
            $this->upload([array_merge(self::FIRST, ['tambahan'])]),
            $this->upload([...array_fill(0, 1000, []), self::FIRST]),
        ] as $file) {
            $this->postJson(self::BASE.'/impor', ['file' => $file])->assertUnprocessable();
        }
        $file = $this->upload([self::FIRST, [123, '', 'salah', -1]]);
        $this->postJson(self::BASE.'/impor', ['file' => $file])->assertJsonValidationErrors([
            'baris.3.nim', 'baris.3.nama', 'baris.3.email', 'baris.3.angkatan',
        ]);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_formula_ditolak_tanpa_dihitung(): void
    {
        $this->admin();
        $file = $this->upload([self::FIRST, array_fill(0, 4, '=1+1')]);
        $this->postJson(self::BASE.'/impor', ['file' => $file])->assertJsonValidationErrors([
            'baris.3.nim', 'baris.3.nama', 'baris.3.email', 'baris.3.angkatan',
        ]);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_gagal_menyimpan_baris_kedua_membatalkan_semua_baris(): void
    {
        $this->admin();
        ProfilMahasiswa::saving(fn ($profil) => abort_if($profil->angkatan === 2026, 503));
        $this->postJson(self::BASE.'/impor', ['file' => $this->upload([self::FIRST, self::SECOND])])
            ->assertServiceUnavailable();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('profil_mahasiswa', 0);
    }

    public function test_ekspor_individual_dan_massal_dapat_dibaca_dan_tautan_lama_dicabut(): void
    {
        $this->admin();
        Event::fake([AktivitasExcelMahasiswa::class]);
        $first = $this->student();
        $first->update(['username' => '0000123', 'name' => '=1+1']);
        $second = $this->student();
        $this->student(2026);
        $this->student()->update(['is_active' => false]);
        $response = $this->post(self::BASE.'/'.$first->id.'/aktivasi')->assertOk()->assertDownload('aktivasi-mahasiswa.xlsx');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $sheet = $this->read($response->getContent())->getActiveSheet();
        $this->assertSame(['NIM', 'Nama', 'Tautan Atur Kata Sandi', 'Status'], $sheet->rangeToArray('A1:D1')[0]);
        $this->assertSame('0000123', $sheet->getCell('A2')->getValue());
        $this->assertSame('=1+1', $sheet->getCell('B2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        $old = basename($sheet->getCell('C2')->getValue());
        $service = app(TautanKataSandiService::class);
        $service->periksa($old);
        $batch = $this->post(self::BASE.'/aktivasi/angkatan', ['angkatan' => 2025])->assertOk();
        $sheet = $this->read($batch->getContent())->getActiveSheet();
        $this->assertSame(3, $sheet->getHighestDataRow());
        $this->assertSame($second->username, $sheet->getCell('A3')->getValue());
        $tokens = [$old];
        foreach (['C2', 'C3'] as $cell) {
            $token = basename($sheet->getCell($cell)->getValue());
            $service->periksa($token);
            $tokens[] = $token;
        }
        $this->assertCount(3, array_unique($tokens));
        $this->assertNotNull($first->tautanKataSandi()->where('token_hash', hash('sha256', $old))->sole()->dicabut_pada);
        Event::assertDispatchedTimes(AktivitasExcelMahasiswa::class, 2);
        foreach ($tokens as $token) {
            $this->assertFalse(str_contains(serialize(Event::dispatched(AktivitasExcelMahasiswa::class)), $token));
        }
    }

    public function test_ekspor_gagal_mempertahankan_tautan_lama(): void
    {
        $this->admin();
        $student = $this->student();
        $service = app(TautanKataSandiService::class);
        $old = basename($service->terbitkan($student->id)['Tautan Atur Kata Sandi']);
        $this->mock(BerkasExcelMahasiswa::class)->shouldReceive('tulis')->twice()->andThrow(new \RuntimeException);
        $this->postJson(self::BASE.'/'.$student->id.'/aktivasi')->assertServiceUnavailable();
        $this->postJson(self::BASE.'/aktivasi/angkatan', ['angkatan' => 2025])->assertServiceUnavailable();
        $service->periksa($old);
        $this->assertDatabaseCount('tautan_kata_sandi', 1);
    }

    public function test_target_tidak_memenuhi_syarat_dan_angkatan_kosong_ditolak(): void
    {
        $this->admin();
        $inactive = $this->student();
        $inactive->update(['is_active' => false]);
        foreach ([$inactive, User::factory()->create(['is_active' => false]), User::factory()->dosen()->create()] as $user) {
            $this->postJson(self::BASE.'/'.$user->id.'/aktivasi')->assertUnprocessable();
        }
        $this->postJson(self::BASE.'/aktivasi/angkatan', ['angkatan' => 2025])->assertUnprocessable();
        $this->postJson(self::BASE.'/aktivasi/angkatan')->assertJsonValidationErrors('angkatan');
        $this->assertDatabaseCount('tautan_kata_sandi', 0);
    }

    public function test_tautan_baru_untuk_mahasiswa_yang_lupa_kata_sandi(): void
    {
        $this->withoutVite();
        $this->admin();
        $lupa = $this->student();
        $lupa->update(['password' => 'sandi-lama-uji']);
        $url = self::BASE."/{$lupa->id}/aktivasi";

        $this->get(self::BASE)->assertSee('action="'.url($url).'"', false)->assertSee(['Mahasiswa ini lupa kata sandi?', 'Buat tautan baru']);
        $sheet = $this->read($this->post($url)->assertDownload('aktivasi-mahasiswa.xlsx')->getContent())->getActiveSheet();
        $this->assertSame([$lupa->username, 'Ganti kata sandi'], [$sheet->getCell('A2')->getValue(), $sheet->getCell('D2')->getValue()]);
        $this->get('/admin/riwayat?jenis=akun')->assertSee('Tautan ganti kata sandi dibuat');

        $this->postJson(self::BASE.'/aktivasi/angkatan', ['angkatan' => 2025])->assertUnprocessable();
        app(TautanKataSandiService::class)->periksa(basename($sheet->getCell('C2')->getValue()));
    }

    public function test_akses_dibatasi_untuk_admin_aktif(): void
    {
        $student = $this->student();
        $inactive = User::factory()->admin()->create(['is_active' => false]);
        foreach ([null, $student, User::factory()->dosen()->create(), $inactive] as $actor) {
            $status = $actor?->is_active ? 403 : 401;
            if ($actor) {
                $this->actingAs($actor);
            }
            $this->getJson(self::BASE.'/template')->assertStatus($status);
            $this->postJson(self::BASE.'/impor')->assertStatus($status);
            $this->postJson(self::BASE.'/'.$student->id.'/aktivasi')->assertStatus($status);
            $this->postJson(self::BASE.'/aktivasi/angkatan', ['angkatan' => 2025])->assertStatus($status);
        }
        $this->assertDatabaseCount('tautan_kata_sandi', 0);
    }
}

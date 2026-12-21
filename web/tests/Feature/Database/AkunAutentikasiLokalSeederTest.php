<?php

namespace Tests\Feature\Database;

use App\Console\Commands\ResetSandiAkunUji;
use App\Models\MataKuliah;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use Database\Seeders\AkunAutentikasiLokalSeeder;
use Illuminate\Database\Console\Seeds\SeedCommand;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use ReflectionMethod;
use RuntimeException;
use Tests\Feature\Auth\AuthDatabaseTestCase;

class AkunAutentikasiLokalSeederTest extends AuthDatabaseTestCase
{
    private AkunAutentikasiLokalSeeder $lokal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lokal = new AkunAutentikasiLokalSeeder;
        $this->lokal->setCommand(app(SeedCommand::class));
    }

    public function test_entry_point_menolak_environment_testing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('lingkungan local');
        $this->lokal->run();
    }

    public function test_pemeriksaan_tujuan_menolak_sqlite(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('MySQL/MariaDB lokal');
        (new ReflectionMethod($this->lokal, 'verifikasiTujuan'))->invoke($this->lokal);
    }

    public function test_akhir_baris_dibuang_sebelum_hash_tetapi_spasi_dipertahankan(): void
    {
        $metode = new ReflectionMethod($this->lokal, 'hashTerkonfirmasi');
        $sandi = ' '.Str::random(13).' ';
        foreach (["\r\n", "\n", "\r"] as $akhir) {
            $hash = $metode->invoke($this->lokal, $sandi.$akhir, $sandi.$akhir);
            $this->assertTrue(Hash::check($sandi, $hash));
            $this->assertFalse(Hash::check($sandi.$akhir, $hash));
            $this->assertFalse(Hash::check(trim($sandi), $hash));
        }
    }

    public function test_sandi_pendek_atau_konfirmasi_berbeda_ditolak(): void
    {
        $metode = new ReflectionMethod($this->lokal, 'hashTerkonfirmasi');
        $pendek = Str::random(14);
        foreach ([[$pendek, $pendek], [$pendek."\r\n", $pendek."\r\n"], [Str::random(16), Str::random(16)]] as $input) {
            try {
                $metode->invoke($this->lokal, ...$input);
                $this->fail('Validasi kata sandi harus gagal.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('minimal 15', $e->getMessage());
            }
        }
        $this->assertDatabaseCount('users', 0);
    }

    // Uji unit transaksi secara terpisah tanpa membuat jalur eksekusi seeder untuk SQLite.
    private function simpanDataUji(): void
    {
        $hash = [];
        foreach (['admin', 'mahasiswa', 'pj', 'dosen'] as $key) {
            $sandi = ' '.Str::random(13).' ';
            $hash[$key] = (new ReflectionMethod($this->lokal, 'hashTerkonfirmasi'))->invoke($this->lokal, $sandi."\r\n", $sandi."\n");
            $this->assertTrue(Hash::check($sandi, $hash[$key]));
        }
        (new ReflectionMethod($this->lokal, 'simpan'))->invoke($this->lokal, $hash);
        foreach ($hash as $key => $nilai) {
            $this->assertTrue(User::where('email', $key.'.uji@example.test')->sole()->password === $nilai);
        }
    }

    public function test_reset_hanya_mengubah_sandi_empat_akun_fiktif(): void
    {
        $this->simpanDataUji();
        $lain = User::factory()->create()->fresh();
        $snapshot = fn () => collect(['users', 'profil_mahasiswa', 'semester', 'mata_kuliah', 'kelas', 'pengajuan_pj', 'penugasan_pj'])
            ->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderBy('id')->get()
                ->map(fn ($row) => collect($row)->except('password')->all())->all()])->all();
        $awal = $snapshot();
        $reset = new ResetSandiAkunUji;
        $hash = [];
        foreach (['admin', 'mahasiswa', 'pj', 'dosen'] as $key) {
            $sandi = ' '.Str::random(13).' ';
            $hash[$key] = (new ReflectionMethod($reset, 'hashTerkonfirmasi'))->invoke($reset, $sandi."\r", $sandi."\r\n");
            $this->assertTrue(Hash::check($sandi, $hash[$key]));
        }
        (new ReflectionMethod($reset, 'simpan'))->invoke($reset, $hash);
        foreach ($hash as $key => $nilai) {
            $this->assertTrue(User::where('email', $key.'.uji@example.test')->sole()->password === $nilai);
        }
        $this->assertTrue($lain->password === $lain->fresh()->password);
        $this->assertSame($awal, $snapshot());
    }

    public function test_reset_dibatalkan_jika_identitas_akun_terakhir_berbeda(): void
    {
        $this->simpanDataUji();
        User::where('role', 'dosen')->update(['email' => 'berbeda@example.test']);
        $awal = User::orderBy('id')->pluck('password')->all();
        $hash = array_fill_keys(['admin', 'mahasiswa', 'pj', 'dosen'], Hash::make(Str::random(20)));
        $reset = new ResetSandiAkunUji;
        try {
            (new ReflectionMethod($reset, 'simpan'))->invoke($reset, $hash);
            $this->fail('Identitas berbeda harus membatalkan reset.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Identitas Dosen Uji', $e->getMessage());
        }
        $this->assertTrue($awal === User::orderBy('id')->pluck('password')->all());
    }

    public function test_empat_akun_dan_penugasan_pj_terhubung(): void
    {
        $this->simpanDataUji();
        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('profil_mahasiswa', 2);
        $this->assertDatabaseHas('users', ['username' => '198001012010011001', 'role' => 'dosen']);
        $this->assertDatabaseHas('users', ['username' => '241081710001', 'role' => 'mahasiswa']);
        $pj = PenugasanPj::sole();
        $this->assertSame(1, $pj->aktif);
        $this->assertSame('241081710002', $pj->mahasiswa->username);
        $this->assertSame('mahasiswa', $pj->mahasiswa->role);
        $this->assertSame('Paralel 1', $pj->kelas->nama);
        $this->assertSame('Pemrograman I', $pj->kelas->mataKuliah->nama);
        $this->assertSame('teori', $pj->kelas->mataKuliah->jenis);
        $this->assertSame(1, $pj->kelas->semester->aktif);
        $this->assertSame('disetujui', $pj->pengajuan->status);
        $this->assertSame('admin_demo', $pj->pengajuan->pemutus->username);
        $this->assertSame($pj->kelas_id, $pj->pengajuan->kelas_id);
        $this->assertSame($pj->mahasiswa_id, $pj->pengajuan->mahasiswa_id);
        $this->assertSame(4, User::where('is_active', true)->count());
    }

    public function test_semester_aktif_dipakai_tanpa_perubahan_dan_pengulangan_ditolak(): void
    {
        $semester = Semester::create([
            'tahun_akademik' => '2027/2028', 'jenis' => 'genap', 'aktif' => 1,
            'tanggal_mulai' => '2028-02-01', 'tanggal_selesai' => '2028-06-30',
        ]);
        $awal = $semester->fresh()->getAttributes();
        $this->simpanDataUji();
        $this->assertSame($semester->id, PenugasanPj::sole()->kelas->semester_id);
        $this->assertSame($awal, $semester->refresh()->getAttributes());
        $akun = User::orderBy('id')->pluck('password')->all();
        try {
            $this->simpanDataUji();
            $this->fail('Eksekusi ulang harus ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sudah digunakan', $e->getMessage());
        }
        $this->assertTrue($akun === User::orderBy('id')->pluck('password')->all());
        $this->assertDatabaseCount('penugasan_pj', 1);
    }

    public function test_konflik_email_terakhir_mengembalikan_akun_sebelumnya(): void
    {
        $lama = User::factory()->create(['email' => 'dosen.uji@example.test']);
        $awal = $lama->fresh()->getAttributes();
        try {
            $this->simpanDataUji();
            $this->fail('Email duplikat harus ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Dosen Uji', $e->getMessage());
        }
        $this->assertTrue($awal === $lama->refresh()->getAttributes());
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('profil_mahasiswa', 0);
    }

    public function test_konflik_akademik_membatalkan_seluruh_transaksi(): void
    {
        MataKuliah::create(['kode' => 'UJI-P1', 'nama' => 'Data lama', 'sks' => 2, 'jenis' => 'teori', 'kategori' => 'pilihan']);
        try {
            $this->simpanDataUji();
            $this->fail('Kode mata kuliah duplikat harus ditolak.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseHas('mata_kuliah', ['kode' => 'UJI-P1', 'nama' => 'Data lama']);
        }
        foreach (['users', 'profil_mahasiswa', 'semester', 'kelas', 'pengajuan_pj', 'penugasan_pj'] as $tabel) {
            $this->assertDatabaseCount($tabel, 0);
        }
    }
}

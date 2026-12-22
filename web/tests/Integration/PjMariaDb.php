<?php

// Jalankan manual dari web/ setelah migration: php tests/Integration/PjMariaDb.php
// Data uji beridentitas unik di-commit agar terlihat oleh dua proses dan tetap dapat diaudit.
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\MataKuliah;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use App\Services\PenugasanPjService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Process\Process;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__, 2).'/vendor/autoload.php';

function periksaPj(bool $ok, string $pesan): void
{
    if (! $ok) {
        throw new RuntimeException($pesan);
    }
}

function koneksiPj(): int
{
    $nama = 'peminjaman_ruangan_testing';
    foreach ([
        'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mariadb', 'DB_HOST' => '127.0.0.1',
        'DB_PORT' => '3306', 'DB_DATABASE' => $nama, 'DB_URL' => '', 'DB_SOCKET' => '',
        'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'LOG_CHANNEL' => 'null',
    ] as $key => $value) {
        $_ENV[$key] = $_SERVER[$key] = $value;
        putenv("$key=$value");
    }
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    periksaPj(! $app->configurationIsCached(), 'Konfigurasi tersimpan di cache.');
    $app->make(Kernel::class)->bootstrap();
    $db = DB::connection();
    periksaPj($app->environment('testing') && $db->getDriverName() === 'mariadb'
        && $db->getDatabaseName() === $nama && $db->getConfig('host') === '127.0.0.1'
        && (int) $db->getConfig('port') === 3306 && ! $db->getConfig('unix_socket')
        && ! $db->getConfig('read') && ! $db->getConfig('write') && ! $db->getConfig('url'),
        'Konfigurasi tidak terisolasi.');
    $server = $db->selectOne('SELECT DATABASE() AS db, CONNECTION_ID() AS id, @@port AS port, VERSION() AS versi', [], false);
    periksaPj($server->db === $nama && (int) $server->port === 3306 && str_contains($server->versi, 'MariaDB'),
        'Database aktual tidak sesuai.');

    return (int) $server->id;
}

function dataPj(string $kode): Kelas
{
    return DB::transaction(function () use ($kode) {
        $semester = Semester::where('aktif', 1)->first() ?? Semester::create([
            'tahun_akademik' => '2026/2027', 'jenis' => 'ganjil', 'aktif' => 1,
            'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-01-31',
        ]);
        $mk = MataKuliah::create(['kode' => $kode, 'nama' => "Uji $kode", 'jenis' => 'teori', 'kategori' => 'wajib', 'sks' => 3]);
        $kelas = Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'nama' => 'A']);
        foreach ([1, 2] as $i) {
            User::factory()->admin()->create(['username' => "$kode-admin$i"]);
            Auth::setUser(User::factory()->create(['username' => "$kode-mhs$i"]));
            app(PenugasanPjService::class)->ajukan($kelas->id);
        }

        return $kelas;
    });
}

function setujuiPj(string $kode, int $i): void
{
    $admin = User::whereUsername("$kode-admin$i")->sole();
    $calon = User::whereUsername("$kode-mhs$i")->sole();
    $id = PengajuanPj::where('mahasiswa_id', $calon->id)->whereRelation('kelas.mataKuliah', 'kode', $kode)->sole()->id;
    Auth::setUser($admin);
    app(PenugasanPjService::class)->setujui($id);
}

function kunciKelasPj(string $sql): bool
{
    return str_contains($sql, 'kelas') && str_contains($sql, 'for update') && ! str_contains($sql, '_pj');
}

function pesaingPj(string $kode, int $id): void
{
    periksaPj((bool) preg_match('/^PJ[a-f0-9]{8}$/', $kode), 'Kode uji tidak sah.');
    DB::connection()->beforeExecuting(function ($sql) use ($id) {
        if (kunciKelasPj($sql)) {
            periksaPj(DB::transactionLevel() === 1, 'Kunci tanpa transaksi.');
            fwrite(STDOUT, "siap $id\n");
            fflush(STDOUT);
        }
    });
    DB::listen(function (QueryExecuted $query) {
        if (kunciKelasPj($query->sql)) {
            echo 'tunggu '.(int) $query->time." ms\n";
        }
    });
    try {
        setujuiPj($kode, 2);
        throw new RuntimeException('Persetujuan ganda.');
    } catch (HttpException $e) {
        periksaPj($e->getStatusCode() === 409, 'Status konflik berbeda.');
        echo "konflik 409\n";
    }
}

function ujiPersetujuanPj(int $id): void
{
    $kode = 'PJ'.bin2hex(random_bytes(4));
    $kelas = dataPj($kode);
    $anak = new Process([PHP_BINARY, __FILE__, $kode]);
    // Mulai persetujuan kedua ketika transaksi pertama sudah memegang kunci kelas.
    DB::listen(function (QueryExecuted $query) use ($anak, $id) {
        if (! kunciKelasPj($query->sql) || $anak->isStarted()) {
            return;
        }
        periksaPj(DB::transactionLevel() === 1, 'Kunci tanpa transaksi.');
        $anak->setTimeout(30)->start();
        $batas = microtime(true) + 15;
        while (! preg_match('/siap (\d+)/', $anak->getOutput(), $match)) {
            periksaPj($anak->isRunning() && microtime(true) < $batas, 'Proses kedua belum siap.');
            usleep(20000);
        }
        periksaPj($id !== (int) $match[1], 'Koneksi tidak independen.');
        usleep(400000);
        periksaPj($anak->isRunning(), 'Transaksi kedua tidak menunggu.');
    });
    try {
        setujuiPj($kode, 1);
        periksaPj($anak->isStarted() && $anak->wait() === 0, 'Transaksi kedua gagal.');
        $output = $anak->getOutput();
        periksaPj(preg_match('/tunggu (\d+) ms/', $output, $durasi) && (int) $durasi[1] >= 200
            && str_contains($output, 'konflik 409'), 'Tumpang tindih tidak terverifikasi.');
    } finally {
        if ($anak->isRunning()) {
            $anak->stop();
        }
    }

    $pj = PenugasanPj::where('kelas_id', $kelas->id)->sole();
    $pengajuan = PengajuanPj::where('kelas_id', $kelas->id)->get();
    $kalah = $pengajuan->sole('status', 'ditolak');
    periksaPj($pengajuan->count() === 2 && $pj->aktif === 1 && $pj->berakhir_pada === null
        && $pj->pengajuan->is($pengajuan->sole('status', 'disetujui')) && $pj->pengajuan->mahasiswa_id === $pj->mahasiswa_id
        && $pj->mahasiswa->username === "$kode-mhs1" && $pj->pengajuan->pemutus->username === "$kode-admin1"
        && $kalah->diputuskan_oleh === null && filled($kalah->alasan), 'Penugasan tidak konsisten.');

    $log = LogAktivitas::whereIn('pengguna_terkait_id', $pengajuan->pluck('mahasiswa_id'))->orderBy('id')->get();
    periksaPj($log->pluck('jenis_tindakan')->all() === ['pj.diajukan', 'pj.diajukan', 'pj.disetujui', 'pj.ditolak']
        && $log[2]->subjek->is($pj) && $log[2]->pelaku_id === $pj->pengajuan->diputuskan_oleh
        && $log[3]->subjek->is($kalah) && $log[3]->pelaku_id === null && $log[3]->alasan === $kalah->alasan
        && $log->every(fn ($row) => $row->semester_id === $kelas->semester_id && $row->data['kelas_id'] === $kelas->id),
        'Riwayat tidak konsisten.');
    echo "Koneksi $id, kelas $kode, PJ=1, log=4\n".$output;
}

try {
    $id = koneksiPj();
    if ($argc === 1) {
        ujiPersetujuanPj($id);
    } elseif ($argc === 2) {
        pesaingPj($argv[1], $id);
    } else {
        exit(1);
    }
} catch (Throwable $e) {
    // Jangan cetak SQL, binding, atau kredensial saat pengujian gagal.
    fwrite(STDERR, get_class($e).' '.basename($e->getFile()).':'.$e->getLine().PHP_EOL);
    exit(1);
}

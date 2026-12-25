<?php

namespace Tests\Feature\Server;

use App\Database\KonektorMariaDb;
use Illuminate\Support\Sleep;
use PDO;
use PDOException;
use Tests\TestCase;

class TungguDatabaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
        Sleep::fake(syncWithCarbon: true);
    }

    private function konektor(int $gagal, int $kode = 2002): KonektorMariaDb
    {
        return new class($gagal, $kode) extends KonektorMariaDb
        {
            public int $percobaan = 0;

            public function __construct(private readonly int $gagal, private readonly int $kode) {}

            protected function createPdoConnection($dsn, $username, #[\SensitiveParameter] $password, $options)
            {
                $this->percobaan++;

                if ($this->percobaan <= $this->gagal) {
                    throw new PDOException('Sambungan belum tersedia', $this->kode);
                }

                return new PDO('sqlite::memory:');
            }
        };
    }

    private function gagalMenyambung(KonektorMariaDb $konektor, int $tungguDetik): void
    {
        try {
            $konektor->createConnection('', ['tunggu_detik' => $tungguDetik], []);
        } catch (PDOException) {
            return;
        }

        $this->fail('Sambungan seharusnya gagal.');
    }

    public function test_aplikasi_memakai_konektor_yang_bisa_menunggu(): void
    {
        $this->assertInstanceOf(KonektorMariaDb::class, app('db.connector.mariadb'));
        $this->assertSame(app('db.connector.mariadb'), app('db.connector.mariadb'));
    }

    public function test_sambungan_ditunggu_sampai_database_siap(): void
    {
        $konektor = $this->konektor(gagal: 8);

        $this->assertInstanceOf(PDO::class, $konektor->createConnection('', ['tunggu_detik' => 15], []));
        $this->assertSame(9, $konektor->percobaan);
        Sleep::assertSleptTimes(8);
    }

    public function test_tanpa_pengaturan_tunggu_kegagalan_langsung_dilaporkan(): void
    {
        $this->gagalMenyambung($this->konektor(gagal: 100), 0);

        Sleep::assertNeverSlept();
    }

    public function test_kesalahan_selain_belum_siap_tidak_ditunggu(): void
    {
        $this->gagalMenyambung($this->konektor(gagal: 100, kode: 1045), 15);

        Sleep::assertNeverSlept();
    }

    public function test_database_yang_tetap_mati_hanya_ditunggu_satu_kali(): void
    {
        $konektor = $this->konektor(gagal: 100);

        $this->gagalMenyambung($konektor, 15);
        $this->gagalMenyambung($konektor, 15);

        Sleep::assertSleptTimes(30);
    }
}

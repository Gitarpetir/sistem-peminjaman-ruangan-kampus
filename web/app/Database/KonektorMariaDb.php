<?php

namespace App\Database;

use Illuminate\Database\Connectors\MariaDbConnector;
use PDO;
use PDOException;

class KonektorMariaDb extends MariaDbConnector
{
    private const JEDA_MILIDETIK = 500;

    private const KODE_BELUM_SIAP = 2002;

    private bool $sudahMenunggu = false;

    public function createConnection($dsn, array $config, array $options): PDO
    {
        $batas = now()->addSeconds($this->sudahMenunggu ? 0 : (int) ($config['tunggu_detik'] ?? 0));

        try {
            return retry(
                PHP_INT_MAX,
                fn () => parent::createConnection($dsn, $config, $options),
                self::JEDA_MILIDETIK,
                fn ($kesalahan) => $kesalahan instanceof PDOException
                    && $kesalahan->getCode() === self::KODE_BELUM_SIAP
                    && now()->lt($batas),
            );
        } catch (PDOException $kesalahan) {
            $this->sudahMenunggu = true;

            throw $kesalahan;
        }
    }
}

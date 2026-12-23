<?php

namespace App\Exceptions;

use RuntimeException;

class RuanganMasihDigunakan extends RuntimeException
{
    public function __construct(public readonly array $dampak)
    {
        parent::__construct('Ruangan masih digunakan oleh jadwal atau peminjaman mendatang. Pindahkan atau selesaikan kegiatan tersebut terlebih dahulu.');
    }
}

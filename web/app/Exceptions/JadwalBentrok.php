<?php

namespace App\Exceptions;

use Illuminate\Support\Collection;
use RuntimeException;

class JadwalBentrok extends RuntimeException
{
    public function __construct(
        public readonly Collection $bentrok,
        string $pesan = 'Jadwal bentrok dengan kegiatan lain di ruangan atau kelas yang sama. Pilih ruangan atau waktu lain.',
    ) {
        parent::__construct($pesan);
    }
}

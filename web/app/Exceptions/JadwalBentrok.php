<?php

namespace App\Exceptions;

use Illuminate\Support\Collection;
use RuntimeException;

class JadwalBentrok extends RuntimeException
{
    public function __construct(public readonly Collection $bentrok)
    {
        parent::__construct('Jadwal bentrok dengan kegiatan lain di ruangan yang sama. Pilih ruangan atau waktu lain.');
    }
}

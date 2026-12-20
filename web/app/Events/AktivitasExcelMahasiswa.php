<?php

namespace App\Events;

final readonly class AktivitasExcelMahasiswa
{
    public function __construct(
        public string $tindakan,
        public int $pelakuId,
        public int $jumlah,
        public string $waktu,
        public ?int $mahasiswaId = null,
        public ?int $angkatan = null,
    ) {}
}

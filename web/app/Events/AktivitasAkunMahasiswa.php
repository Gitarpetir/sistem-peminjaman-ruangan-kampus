<?php

namespace App\Events;

final readonly class AktivitasAkunMahasiswa
{
    public function __construct(
        public string $tindakan,
        public int $pelakuId,
        public int $mahasiswaId,
        public ?string $sebelum,
        public string $sesudah,
        public array $kolomBerubah,
        public string $waktu,
    ) {}
}

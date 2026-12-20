<?php

namespace App\Events;

final readonly class AktivitasAkunDosen
{
    public function __construct(
        public string $tindakan,
        public int $pelakuId,
        public int $dosenId,
        public ?string $sebelum,
        public string $sesudah,
        public array $kolomBerubah,
        public string $waktu,
    ) {}
}

<?php

namespace App\Events;

// Listener riwayat 4D harus menulis dalam transaksi yang sama dengan perubahan PJ.
final readonly class AktivitasPj
{
    public function __construct(
        public string $tindakan,
        public ?int $pelakuId,
        public int $mahasiswaId,
        public int $kelasId,
        public int $semesterId,
        public ?int $pengajuanId,
        public ?int $penugasanId,
        public ?string $sebelum,
        public string $sesudah,
        public ?string $alasan,
        public string $waktu,
    ) {}
}

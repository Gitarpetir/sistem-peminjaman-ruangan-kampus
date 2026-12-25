<?php

namespace App\Console\Commands;

use App\Services\PeminjamanService;
use Illuminate\Console\Command;

final class SelesaikanPeminjaman extends Command
{
    protected $signature = 'peminjaman:selesaikan';

    protected $description = 'Tandai peminjaman disetujui yang waktunya sudah berakhir sebagai selesai';

    public function handle(PeminjamanService $peminjaman): int
    {
        $this->info("{$peminjaman->selesaikanYangBerakhir()} peminjaman ditandai selesai.");

        return self::SUCCESS;
    }
}

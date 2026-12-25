<?php

namespace App\Listeners;

use App\Events\AktivitasPj;
use App\Models\Kelas;
use App\Models\User;
use App\Notifications\StatusPj;
use Illuminate\Support\Facades\DB;

class KabariPerubahanPj
{
    public function handle(AktivitasPj $event): void
    {
        if ($event->pelakuId === $event->mahasiswaId) {
            return;
        }

        DB::afterCommit(fn () => rescue(fn () => User::findOrFail($event->mahasiswaId)->notify(new StatusPj(
            Kelas::with(['mataKuliah', 'semester'])->findOrFail($event->kelasId),
            $event->sesudah,
            $event->alasan,
            $event->pengajuanId,
        ))));
    }
}

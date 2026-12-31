<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\URL;

class PenandaPerubahanService
{
    public function alamat(User $pengguna): string
    {
        return URL::signedRoute('pembaruan', ['pengguna' => $pengguna->id], absolute: false);
    }

    public function versi(int $penggunaId): string
    {
        $jumlahNotifikasi = DatabaseNotification::query()
            ->where('notifiable_type', Relation::getMorphAlias(User::class))
            ->where('notifiable_id', $penggunaId)
            ->count();

        return hash('xxh128', implode('|', [LogAktivitas::query()->max('id'), $jumlahNotifikasi, $this->penandaWaktu()]));
    }

    private function penandaWaktu(): string
    {
        [$tanggal, $jam] = explode(' ', now('Asia/Makassar')->format('Y-m-d H:i:00'));
        $buka = $jam >= AturanOperasionalService::JAM_BUKA && $jam < AturanOperasionalService::JAM_TUTUP;
        $pergantian = collect([Pertemuan::class, Peminjaman::class])->map(fn (string $kegiatan) => (int) $kegiatan::query()
            ->whereDate('tanggal', $tanggal)
            ->selectRaw(
                'SUM(CASE WHEN jam_mulai <= ? THEN 1 ELSE 0 END) + SUM(CASE WHEN jam_selesai <= ? THEN 1 ELSE 0 END) AS jumlah',
                [$jam, $jam],
            )
            ->value('jumlah'));

        return implode('|', [$tanggal, (int) $buka, ...$pergantian]);
    }
}

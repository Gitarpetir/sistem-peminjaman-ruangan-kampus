<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\URL;

class PenandaPerubahanService
{
    private const STATUS_PEMINJAMAN = ['disetujui', 'selesai'];

    public function alamat(User $pengguna): string
    {
        return URL::signedRoute('pembaruan', ['pengguna' => $pengguna->id], absolute: false);
    }

    public function versi(int $penggunaId): string
    {
        $notifikasi = DatabaseNotification::query()
            ->where('notifiable_type', Relation::getMorphAlias(User::class))
            ->where('notifiable_id', $penggunaId)
            ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) AS belum_dibaca')
            ->first();

        return hash('xxh128', implode('|', [
            LogAktivitas::query()->max('id'),
            (int) ($notifikasi?->total ?? 0),
            (int) ($notifikasi?->belum_dibaca ?? 0),
            $this->penandaWaktu(),
        ]));
    }

    private function penandaWaktu(): string
    {
        [$tanggal, $jam] = explode(' ', now('Asia/Makassar')->format('Y-m-d H:i:00'));
        $buka = $jam >= AturanOperasionalService::JAM_BUKA && $jam < AturanOperasionalService::JAM_TUTUP;
        $pertemuan = $this->hitungPergantian(
            Pertemuan::query()->whereHas('jadwal', fn (Builder $query) => $query->whereNull('deleted_at')),
            $tanggal,
            $jam,
        );
        $peminjaman = $this->hitungPergantian(
            Peminjaman::query()->whereIn('status', self::STATUS_PEMINJAMAN),
            $tanggal,
            $jam,
        );

        return implode('|', [$tanggal, (int) $buka, $pertemuan, $peminjaman]);
    }

    private function hitungPergantian(Builder $query, string $tanggal, string $jam): int
    {
        return (int) $query
            ->whereDate('tanggal', $tanggal)
            ->selectRaw(
                'SUM(CASE WHEN jam_mulai <= ? THEN 1 ELSE 0 END) + SUM(CASE WHEN jam_selesai <= ? THEN 1 ELSE 0 END) AS jumlah',
                [$jam, $jam],
            )
            ->value('jumlah');
    }
}

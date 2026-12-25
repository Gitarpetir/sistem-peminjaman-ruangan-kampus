<?php

namespace App\Services;

use App\Models\LogAktivitas;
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

        return hash('xxh128', LogAktivitas::query()->max('id').'|'.$jumlahNotifikasi);
    }
}

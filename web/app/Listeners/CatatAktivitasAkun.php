<?php

namespace App\Listeners;

use App\Events\AktivitasAkunDosen;
use App\Events\AktivitasAkunMahasiswa;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use RuntimeException;

class CatatAktivitasAkun
{
    public function handle(AktivitasAkunDosen|AktivitasAkunMahasiswa $event): void
    {
        $akunId = $event instanceof AktivitasAkunDosen ? $event->dosenId : $event->mahasiswaId;

        $log = new LogAktivitas([
            'pelaku_id' => $event->pelakuId,
            'jenis_tindakan' => $event->tindakan,
            'subjek_type' => Relation::getMorphAlias(User::class),
            'subjek_id' => $akunId,
            'pengguna_terkait_id' => $akunId,
            'status_sebelum' => $event->sebelum,
            'status_sesudah' => $event->sesudah,
            'data' => ['kolom_berubah' => $event->kolomBerubah],
        ]);
        $log->created_at = $event->waktu;

        if (! $log->save()) {
            throw new RuntimeException('Pencatatan aktivitas akun gagal.');
        }
    }
}

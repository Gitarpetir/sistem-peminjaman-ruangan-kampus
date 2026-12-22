<?php

namespace App\Listeners;

use App\Events\AktivitasPj;
use App\Models\LogAktivitas;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use Illuminate\Database\Eloquent\Relations\Relation;
use RuntimeException;

class CatatAktivitasPj
{
    // Sinkron agar kegagalan pencatatan membatalkan perubahan PJ.
    public function handle(AktivitasPj $event): void
    {
        $subjek = $event->penugasanId === null ? PengajuanPj::class : PenugasanPj::class;

        $log = new LogAktivitas([
            'pelaku_id' => $event->pelakuId,
            'jenis_tindakan' => $event->tindakan,
            'subjek_type' => Relation::getMorphAlias($subjek),
            'subjek_id' => $event->penugasanId ?? $event->pengajuanId,
            'pengguna_terkait_id' => $event->mahasiswaId,
            'semester_id' => $event->semesterId,
            'status_sebelum' => $event->sebelum,
            'status_sesudah' => $event->sesudah,
            'alasan' => $event->alasan,
            'data' => [
                'kelas_id' => $event->kelasId,
                'pengajuan_id' => $event->pengajuanId,
                'penugasan_id' => $event->penugasanId,
            ],
        ]);
        $log->created_at = $event->waktu;
        if (! $log->save()) {
            throw new RuntimeException('Pencatatan aktivitas PJ gagal.');
        }
    }
}

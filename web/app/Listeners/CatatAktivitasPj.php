<?php

namespace App\Listeners;

use App\Events\AktivitasPj;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

class CatatAktivitasPj
{
    // Sinkron agar kegagalan pencatatan membatalkan perubahan PJ.
    public function handle(AktivitasPj $event): void
    {
        $subjek = $event->penugasanId === null ? PengajuanPj::class : PenugasanPj::class;

        DB::table('log_aktivitas')->insert([
            'pelaku_id' => $event->pelakuId,
            'jenis_tindakan' => $event->tindakan,
            'subjek_type' => Relation::getMorphAlias($subjek),
            'subjek_id' => $event->penugasanId ?? $event->pengajuanId,
            'pengguna_terkait_id' => $event->mahasiswaId,
            'semester_id' => $event->semesterId,
            'status_sebelum' => $event->sebelum,
            'status_sesudah' => $event->sesudah,
            'alasan' => $event->alasan,
            'data' => json_encode([
                'kelas_id' => $event->kelasId,
                'pengajuan_id' => $event->pengajuanId,
                'penugasan_id' => $event->penugasanId,
            ], JSON_THROW_ON_ERROR),
            'created_at' => $event->waktu,
        ]);
    }
}

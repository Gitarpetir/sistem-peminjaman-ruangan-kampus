<?php

namespace App\Notifications;

use App\Models\PengajuanJadwalPermanen;
use Illuminate\Notifications\Notification;

class StatusPerubahanPermanen extends Notification
{
    public function __construct(private readonly PengajuanJadwalPermanen $pengajuan) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $jadwal = $this->pengajuan->jadwal;
        $keterangan = $this->pengajuan->status === 'disetujui'
            ? 'Berlaku mulai '.$this->pengajuan->tanggal_efektif->copy()->locale('id')->translatedFormat('j F Y').'.'
            : "Alasan: {$this->pengajuan->alasan_keputusan}";

        return [
            'judul' => "Perubahan jadwal {$jadwal->mataKuliah->nama} {$this->pengajuan->status}",
            'pesan' => "{$jadwal->kelas->nama} ke {$this->pengajuan->usulan->waktu_rutin}. {$keterangan}",
            'status' => $this->pengajuan->status,
            'pengajuan_permanen_id' => $this->pengajuan->id,
        ];
    }
}

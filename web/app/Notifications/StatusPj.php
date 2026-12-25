<?php

namespace App\Notifications;

use App\Models\Kelas;
use Illuminate\Notifications\Notification;

class StatusPj extends Notification
{
    public function __construct(
        private readonly Kelas $kelas,
        private readonly string $status,
        private readonly ?string $alasan,
        private readonly ?int $pengajuanId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $matkul = $this->kelas->mataKuliah->nama;

        return [
            'judul' => match ($this->status) {
                'disetujui' => "Kamu menjadi PJ {$matkul}",
                'dicabut' => "Tugas PJ {$matkul} dicabut",
                'semester_berganti' => "Tugas PJ {$matkul} selesai",
                default => "Pengajuan PJ {$matkul} {$this->status}",
            },
            'pesan' => implode(' ', array_filter([
                "{$this->kelas->nama}, {$this->kelas->semester->nama}.",
                match (true) {
                    $this->status === 'disetujui' => 'Kamu bisa mengatur jadwal kelas ini sampai akhir semester.',
                    filled($this->alasan) => "Alasan: {$this->alasan}",
                    default => null,
                },
            ])),
            'status' => $this->status,
            'pengajuan_pj_id' => $this->pengajuanId,
        ];
    }
}

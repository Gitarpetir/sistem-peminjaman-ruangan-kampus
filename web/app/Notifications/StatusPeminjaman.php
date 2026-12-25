<?php

namespace App\Notifications;

use App\Models\Peminjaman;
use Illuminate\Notifications\Notification;

class StatusPeminjaman extends Notification
{
    private const SARAN_DIALIHKAN = 'Ruangan dipakai untuk perkuliahan. Silakan pilih ruangan atau waktu lain jika masih diperlukan.';

    public function __construct(
        private readonly Peminjaman $peminjaman,
        private readonly ?string $alasan = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $keterangan = match (true) {
            $this->peminjaman->status === 'dialihkan' => self::SARAN_DIALIHKAN,
            filled($this->alasan) => "Alasan: {$this->alasan}",
            default => null,
        };

        return [
            'judul' => "Peminjaman {$this->peminjaman->ruangan->nama} {$this->peminjaman->status}",
            'pesan' => implode(' ', array_filter(["{$this->peminjaman->waktu_lengkap} WITA.", $keterangan])),
            'status' => $this->peminjaman->status,
            'peminjaman_id' => $this->peminjaman->id,
        ];
    }
}

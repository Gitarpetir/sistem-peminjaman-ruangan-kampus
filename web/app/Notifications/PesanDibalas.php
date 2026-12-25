<?php

namespace App\Notifications;

use App\Models\KontakAdmin;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class PesanDibalas extends Notification
{
    private const PANJANG_CUPLIKAN = 160;

    public function __construct(private readonly KontakAdmin $pesan) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'judul' => 'Admin membalas pesanmu',
            'pesan' => Str::limit($this->pesan->balasan, self::PANJANG_CUPLIKAN),
            'status' => $this->pesan->status,
            'kontak_id' => $this->pesan->id,
        ];
    }
}

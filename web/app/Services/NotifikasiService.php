<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class NotifikasiService
{
    private const JUMLAH_TERBARU = 8;

    private const PER_HALAMAN = 15;

    public function terbaru(User $pengguna): Collection
    {
        return $pengguna->notifications()->orderBy('id')->limit(self::JUMLAH_TERBARU)->get();
    }

    public function daftar(User $pengguna): LengthAwarePaginator
    {
        return $pengguna->notifications()->orderBy('id')->paginate(self::PER_HALAMAN);
    }

    public function adaBaru(User $pengguna): bool
    {
        return $pengguna->unreadNotifications()->exists();
    }

    public function tandaiDibaca(User $pengguna, array $daftarId): void
    {
        $pengguna->unreadNotifications()->whereIn('id', $daftarId)->update(['read_at' => now()]);
    }

    public function tujuan(DatabaseNotification $notifikasi): string
    {
        $data = $notifikasi->data;

        return match (true) {
            isset($data['peminjaman_id']) => route('mahasiswa.peminjaman.index', ['buka' => $data['peminjaman_id']]),
            isset($data['pengajuan_permanen_id']) => route('mahasiswa.pj.kelas', ['buka' => $data['pengajuan_permanen_id']]),
            isset($data['pengajuan_pj_id']) && $data['status'] !== 'disetujui' => route('mahasiswa.pj.pengajuan', ['tab' => 'saya', 'buka' => $data['pengajuan_pj_id']]),
            isset($data['kontak_id']) => route('mahasiswa.kontak-admin.index', ['buka' => $data['kontak_id']]),
            default => route('mahasiswa.pj.kelas'),
        };
    }
}

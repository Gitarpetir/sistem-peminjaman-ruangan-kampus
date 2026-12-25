<?php

namespace App\Services;

use App\Models\PengajuanPj;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class MenuService
{
    private const JUMLAH_MENU_HP = 4;

    public function __construct(
        private readonly AksesPjService $aksesPj,
        private readonly PersetujuanPeminjamanService $persetujuan,
        private readonly PersetujuanPermanenService $permanen,
    ) {}

    public function untuk(User $pengguna): Collection
    {
        $menu = match ($pengguna->role) {
            User::ROLE_ADMIN => $this->admin(),
            User::ROLE_DOSEN => $this->dosen(),
            default => $this->mahasiswa(),
        };

        return collect($menu)
            ->filter(fn (array $butir) => Route::has($butir['rute']))
            ->values()
            ->map(fn (array $butir, int $urutan) => [
                'label' => $butir['label'],
                'ekor' => $butir['ekor'] ?? null,
                'singkat' => $butir['singkat'] ?? null,
                'ikon' => $butir['ikon'],
                'url' => route($butir['rute']),
                'aktif' => request()->routeIs($butir['rute'], ...$butir['pola']),
                'jumlah' => $butir['jumlah'] ?? 0,
                'sisa' => $pengguna->role === User::ROLE_ADMIN && $urutan >= self::JUMLAH_MENU_HP,
            ]);
    }

    public function peran(User $pengguna): string
    {
        return match ($pengguna->role) {
            User::ROLE_ADMIN => 'Admin Prodi',
            User::ROLE_DOSEN => 'Dosen',
            default => $this->aksesPj->punyaPenugasanAktif() ? 'Mahasiswa, PJ Aktif' : 'Mahasiswa',
        };
    }

    private function admin(): array
    {
        return [
            $this->butir('Beranda', 'beranda', 'admin.dashboard'),
            $this->butir('Pengajuan', 'pengajuan', 'admin.peminjaman.index', ['admin.peminjaman.*', 'admin.pj.*', 'admin.permanen.*', 'admin.kontak-admin.*']) + ['jumlah' => $this->pengajuanMenunggu()],
            $this->butir('Jadwal', 'jadwal', 'admin.jadwal.kalender', ['admin.jadwal.*']),
            $this->butir('Kelas', 'kelas', 'admin.kelas.index', ['admin.kelas.*', 'admin.semester.*']),
            $this->butir('Ruangan', 'ruangan', 'admin.ruangan.index', ['admin.ruangan.*']),
            $this->butir('Pengguna', 'pengguna', 'admin.mahasiswa.index', ['admin.mahasiswa.*', 'admin.dosen.*']),
            $this->butir('Riwayat', 'riwayat', 'admin.riwayat.index', ['admin.riwayat.*']),
        ];
    }

    private function dosen(): array
    {
        return [
            $this->butir('Jadwal', 'jadwal', 'dosen.jadwal.index', ['dosen.jadwal.*']),
        ];
    }

    private function mahasiswa(): array
    {
        return [
            $this->butir('Beranda', 'beranda', 'mahasiswa.dashboard', ['mahasiswa.ketersediaan.*']),
            $this->butir('Jadwal', 'jadwal', 'mahasiswa.jadwal.index', ['mahasiswa.jadwal.*']),
            $this->butir('Ruangan', 'ruangan', 'mahasiswa.ruangan.index', ['mahasiswa.ruangan.*']),
            $this->butir('Peminjaman', 'peminjaman', 'mahasiswa.peminjaman.index', ['mahasiswa.peminjaman.*', 'mahasiswa.riwayat.*']),
            $this->aksesPj->punyaPenugasanAktif()
                ? $this->butir('Mata kuliah', 'kelas', 'mahasiswa.pj.kelas', ['mahasiswa.pj.*']) + ['ekor' => 'saya', 'singkat' => 'Kelas']
                : $this->butir('Jadi PJ', 'pj', 'mahasiswa.pj.pengajuan', ['mahasiswa.pj.*']),
        ];
    }

    private function butir(string $label, string $ikon, string $rute, array $pola = []): array
    {
        return compact('label', 'ikon', 'rute', 'pola');
    }

    private function pengajuanMenunggu(): int
    {
        return $this->persetujuan->jumlahMenunggu() + $this->permanen->jumlahMenunggu() + PengajuanPj::query()
            ->where('status', 'menunggu')
            ->whereRelation('kelas.semester', 'aktif', 1)
            ->count();
    }
}

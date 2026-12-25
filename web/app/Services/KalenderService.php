<?php

namespace App\Services;

use App\Models\MataKuliah;
use App\Models\Peminjaman;
use App\Models\Pertemuan;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KalenderService
{
    private const STATUS_PEMINJAMAN = ['disetujui', 'selesai'];

    private const RELASI_PERTEMUAN = [
        'ruangan:id,nama',
        'jadwal.mataKuliah:id,nama',
        'jadwal.kelas:id,nama',
        'jadwal.kelas.penugasanAktif.mahasiswa:id,name',
        'perpindahan.ruanganAsal:id,nama',
    ];

    public function __construct(private readonly AksesPjService $aksesPj) {}

    public function rentang(string $tampilan, CarbonInterface $tanggal): array
    {
        return match ($tampilan) {
            'mingguan' => [
                $tanggal->copy()->startOfWeek(CarbonInterface::MONDAY),
                $tanggal->copy()->endOfWeek(CarbonInterface::SUNDAY),
            ],
            'bulanan' => [
                $tanggal->copy()->startOfMonth()->startOfWeek(CarbonInterface::MONDAY),
                $tanggal->copy()->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY),
            ],
            default => [$tanggal->copy()->startOfDay(), $tanggal->copy()->endOfDay()],
        };
    }

    public function pilihanFilter(): array
    {
        return [
            'ruangans' => Ruangan::query()
                ->orderBy('jenis')
                ->orderBy('nama')
                ->get(['id', 'nama', 'jenis', 'kapasitas', 'is_aktif']),
            'mataKuliahs' => MataKuliah::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
        ];
    }

    public function namaSemester(CarbonInterface $tanggal): ?string
    {
        $semester = Semester::query()
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->orderByDesc('aktif')
            ->first(['tahun_akademik', 'jenis']);

        return $semester ? 'Semester '.ucfirst($semester->jenis)." {$semester->tahun_akademik}" : null;
    }

    public function kegiatan(CarbonInterface $mulai, CarbonInterface $sampai, User $pengguna, array $filter = []): Collection
    {
        $kelasSaya = ($filter['mata_kuliah_saya'] ?? false) ? $this->aksesPj->kelasDipegang() : [];

        return $this->pertemuan($mulai, $sampai, $pengguna, $filter, $kelasSaya)
            ->concat($this->peminjaman($mulai, $sampai, $pengguna, $filter, $kelasSaya))
            ->sortBy(['tanggal', 'jam_mulai', 'ruangan'])
            ->values();
    }

    private function pertemuan(CarbonInterface $mulai, CarbonInterface $sampai, User $pengguna, array $filter, array $kelasSaya): Collection
    {
        $jenis = $filter['jenis'] ?? null;
        if ($jenis === 'peminjaman') {
            return collect();
        }

        return $this->padaRentang(Pertemuan::query(), $mulai, $sampai, $filter)
            ->when($jenis === 'perubahan_sementara', fn (Builder $query) => $query->where('dipindahkan', true))
            ->whereHas('jadwal', fn (Builder $query) => $query
                ->when(in_array($jenis, ['kuliah', 'praktikum'], true), fn (Builder $query) => $query->where('jenis_kegiatan', $jenis))
                ->when($filter['mata_kuliah_id'] ?? null, fn (Builder $query, $id) => $query->where('mata_kuliah_id', $id))
                ->when($kelasSaya, fn (Builder $query) => $query->whereIn('kelas_id', $kelasSaya)))
            ->with(self::RELASI_PERTEMUAN)
            ->get()
            ->toBase()
            ->filter($this->tetapBerlaku(...))
            ->map(fn (Pertemuan $pertemuan) => $this->kegiatanPertemuan($pertemuan, $pengguna));
    }

    private function peminjaman(CarbonInterface $mulai, CarbonInterface $sampai, User $pengguna, array $filter, array $kelasSaya): Collection
    {
        $jenis = $filter['jenis'] ?? 'peminjaman';
        if ($jenis !== 'peminjaman' || filled($filter['mata_kuliah_id'] ?? null) || $kelasSaya !== []) {
            return collect();
        }

        return $this->padaRentang(Peminjaman::query(), $mulai, $sampai, $filter)
            ->whereIn('status', self::STATUS_PEMINJAMAN)
            ->with(['ruangan:id,nama', 'pemohon:id,name'])
            ->get()
            ->toBase()
            ->map(fn (Peminjaman $peminjaman) => $this->kegiatanPeminjaman($peminjaman, $pengguna));
    }

    private function padaRentang(Builder $query, CarbonInterface $mulai, CarbonInterface $sampai, array $filter): Builder
    {
        return $query
            ->where('tanggal', '>=', $mulai->toDateString())
            ->where('tanggal', '<', $sampai->copy()->addDay()->toDateString())
            ->when($filter['ruangan_id'] ?? null, fn (Builder $query, $id) => $query->where('ruangan_id', $id));
    }

    private function tetapBerlaku(Pertemuan $pertemuan): bool
    {
        $dihapusPada = $pertemuan->jadwal->deleted_at;

        return $dihapusPada === null
            || $pertemuan->tanggal->copy()->setTimeFromTimeString($pertemuan->jam_mulai)->lte($dihapusPada);
    }

    private function kegiatanPertemuan(Pertemuan $pertemuan, User $pengguna): array
    {
        $jadwal = $pertemuan->jadwal;
        $pj = $jadwal->kelas->penugasanAktif?->mahasiswa;
        $bolehLihatAlasan = $pengguna->role === User::ROLE_ADMIN || $pj?->id === $pengguna->id;

        return [
            ...$this->waktuDanTempat($pertemuan),
            'jenis' => $pertemuan->dipindahkan ? 'perubahan_sementara' : $jadwal->jenis_kegiatan,
            'jenis_kegiatan' => $jadwal->jenis_kegiatan,
            'mata_kuliah' => $jadwal->mataKuliah->nama,
            'kelas_id' => $jadwal->kelas_id,
            'kelas' => $jadwal->kelas->nama,
            'pj' => $pj?->name,
            ...($this->bolehUbahJadwal($pertemuan, $pengguna) ? ['jadwal_id' => $jadwal->id] : []),
            ...($this->bolehPindahkan($pertemuan, $pj, $pengguna) ? ['pertemuan_id' => $pertemuan->id] : []),
            'keterangan_perubahan' => $pertemuan->dipindahkan ? $this->keteranganPerubahan($pertemuan, $bolehLihatAlasan) : null,
        ];
    }

    private function bolehUbahJadwal(Pertemuan $pertemuan, User $pengguna): bool
    {
        return $pengguna->role === User::ROLE_ADMIN
            && $pertemuan->jadwal->deleted_at === null
            && $pertemuan->tanggal->toDateString() >= today('Asia/Makassar')->toDateString();
    }

    private function bolehPindahkan(Pertemuan $pertemuan, ?User $pj, User $pengguna): bool
    {
        return $pj?->id === $pengguna->id
            && $pertemuan->jadwal->deleted_at === null
            && $pertemuan->mulai_pada->isFuture();
    }

    private function kegiatanPeminjaman(Peminjaman $peminjaman, User $pengguna): array
    {
        $bolehLihatPeminjam = $pengguna->role === User::ROLE_ADMIN || $peminjaman->pemohon_id === $pengguna->id;

        return [
            ...$this->waktuDanTempat($peminjaman),
            'jenis' => 'peminjaman',
            'judul' => 'Peminjaman Ruangan',
            'can_view_borrower' => $bolehLihatPeminjam,
            ...($bolehLihatPeminjam ? [
                'peminjaman_id' => $peminjaman->id,
                'peminjam' => $peminjaman->pemohon->name,
                'keperluan' => $peminjaman->keperluan,
            ] : []),
        ];
    }

    private function waktuDanTempat(Pertemuan|Peminjaman $kegiatan): array
    {
        return [
            'ruangan_id' => $kegiatan->ruangan_id,
            'ruangan' => $kegiatan->ruangan->nama,
            'tanggal' => $kegiatan->tanggal->toDateString(),
            'tanggal_label' => $this->tanggalLengkap($kegiatan->tanggal),
            'jam_mulai' => $this->jam($kegiatan->jam_mulai),
            'jam_selesai' => $this->jam($kegiatan->jam_selesai),
        ];
    }

    private function keteranganPerubahan(Pertemuan $pertemuan, bool $denganAlasan): string
    {
        $pertama = $pertemuan->asal;
        if ($pertama === null) {
            return 'Dipindahkan sementara dari jadwal utama.';
        }

        return "Dipindahkan dari {$this->tanggalLengkap($pertama->tanggal_asal)}"
            ." pukul {$this->jam($pertama->jam_mulai_asal)}–{$this->jam($pertama->jam_selesai_asal)} WITA"
            ." di {$pertama->ruanganAsal->nama}."
            .($denganAlasan ? " Alasan: {$pertemuan->perpindahan->where('status', 'berlaku')->sortByDesc('id')->first()->alasan}" : '');
    }

    private function tanggalLengkap(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('l, d F Y');
    }

    private function jam(string $jam): string
    {
        return str_replace(':', '.', substr($jam, 0, 5));
    }
}

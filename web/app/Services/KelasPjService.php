<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\PengajuanPj;
use App\Models\PenugasanPj;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KelasPjService
{
    private const JUMLAH_PERTEMUAN = 4;

    public function __construct(
        private readonly AksesPjService $aksesPj,
        private readonly KalenderService $kalender,
    ) {}

    public function dipegang(User $mahasiswa): Collection
    {
        $penugasan = $this->aksesPj->penugasan();
        if ($penugasan->isEmpty()) {
            return collect();
        }

        $pertemuan = $this->pertemuanMendatang($mahasiswa, $penugasan->first()->kelas->semester)->groupBy('kelas_id');

        return $penugasan->toBase()->map(fn (PenugasanPj $tugas) => [
            'penugasan' => $tugas,
            'kelas' => $tugas->kelas,
            'pertemuan' => $pertemuan->get($tugas->kelas_id, collect())->take(self::JUMLAH_PERTEMUAN),
        ]);
    }

    public function semesterAktif(): ?Semester
    {
        return Semester::query()->where('aktif', 1)->first();
    }

    public function tanpaPj(User $mahasiswa, ?string $cari): LengthAwarePaginator
    {
        return Kelas::query()
            ->select('kelas.*')
            ->join('mata_kuliah', 'mata_kuliah.id', '=', 'kelas.mata_kuliah_id')
            ->where('mata_kuliah.jenis', 'teori')
            ->whereRelation('semester', 'aktif', 1)
            ->doesntHave('penugasanAktif')
            ->when(filled($cari), fn (Builder $query) => $this->cari($query, $cari))
            ->with([
                'mataKuliah:id,kode,nama,sks',
                'semester:id,tahun_akademik,jenis',
                'jadwalTerbaru.ruangan:id,nama',
                'pengajuanPj' => fn ($query) => $query->where('status', 'menunggu')->where('mahasiswa_id', $mahasiswa->id),
            ])
            ->withCount(['pengajuanPj as pengaju_lain_count' => fn (Builder $query) => $query->where('status', 'menunggu')->where('mahasiswa_id', '!=', $mahasiswa->id)])
            ->orderBy('mata_kuliah.nama')
            ->orderBy('kelas.nama')
            ->orderBy('kelas.id')
            ->paginate(15)
            ->appends(array_filter(['q' => $cari]));
    }

    public function pengajuan(User $mahasiswa): LengthAwarePaginator
    {
        return PengajuanPj::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->with(['kelas.mataKuliah:id,kode,nama,sks', 'kelas.semester:id,tahun_akademik,jenis', 'kelas.jadwalTerbaru.ruangan:id,nama', 'penugasan'])
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate(10)
            ->withQueryString();
    }

    public function jumlahMenunggu(User $mahasiswa): int
    {
        return PengajuanPj::query()->where('mahasiswa_id', $mahasiswa->id)->where('status', 'menunggu')->count();
    }

    private function pertemuanMendatang(User $mahasiswa, Semester $semester): Collection
    {
        $sekarang = now('Asia/Makassar');

        return $this->kalender
            ->kegiatan($sekarang, $semester->tanggal_selesai, $mahasiswa, ['mata_kuliah_saya' => true])
            ->filter(fn (array $kegiatan) => "{$kegiatan['tanggal']} {$kegiatan['jam_selesai']}" > $sekarang->format('Y-m-d H.i'))
            ->values();
    }

    private function cari(Builder $query, string $kataKunci): void
    {
        $pola = '%'.strtr($kataKunci, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $query->whereRaw("(mata_kuliah.nama LIKE ? ESCAPE '!' OR mata_kuliah.kode LIKE ? ESCAPE '!' OR kelas.nama LIKE ? ESCAPE '!')", [$pola, $pola, $pola]);
    }
}

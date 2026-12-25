<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\Pertemuan;
use App\Models\Ruangan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class KetersediaanService
{
    public const JAM_LEWAT = 'Jam mulai sudah lewat. Pilih jam berikutnya.';

    private const BATAS_PENCARIAN = '17:00';

    private const JAM_AWAL = ['08:00', '10:00'];

    public function __construct(
        private readonly RuanganService $ruangan,
        private readonly AturanOperasionalService $aturan,
        private readonly BentrokService $bentrok,
        private readonly KalenderService $kalender,
    ) {}

    public function ruanganTersedia(CarbonInterface $tanggal, string $jamMulai, string $jamSelesai, array $filter = []): Collection
    {
        if ($this->sudahLewat($tanggal, $jamMulai)) {
            return collect();
        }

        [$mulai, $selesai] = ["$jamMulai:00", "$jamSelesai:00"];
        $terisi = $this->bentrok->ruanganTerisi([$tanggal->toDateString()], $mulai, $selesai);

        return $this->ruangan->daftar([...$filter, 'status' => 'aktif'])
            ->toBase()
            ->reject(fn (Ruangan $ruangan) => in_array($ruangan->id, $terisi, true)
                || $this->aturan->pelanggaran($ruangan, $tanggal->dayOfWeekIso, $mulai, $selesai) !== [])
            ->values();
    }

    public function status(Collection $ruangans, CarbonInterface $tanggal, string $jamMulai, string $jamSelesai): Collection
    {
        $terisi = $this->bentrok->ruanganTerisi([$tanggal->toDateString()], $jamMulai, $jamSelesai);

        return $ruangans->mapWithKeys(fn (Ruangan $ruangan) => [
            $ruangan->id => match (true) {
                $this->aturan->pelanggaran($ruangan, $tanggal->dayOfWeekIso, $jamMulai, $jamSelesai) !== [] => 'Tutup',
                in_array($ruangan->id, $terisi, true) => 'Terisi',
                default => 'Kosong',
            },
        ]);
    }

    public function denah(CarbonInterface $tanggal): Collection
    {
        $terisi = $this->bentrok->waktuTerisi($tanggal->toDateString());

        return $this->ruangan->daftar(['status' => 'aktif'])
            ->toBase()
            ->map(fn (Ruangan $ruangan) => [
                'id' => $ruangan->id,
                'nama' => $ruangan->nama,
                'nama_singkat' => $ruangan->nama_singkat,
                'jenis' => $ruangan->jenis,
                'kapasitas' => $ruangan->kapasitas,
                'fasilitas' => $ruangan->ringkasan_fasilitas,
                'url' => route('mahasiswa.ruangan.show', $ruangan->id),
                'tutup' => $this->aturan->pelanggaran(
                    $ruangan,
                    $tanggal->dayOfWeekIso,
                    AturanOperasionalService::JAM_BUKA,
                    AturanOperasionalService::JAM_TUTUP,
                ) !== [],
                'terisi' => $terisi->get($ruangan->id, collect())
                    ->map(fn (Pertemuan|Peminjaman $kegiatan) => [
                        $this->menit($kegiatan->jam_mulai),
                        $this->menit($kegiatan->jam_selesai),
                    ])
                    ->values(),
            ]);
    }

    public function tanggalAwal(): CarbonInterface
    {
        $sekarang = now('Asia/Makassar');
        $tanggal = $sekarang->copy()->startOfDay();

        if ($sekarang->format('H:i') > self::BATAS_PENCARIAN) {
            $tanggal->addDay();
        }

        return $tanggal->isSunday() ? $tanggal->addDay() : $tanggal;
    }

    public function jamAwal(CarbonInterface $tanggal): array
    {
        $jamBerikutnya = now('Asia/Makassar')->subMinute()->startOfHour()->addHour()->hour;

        return $tanggal->isToday() && $jamBerikutnya > 8
            ? [sprintf('%02d:00', min($jamBerikutnya, 17)), sprintf('%02d:00', min($jamBerikutnya + 2, 18))]
            : self::JAM_AWAL;
    }

    public function linimasa(Ruangan $ruangan, CarbonInterface $tanggal, User $pengguna): Collection
    {
        [$buka, $tutup] = [$this->jam(AturanOperasionalService::JAM_BUKA), $this->jam(AturanOperasionalService::JAM_TUTUP)];
        $pelanggaran = $this->aturan->pelanggaran(
            $ruangan,
            $tanggal->dayOfWeekIso,
            AturanOperasionalService::JAM_BUKA,
            AturanOperasionalService::JAM_TUTUP,
        );
        if ($pelanggaran !== []) {
            return collect([$this->slot('diblokir', $buka, $tutup, reset($pelanggaran))]);
        }

        $kegiatan = $this->kalender->kegiatan($tanggal, $tanggal, $pengguna, ['ruangan_id' => $ruangan->id]);
        $menunggu = $this->pengajuanMenunggu($ruangan, $tanggal);
        $sekarang = $this->batasWaktuLewat($tanggal, $buka, $tutup);
        $slots = collect();
        $posisi = $buka;

        foreach ($kegiatan as $item) {
            $slots = $slots->concat($this->slotKosong($posisi, $item['jam_mulai'], $sekarang, $menunggu));
            $slots->push($this->slot($item['jenis'], $item['jam_mulai'], $item['jam_selesai'], $this->label($item)));
            $posisi = max($posisi, $item['jam_selesai']);
        }

        return $slots->concat($this->slotKosong($posisi, $tutup, $sekarang, $menunggu))->values();
    }

    public function sudahLewat(CarbonInterface $tanggal, string $jamMulai): bool
    {
        return $tanggal->copy()->setTimeFromTimeString($jamMulai)->lt(now('Asia/Makassar')->startOfMinute());
    }

    private function slotKosong(string $mulai, string $selesai, string $sekarang, Collection $menunggu): array
    {
        $batas = min(max($mulai, $sekarang), $selesai);

        return array_filter([
            $mulai < $batas ? $this->slot('diblokir', $mulai, $batas, 'Waktu sudah lewat') : null,
            $batas < $selesai ? [
                ...$this->slot('kosong', $batas, $selesai, 'Kosong / Tersedia'),
                'has_pending' => $menunggu->contains(fn (array $jam) => $jam['mulai'] < $selesai && $jam['selesai'] > $batas),
            ] : null,
        ]);
    }

    private function slot(string $status, string $mulai, string $selesai, string $label): array
    {
        return [
            'status' => $status,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
            'label' => $label,
            'has_pending' => false,
        ];
    }

    private function label(array $kegiatan): string
    {
        return $kegiatan['jenis'] === 'peminjaman'
            ? $kegiatan['judul']
            : "{$kegiatan['mata_kuliah']} ({$kegiatan['kelas']})";
    }

    private function pengajuanMenunggu(Ruangan $ruangan, CarbonInterface $tanggal): Collection
    {
        return Peminjaman::query()
            ->where('ruangan_id', $ruangan->id)
            ->where('status', 'menunggu')
            ->whereDate('tanggal', $tanggal->toDateString())
            ->get(['jam_mulai', 'jam_selesai'])
            ->toBase()
            ->map(fn (Peminjaman $peminjaman) => [
                'mulai' => $this->jam($peminjaman->jam_mulai),
                'selesai' => $this->jam($peminjaman->jam_selesai),
            ]);
    }

    private function menit(string $jam): int
    {
        [$jamnya, $menit] = array_map('intval', explode(':', $jam));

        return $jamnya * 60 + $menit;
    }

    private function batasWaktuLewat(CarbonInterface $tanggal, string $buka, string $tutup): string
    {
        return match (true) {
            $tanggal->isToday() => now('Asia/Makassar')->format('H.i'),
            $tanggal->isPast() => $tutup,
            default => $buka,
        };
    }

    private function jam(string $jam): string
    {
        return str_replace(':', '.', substr($jam, 0, 5));
    }
}

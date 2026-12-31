<?php

namespace App\View\Components;

use App\Models\MataKuliah;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\AksesPjService;
use App\Services\AturanOperasionalService;
use App\Services\KetersediaanService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class PapanJadwal extends Component
{
    public const JENIS = [
        'kuliah' => 'Kuliah',
        'praktikum' => 'Praktikum',
        'peminjaman' => 'Peminjaman',
        'perubahan_sementara' => 'Dipindahkan',
    ];

    private const TAMPILAN = ['harian' => 'Hari', 'mingguan' => 'Minggu', 'bulanan' => 'Bulan'];

    private const MENIT_BUKA = 360;

    private const MENIT_SEHARI = 720;

    private const PEMBULATAN_KINI = 10;

    public CarbonInterface $tanggal;

    public CarbonInterface $hariIni;

    public Collection $ruangAktif;

    public ?Ruangan $ruang;

    public Collection $kegiatan;

    public array $filter;

    public bool $bisaSaringMilik;

    public bool $untukMeminjam;

    public Collection $pemakaianKini;

    public function __construct(
        private readonly AturanOperasionalService $aturan,
        AksesPjService $aksesPj,
        KetersediaanService $ketersediaan,
        public string $alamat,
        Collection $events,
        public Collection $ruangans,
        public Collection $mataKuliahs,
        public string $viewMode,
        string $selectedDate,
    ) {
        $this->tanggal = Carbon::parse($selectedDate, 'Asia/Makassar');
        $this->hariIni = today('Asia/Makassar');
        $this->filter = array_filter(request()->only(['ruangan_id', 'mata_kuliah_id', 'jenis', 'mata_kuliah_saya']), filled(...));
        $this->ruangAktif = $ruangans->where('is_aktif', true)->values();
        $this->ruang = $ruangans->find($this->filter['ruangan_id'] ?? null)
            ?? ($viewMode === 'mingguan' ? $this->ruangAktif->first() : null);
        $this->kegiatan = $this->ruang ? $events->where('ruangan_id', $this->ruang->id)->values() : $events;
        $this->untukMeminjam = auth()->user()->role === User::ROLE_MAHASISWA;
        $this->pemakaianKini = $viewMode === 'harian' && $this->tanggal->isSameDay($this->hariIni)
            ? $ketersediaan->pemakaianHariIni($this->lajur())
            : collect();
        $this->bisaSaringMilik = $this->untukMeminjam && $aksesPj->punyaPenugasanAktif();
    }

    public function render(): View
    {
        return view('components.papan-jadwal');
    }

    public function url(array $ubahan = []): string
    {
        $isian = array_filter([
            'view' => $this->viewMode,
            'tanggal' => $this->tanggal->toDateString(),
            ...$this->filter,
            ...$ubahan,
        ], filled(...));

        return $this->alamat.'?'.http_build_query($isian);
    }

    public function geser(int $arah): string
    {
        $tujuan = match ($this->viewMode) {
            'bulanan' => $this->bulanBerikut($arah),
            'mingguan' => $this->tanggal->copy()->addWeeks($arah),
            default => $this->tanggal->copy()->addDays($arah),
        };

        if ($this->viewMode === 'harian' && $tujuan->isSunday()) {
            $tujuan->addDays($arah);
        }

        return $this->url(['tanggal' => $tujuan->toDateString()]);
    }

    public function judul(bool $singkat = false): string
    {
        $bulan = $singkat ? 'M' : 'F';
        $senin = $this->tanggal->copy()->startOfWeek(CarbonInterface::MONDAY);

        return match ($this->viewMode) {
            'bulanan' => $this->tulis($this->tanggal, "$bulan Y"),
            'mingguan' => $senin->isSameMonth($sabtu = $senin->copy()->addDays(5))
                ? $senin->day.'–'.$this->tulis($sabtu, "j $bulan")
                : $this->tulis($senin, 'j M').'–'.$this->tulis($sabtu, 'j M'),
            default => $this->tulis($this->tanggal, $singkat ? 'D, j M' : 'l, j F'),
        };
    }

    public function tampilan(): array
    {
        $tanggal = $this->tanggal->isSunday() ? $this->tanggal->copy()->addDay() : $this->tanggal;

        return collect(self::TAMPILAN)->map(fn (string $label, string $tampilan) => [
            'label' => $label,
            'url' => $this->url(['view' => $tampilan, 'tanggal' => $tanggal->toDateString()]),
            'aktif' => $tampilan === $this->viewMode,
        ])->all();
    }

    public function jenis(): array
    {
        return self::JENIS;
    }

    public function jenisDipilih(): ?string
    {
        return $this->filter['jenis'] ?? null;
    }

    public function hanyaMilikSaya(): bool
    {
        return $this->bisaSaringMilik && (bool) ($this->filter['mata_kuliah_saya'] ?? false);
    }

    public function jumlahSaringan(): int
    {
        return collect($this->filter)
            ->except(['ruangan_id', $this->bisaSaringMilik ? null : 'mata_kuliah_saya'])
            ->filter()
            ->count();
    }

    public function pilihanRuang(): array
    {
        $semua = $this->viewMode === 'mingguan' && $this->ruang ? [] : [['nilai' => $this->url(['ruangan_id' => null]), 'teks' => 'Semua ruangan']];

        return [
            ...$semua,
            ...$this->ruangans
                ->filter(fn (Ruangan $ruangan) => $ruangan->is_aktif || $ruangan->is($this->ruang))
                ->map(fn (Ruangan $ruangan) => [
                    'nilai' => $this->url(['ruangan_id' => $ruangan->id]),
                    'teks' => $ruangan->nama,
                    'singkat' => $ruangan->nama_singkat,
                ])
                ->values(),
        ];
    }

    public function pilihanMataKuliah(bool $sebagaiUrl = true): array
    {
        return $this->mataKuliahs
            ->map(fn (MataKuliah $mataKuliah) => ['id' => $mataKuliah->id, 'teks' => $mataKuliah->nama])
            ->prepend(['id' => null, 'teks' => 'Semua mata kuliah'])
            ->map(fn (array $pilihan) => [
                'nilai' => $sebagaiUrl ? $this->url(['mata_kuliah_id' => $pilihan['id']]) : (string) $pilihan['id'],
                'teks' => $pilihan['teks'],
            ])
            ->all();
    }

    public function namaMataKuliah(): string
    {
        return $this->mataKuliahs->find($this->filter['mata_kuliah_id'] ?? null)?->nama ?? 'Semua mata kuliah';
    }

    public function lajur(): Collection
    {
        return $this->ruang
            ? collect([$this->ruang])
            : $this->ruangans->filter(fn (Ruangan $ruangan) => $ruangan->is_aktif || $this->kegiatan->contains('ruangan_id', $ruangan->id));
    }

    public function kegiatanPada(CarbonInterface $tanggal): Collection
    {
        return $this->kegiatan->where('tanggal', $tanggal->toDateString());
    }

    public function hariSeminggu(): Collection
    {
        $senin = $this->tanggal->copy()->startOfWeek(CarbonInterface::MONDAY);

        return collect(range(0, 5))->map(fn (int $urutan) => $senin->copy()->addDays($urutan));
    }

    public function hariSebulan(): Collection
    {
        $awal = $this->tanggal->copy()->startOfMonth()->startOfWeek(CarbonInterface::MONDAY);
        $akhir = $this->tanggal->copy()->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);

        return collect($awal->toPeriod($akhir));
    }

    public function tutup(Ruangan $ruangan, CarbonInterface $tanggal): ?string
    {
        $pelanggaran = $this->aturan->pelanggaran(
            $ruangan,
            $tanggal->dayOfWeekIso,
            AturanOperasionalService::JAM_BUKA,
            AturanOperasionalService::JAM_TUTUP,
        );

        return reset($pelanggaran) ?: null;
    }

    public function petunjukPesan(): ?string
    {
        $hariDitampilkan = $this->viewMode === 'mingguan' ? $this->hariSeminggu() : collect([$this->tanggal]);
        $adaCelah = fn (CarbonInterface $hari) => $this->lajur()->contains(fn (Ruangan $ruangan) => $this->celah($ruangan, $hari) !== null);

        return match (true) {
            ! $this->untukMeminjam || $hariDitampilkan->last()->lt($this->hariIni) => null,
            $this->jumlahSaringan() > 0 => 'disaring',
            $hariDitampilkan->contains($adaCelah) => 'tersedia',
            default => null,
        };
    }

    public function celah(Ruangan $ruangan, CarbonInterface $hari): ?array
    {
        $mulai = $hari->isSameDay($this->hariIni) ? $this->menitKini() : self::MENIT_BUKA;

        if (! $this->untukMeminjam || $this->jumlahSaringan() || $hari->lt($this->hariIni)
            || $mulai >= self::MENIT_BUKA + self::MENIT_SEHARI || $this->tutup($ruangan, $hari)) {
            return null;
        }

        return [
            'alamat' => route('mahasiswa.peminjaman.create', ['ruangan_id' => $ruangan->id, 'tanggal' => $hari->toDateString()]),
            'mulai' => $mulai,
            'terisi' => $this->kegiatanPada($hari)
                ->where('ruangan_id', $ruangan->id)
                ->map(fn (array $kegiatan) => [$this->menit($kegiatan['jam_mulai']), $this->menit($kegiatan['jam_selesai'])])
                ->values(),
        ];
    }

    public function letak(string $jam): float
    {
        return round(($this->menit($jam) - self::MENIT_BUKA) / self::MENIT_SEHARI * 100, 3);
    }

    public function panjang(array $kegiatan): float
    {
        return $this->letak($kegiatan['jam_selesai']) - $this->letak($kegiatan['jam_mulai']);
    }

    public function sebutHari(CarbonInterface $tanggal): string
    {
        return match (true) {
            $tanggal->isSameDay($this->hariIni) => 'Hari ini',
            $tanggal->isSameDay($this->hariIni->copy()->addDay()) => 'Besok',
            default => $this->tulis($tanggal, 'l, j F'),
        };
    }

    private function menit(string $jam): int
    {
        [$jamnya, $menit] = array_map('intval', explode('.', $jam));

        return $jamnya * 60 + $menit;
    }

    private function menitKini(): int
    {
        $berikutnya = $this->menit(now('Asia/Makassar')->format('H.i')) + 1;

        return max(self::MENIT_BUKA, (int) ceil($berikutnya / self::PEMBULATAN_KINI) * self::PEMBULATAN_KINI);
    }

    private function bulanBerikut(int $arah): CarbonInterface
    {
        $bulan = $this->tanggal->copy()->startOfMonth()->addMonths($arah);

        return $bulan->isSameMonth($this->hariIni) ? $this->hariIni->copy() : $bulan;
    }

    public function tulis(CarbonInterface $tanggal, string $format): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat($format);
    }
}

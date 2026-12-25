<?php

namespace App\View\Components;

use App\Models\Fasilitas;
use App\Models\Ruangan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class SaringanRuangan extends Component
{
    public array $filter;

    public function __construct(
        public string $alamat,
        public Collection $daftarFasilitas,
        public array $daftarKapasitas,
        public bool $denganStatus = false,
    ) {
        $this->filter = array_filter(request()->only(['q', 'jenis', 'kapasitas_min', 'fasilitas', 'komputer', ...($denganStatus ? ['status'] : [])]), filled(...));
    }

    public function render(): View
    {
        return view('components.saringan-ruangan');
    }

    public static function pilihanStatus(): array
    {
        return [
            ['nilai' => '', 'teks' => 'Semua status'],
            ['nilai' => 'aktif', 'teks' => 'Aktif'],
            ['nilai' => 'nonaktif', 'teks' => 'Nonaktif'],
        ];
    }

    public static function pilihanJenis(string $semua = 'Semua jenis'): array
    {
        return collect(['' => $semua, ...Ruangan::JENIS])
            ->map(fn (string $teks, string $nilai) => compact('nilai', 'teks'))
            ->values()
            ->all();
    }

    public static function pilihanKapasitas(array $daftarKapasitas, mixed $kini = null, string $semua = 'Semua kapasitas'): array
    {
        return collect([...$daftarKapasitas, (int) $kini])
            ->filter()
            ->unique()
            ->sort()
            ->map(fn (int $jumlah) => ['nilai' => $jumlah, 'teks' => "Minimal {$jumlah} orang", 'singkat' => "Min. {$jumlah} orang"])
            ->prepend(['nilai' => '', 'teks' => $semua])
            ->values()
            ->all();
    }

    public function url(array $ubahan = []): string
    {
        $isian = http_build_query(array_filter([...$this->filter, ...$ubahan], filled(...)));

        return $this->alamat.($isian ? "?{$isian}" : '');
    }

    public function sebagaiUrl(string $kolom, array $pilihan): array
    {
        return array_map(fn (array $butir) => [...$butir, 'nilai' => $this->url([$kolom => $butir['nilai']])], $pilihan);
    }

    public function pilihanFasilitas(): array
    {
        $jumlah = $this->jumlahFasilitas();
        $gabungan = $jumlah > 1 ? [['nilai' => $this->url(), 'teks' => "{$jumlah} fasilitas"]] : [];

        return [
            ...$gabungan,
            ['nilai' => $this->url(['fasilitas' => null, 'komputer' => null]), 'teks' => 'Semua fasilitas'],
            ['nilai' => $this->url(['fasilitas' => null, 'komputer' => 1]), 'teks' => 'Komputer'],
            ...$this->daftarFasilitas->map(fn (Fasilitas $fasilitas) => [
                'nilai' => $this->url(['fasilitas' => [$fasilitas->id], 'komputer' => null]),
                'teks' => $fasilitas->nama,
            ]),
        ];
    }

    public function jumlahSaringan(): int
    {
        return $this->jumlahFasilitas() + count(array_intersect_key($this->filter, array_flip(['jenis', 'kapasitas_min', 'status'])));
    }

    public function memilihFasilitas(int $id): bool
    {
        return in_array($id, array_map('intval', $this->filter['fasilitas'] ?? []), true);
    }

    private function jumlahFasilitas(): int
    {
        return count($this->filter['fasilitas'] ?? []) + (int) isset($this->filter['komputer']);
    }
}

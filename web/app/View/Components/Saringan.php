<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Saringan extends Component
{
    public array $filter;

    public function __construct(
        public string $alamat,
        public string $petunjuk,
        array $filter,
        public array $pemilih = [],
    ) {
        $this->filter = array_filter($filter, filled(...));
    }

    public function render(): View
    {
        return view('components.saringan');
    }

    public function url(string $kolom, mixed $nilai): string
    {
        $isian = http_build_query(array_filter([...$this->filter, $kolom => $nilai], filled(...)));

        return $this->alamat.($isian ? "?{$isian}" : '');
    }

    public function pilihan(string $kolom, array $pilihan): array
    {
        return collect($pilihan)
            ->map(fn (string $teks, string|int $nilai) => ['nilai' => $this->url($kolom, $nilai), 'teks' => $teks])
            ->values()
            ->all();
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\KalenderRequest;
use App\Services\KalenderService;
use Illuminate\View\View;

class KalenderController extends Controller
{
    public function __construct(private readonly KalenderService $kalender) {}

    public function mahasiswa(KalenderRequest $request): View
    {
        return $this->tampilkan('mahasiswa.jadwal.index', $request);
    }

    public function dosen(KalenderRequest $request): View
    {
        return $this->tampilkan('dosen.jadwal.index', $request);
    }

    public function admin(KalenderRequest $request): View
    {
        return $this->tampilkan('admin.jadwal.kalender', $request);
    }

    private function tampilkan(string $view, KalenderRequest $request): View
    {
        [$mulai, $sampai] = $this->kalender->rentang($request->tampilan(), $request->tanggal());

        return view($view, [
            ...$this->kalender->pilihanFilter(),
            'events' => $this->kalender->kegiatan($mulai, $sampai, $request->user(), $request->validated()),
            'semester' => $this->kalender->namaSemester($request->tanggal()),
            'viewMode' => $request->tampilan(),
            'selectedDate' => $request->tanggal()->toDateString(),
        ]);
    }
}

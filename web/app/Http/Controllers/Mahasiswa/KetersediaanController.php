<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\KetersediaanRequest;
use App\Services\KetersediaanService;
use App\Services\RuanganService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class KetersediaanController extends Controller
{
    public function __construct(
        private readonly KetersediaanService $ketersediaan,
        private readonly RuanganService $ruangan,
    ) {}

    public function index(KetersediaanRequest $request): View
    {
        [$tanggal, $jamMulai, $jamSelesai] = $request->waktu();
        $tersedia = $this->ketersediaan->ruanganTersedia($tanggal, $jamMulai, $jamSelesai, $request->validated());
        $ruangans = $this->ruangan->daftar();
        $ruangan = $ruangans->find($request->integer('ruangan_id')) ?? $tersedia->first() ?? $ruangans->first();

        return view('mahasiswa.ketersediaan.index', [
            'ruangans' => $ruangans,
            'daftarFasilitas' => $this->ruangan->daftarFasilitas(),
            'availableRooms' => $tersedia,
            'focusedRoom' => $ruangan,
            'timelineSlots' => $ruangan ? $this->ketersediaan->linimasa($ruangan, $tanggal, $request->user()) : collect(),
            'selectedDate' => $tanggal->toDateString(),
            'selectedStartTime' => $jamMulai,
            'selectedEndTime' => $jamSelesai,
        ]);
    }

    public function denah(KetersediaanRequest $request): JsonResponse
    {
        [$tanggal] = $request->waktu();

        return response()->json($this->ketersediaan->denah($tanggal));
    }
}

<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterRuanganRequest;
use App\Services\RuanganService;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function __construct(private readonly RuanganService $ruangan) {}

    public function index(FilterRuanganRequest $request): View
    {
        return view('mahasiswa.ruangan.index', [
            'ruangans' => $this->ruangan->daftar($request->validated()),
            'daftarFasilitas' => $this->ruangan->daftarFasilitas(),
            'daftarKapasitas' => $this->ruangan->daftarKapasitas(),
        ]);
    }

    public function show(int $ruangan): View
    {
        $daftar = route('mahasiswa.ruangan.index');
        $sebelumnya = url()->previous();

        return view('mahasiswa.ruangan.show', [
            'ruangan' => $this->ruangan->detail($ruangan),
            'kembali' => strtok($sebelumnya, '?') === $daftar ? $sebelumnya : $daftar,
        ]);
    }
}

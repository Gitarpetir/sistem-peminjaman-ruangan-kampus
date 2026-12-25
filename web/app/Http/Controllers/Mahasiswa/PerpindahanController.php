<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerpindahanRequest;
use App\Models\Pertemuan;
use App\Services\PeminjamanService;
use App\Services\PerpindahanService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PerpindahanController extends Controller
{
    public function __construct(
        private readonly PerpindahanService $perpindahan,
        private readonly PeminjamanService $peminjaman,
    ) {}

    public function create(int $pertemuan): View|RedirectResponse
    {
        return $this->jalankan(fn () => view('mahasiswa.pj.perubahan-sementara', [
            'pertemuan' => $this->perpindahan->pertemuan($pertemuan),
            'ruangans' => $this->peminjaman->pilihanRuangan(),
        ]));
    }

    public function pratinjau(PerpindahanRequest $request, int $pertemuan): JsonResponse
    {
        return response()->json($this->perpindahan->pratinjau($pertemuan, $request->validated(), $this->peminjaman->pilihanRuangan()));
    }

    public function store(PerpindahanRequest $request, int $pertemuan): RedirectResponse
    {
        try {
            return $this->jalankan(fn () => $this->keJadwal($this->perpindahan->pindahkan($pertemuan, $request->validated()), 'Pertemuan dipindahkan.'));
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('mahasiswa.pj.pertemuan.pindah', $pertemuan));
        }
    }

    public function kembalikan(int $pertemuan): RedirectResponse
    {
        return $this->jalankan(fn () => $this->keJadwal($this->perpindahan->kembalikan($pertemuan), 'Pertemuan kembali ke jadwal asal.'));
    }

    private function keJadwal(Pertemuan $pertemuan, string $pesan): RedirectResponse
    {
        return to_route('mahasiswa.jadwal.index', ['view' => 'harian', 'tanggal' => $pertemuan->tanggal->toDateString()])->with('success', $pesan);
    }

    private function jalankan(Closure $aksi): View|RedirectResponse
    {
        try {
            return $aksi();
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }

            return to_route('mahasiswa.pj.kelas')->with('error', $exception->getMessage());
        }
    }
}

<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\PerubahanPermanenRequest;
use App\Services\PeminjamanService;
use App\Services\PerubahanPermanenService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PerubahanPermanenController extends Controller
{
    public function __construct(
        private readonly PerubahanPermanenService $permanen,
        private readonly PeminjamanService $peminjaman,
    ) {}

    public function create(int $pertemuan): View
    {
        return view('mahasiswa.pj.perubahan-permanen', [
            'pertemuan' => $this->permanen->pertemuan($pertemuan),
            'ruangans' => $this->peminjaman->pilihanRuangan(),
        ]);
    }

    public function pratinjau(PerubahanPermanenRequest $request, int $pertemuan): JsonResponse
    {
        return response()->json($this->permanen->pratinjau($pertemuan, $request->validated(), $this->peminjaman->pilihanRuangan()));
    }

    public function store(PerubahanPermanenRequest $request, int $pertemuan): RedirectResponse
    {
        try {
            return $this->jalankan('Usulan terkirim. Jadwal lama tetap berlaku sampai Admin Prodi menyetujui.', fn () => $this->permanen->ajukan($pertemuan, $request->validated()));
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('mahasiswa.pj.pertemuan.permanen', $pertemuan));
        }
    }

    public function batalkan(int $pengajuan): RedirectResponse
    {
        return $this->jalankan('Usulan dibatalkan. Jadwal lama tetap berlaku.', fn () => $this->permanen->batalkan($pengajuan));
    }

    private function jalankan(string $pesan, Closure $aksi): RedirectResponse
    {
        try {
            $aksi();
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }

            return to_route('mahasiswa.pj.kelas')->with('error', $exception->getMessage());
        }

        return to_route('mahasiswa.pj.kelas')->with('success', $pesan);
    }
}

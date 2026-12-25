<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeminjamanRequest;
use App\Services\PersetujuanPeminjamanService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PeminjamanController extends Controller
{
    public function __construct(private readonly PersetujuanPeminjamanService $peminjaman) {}

    public function index(PeminjamanRequest $request): View
    {
        $filter = $request->safe()->except(['page', 'buka']);

        return view('admin.peminjaman.index', [
            'daftar' => $this->peminjaman->daftar($filter),
            'dibuka' => $request->validated('buka') ? $this->peminjaman->detail((int) $request->validated('buka')) : null,
            'filter' => $filter,
            'ruangans' => $this->peminjaman->pilihanRuangan(),
        ]);
    }

    public function setujui(PeminjamanRequest $request, int $peminjaman): RedirectResponse
    {
        return $this->jalankan('Disetujui dan masuk ke jadwal.', fn () => $this->peminjaman->setujui($peminjaman, $request->boolean('bersurat')));
    }

    public function tolak(PeminjamanRequest $request, int $peminjaman): RedirectResponse
    {
        return $this->jalankan('Pengajuan ditolak.', fn () => $this->peminjaman->tolak($peminjaman, $request->validated('alasan')));
    }

    public function batalkan(PeminjamanRequest $request, int $peminjaman): RedirectResponse
    {
        return $this->jalankan('Peminjaman dibatalkan. Pemohon sudah diberi tahu.', fn () => $this->peminjaman->batalkan($peminjaman, $request->validated('alasan')));
    }

    public function surat(PeminjamanRequest $request, int $peminjaman): RedirectResponse
    {
        $bersurat = $request->boolean('bersurat');

        return $this->jalankan(
            $bersurat ? 'Surat ditandai sudah diperiksa.' : 'Tanda surat dicabut.',
            fn () => $this->peminjaman->tandaiSurat($peminjaman, $bersurat),
        );
    }

    private function jalankan(string $pesan, Closure $aksi): RedirectResponse
    {
        try {
            $aksi();
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }

            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $pesan);
    }
}

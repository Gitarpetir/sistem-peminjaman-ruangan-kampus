<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\PengajuanPjRequest;
use App\Services\AksesPjService;
use App\Services\KelasPjService;
use App\Services\PenugasanPjService;
use App\Services\PerubahanPermanenService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PjController extends Controller
{
    public function __construct(
        private readonly PenugasanPjService $pj,
        private readonly KelasPjService $kelasPj,
        private readonly AksesPjService $aksesPj,
    ) {}

    public function kelas(Request $request, PerubahanPermanenService $permanen): View|RedirectResponse
    {
        $daftar = $this->kelasPj->dipegang($request->user());

        if ($daftar->isEmpty()) {
            return $request->has('buka') ? to_route('mahasiswa.riwayat.index', ['jenis' => 'jadwal']) : to_route('mahasiswa.pj.pengajuan');
        }

        return view('mahasiswa.pj.mata-kuliah', ['daftar' => $daftar, 'usulan' => $permanen->milik($request->user())]);
    }

    public function pengajuan(PengajuanPjRequest $request): View
    {
        $mahasiswa = $request->user();
        $milikSaya = $request->validated('tab') === 'saya';
        $cari = $request->validated('q');

        return view('mahasiswa.pj.pengajuan', [
            'milikSaya' => $milikSaya,
            'daftar' => $milikSaya ? $this->kelasPj->pengajuan($mahasiswa) : $this->kelasPj->tanpaPj($mahasiswa, $cari),
            'filter' => ['q' => $cari],
            'semester' => $this->kelasPj->semesterAktif(),
            'jumlahMenunggu' => $this->kelasPj->jumlahMenunggu($mahasiswa),
            'isPj' => $this->aksesPj->punyaPenugasanAktif(),
        ]);
    }

    public function ajukan(Request $request, int $kelas): RedirectResponse
    {
        return $this->jalankan($request, 'Pengajuan terkirim. Tunggu keputusan Admin Prodi.', fn () => $this->pj->ajukan($kelas));
    }

    public function batalkan(Request $request, int $pengajuan): RedirectResponse
    {
        return $this->jalankan($request, 'Pengajuan PJ dibatalkan.', fn () => $this->pj->batalkan($pengajuan));
    }

    public function mundur(Request $request, int $penugasan): RedirectResponse
    {
        $request->validate(['konfirmasi' => ['accepted']], [
            'konfirmasi.accepted' => 'Konfirmasikan pengunduran diri Anda.',
        ]);

        return $this->jalankan(
            $request,
            'Kamu bukan lagi PJ kelas itu.',
            fn () => $this->pj->mundur($penugasan, $request->boolean('konfirmasi')),
            fn () => to_route($this->aksesPj->punyaPenugasanAktif() ? 'mahasiswa.pj.kelas' : 'mahasiswa.pj.pengajuan'),
        );
    }

    private function jalankan(Request $request, string $pesan, Closure $aksi, ?Closure $tujuan = null): RedirectResponse
    {
        try {
            $aksi();
        } catch (HttpException $exception) {
            if ($request->expectsJson() || ! in_array($exception->getStatusCode(), [409, 422, 503], true)) {
                throw $exception;
            }

            return back()->with('error', $exception->getMessage());
        }

        return ($tujuan ? $tujuan() : back())->with('success', $pesan);
    }
}

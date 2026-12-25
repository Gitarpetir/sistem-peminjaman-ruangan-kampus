<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PjRequest;
use App\Services\DaftarPjService;
use App\Services\PenugasanPjService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PjController extends Controller
{
    public function __construct(
        private readonly DaftarPjService $daftar,
        private readonly PenugasanPjService $pj,
    ) {}

    public function pengajuan(PjRequest $request): JsonResponse|View
    {
        return $this->halaman($request, 'pengajuan', $this->daftar->pengajuan($request->validated()));
    }

    public function aktif(PjRequest $request): JsonResponse|View
    {
        return $this->halaman($request, 'aktif', $this->daftar->aktif($request->validated()));
    }

    public function riwayat(PjRequest $request): JsonResponse|View
    {
        $filter = $request->validated();
        $hasil = $this->pj->logTersedia()
            ? $this->pj->riwayat($filter['semester_id'] ?? null, $filter['mahasiswa_id'] ?? null, $filter['q'] ?? null)->appends($filter)
            : null;

        return $this->halaman($request, 'riwayat', $hasil);
    }

    private function halaman(PjRequest $request, string $tab, ?LengthAwarePaginator $hasil): JsonResponse|View
    {
        if ($request->expectsJson()) {
            return $hasil ? response()->json($hasil) : response()->json(['message' => PenugasanPjService::LOG_BELUM_TERSEDIA], 503);
        }

        return view('admin.pj.index', [
            'tab' => $tab, 'hasil' => $hasil, 'filter' => $request->safe()->except('page'),
            'peringatan' => $this->pj->logTersedia() ? null : PenugasanPjService::LOG_BELUM_TERSEDIA,
        ] + $this->daftar->pilihan($tab, $hasil));
    }

    public function setujui(PjRequest $request, int $pengajuan): JsonResponse|RedirectResponse
    {
        return $this->proses($request, 'disetujui', fn () => $this->pj->setujui($pengajuan));
    }

    public function tolak(PjRequest $request, int $pengajuan): JsonResponse|RedirectResponse
    {
        return $this->proses($request, 'ditolak', fn () => $this->pj->tolak($pengajuan, $request->validated('alasan')));
    }

    public function cabut(PjRequest $request, int $penugasan): JsonResponse|RedirectResponse
    {
        return $this->proses($request, 'dicabut', fn () => $this->pj->cabut($penugasan, $request->validated('alasan')));
    }

    private function proses(PjRequest $request, string $status, callable $aksi): JsonResponse|RedirectResponse
    {
        try {
            $aksi();
        } catch (HttpException $e) {
            if ($request->expectsJson() || ! in_array($e->getStatusCode(), [409, 422, 503], true)) {
                throw $e;
            }

            return back()->with('error', $e->getMessage() ?: 'Perubahan PJ tidak dapat diproses.');
        }

        return $request->expectsJson() ? response()->json(['status' => $status])
            : back()->with('success', $status === 'dicabut' ? 'Penugasan PJ dicabut.' : "Pengajuan PJ $status.");
    }
}

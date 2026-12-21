<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PjRequest;
use App\Services\DaftarPjService;
use App\Services\PenugasanPjService;
use Illuminate\Http\JsonResponse;

class PjController extends Controller
{
    public function __construct(
        private readonly DaftarPjService $daftar,
        private readonly PenugasanPjService $pj,
    ) {}

    public function pengajuan(PjRequest $request): JsonResponse
    {
        return response()->json($this->daftar->pengajuan($request->validated()));
    }

    public function aktif(PjRequest $request): JsonResponse
    {
        return response()->json($this->daftar->aktif($request->validated()));
    }

    public function setujui(PjRequest $request, int $pengajuan): JsonResponse
    {
        $this->pj->setujui($pengajuan);

        return response()->json(['status' => 'disetujui']);
    }

    public function tolak(PjRequest $request, int $pengajuan): JsonResponse
    {
        $this->pj->tolak($pengajuan, $request->validated('alasan'));

        return response()->json(['status' => 'ditolak']);
    }

    public function cabut(PjRequest $request, int $penugasan): JsonResponse
    {
        $this->pj->cabut($penugasan, $request->validated('alasan'));

        return response()->json(['status' => 'dicabut']);
    }

    public function riwayat(PjRequest $request): JsonResponse
    {
        $filter = $request->validated();

        return response()->json($this->pj->riwayat(
            $filter['semester_id'] ?? null, $filter['mahasiswa_id'] ?? null
        )->appends($filter));
    }
}

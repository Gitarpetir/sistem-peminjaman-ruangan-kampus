<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\PenugasanPjService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PjController extends Controller
{
    public function __construct(private readonly PenugasanPjService $pj) {}

    public function ajukan(int $kelas): RedirectResponse
    {
        $this->pj->ajukan($kelas);

        return back()->with('status', 'Pengajuan PJ menunggu persetujuan admin.');
    }

    public function batalkan(int $pengajuan): RedirectResponse
    {
        $this->pj->batalkan($pengajuan);

        return back()->with('status', 'Pengajuan PJ dibatalkan.');
    }

    public function mundur(Request $request, int $penugasan): RedirectResponse
    {
        $request->validate(['konfirmasi' => ['accepted']], [
            'konfirmasi.accepted' => 'Konfirmasikan pengunduran diri Anda.',
        ]);
        $this->pj->mundur($penugasan, $request->boolean('konfirmasi'));

        return back()->with('status', 'Penugasan PJ untuk kelas tersebut telah berakhir.');
    }
}

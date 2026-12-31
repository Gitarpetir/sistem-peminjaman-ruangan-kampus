<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\KetersediaanRequest;
use App\Services\DashboardMahasiswaService;
use App\Services\KetersediaanService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(KetersediaanRequest $request, DashboardMahasiswaService $dashboard, KetersediaanService $ketersediaan): View
    {
        $tanggal = $request->validated('tanggal') ? $request->waktu()[0] : $ketersediaan->tanggalBeranda();

        return view('mahasiswa.dashboard', $dashboard->ringkasan($request->user(), $tanggal));
    }
}

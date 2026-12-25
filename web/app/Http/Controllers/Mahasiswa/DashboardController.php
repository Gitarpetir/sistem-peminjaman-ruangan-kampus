<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\KetersediaanRequest;
use App\Services\DashboardMahasiswaService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(KetersediaanRequest $request, DashboardMahasiswaService $dashboard): View
    {
        [$tanggal] = $request->waktu();

        return view('mahasiswa.dashboard', $dashboard->ringkasan($request->user(), $tanggal));
    }
}

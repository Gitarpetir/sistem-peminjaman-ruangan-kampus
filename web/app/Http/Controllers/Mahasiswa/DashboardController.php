<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\DashboardMahasiswaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardMahasiswaService $dashboard): View
    {
        return view('mahasiswa.dashboard', $dashboard->ringkasan($request->user()));
    }
}

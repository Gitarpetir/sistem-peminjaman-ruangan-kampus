<?php

namespace App\Http\Controllers;

use App\Http\Requests\RiwayatRequest;
use App\Models\User;
use App\Services\RiwayatService;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function __invoke(RiwayatRequest $request, RiwayatService $riwayat): View
    {
        $filter = $request->safe()->except('page');

        return view('riwayat.index', [
            'admin' => $request->user()->role === User::ROLE_ADMIN,
            'daftar' => $riwayat->daftar($request->user(), $filter),
            'filter' => $filter,
            'pilihan' => $riwayat->pilihan($request->user()),
        ]);
    }
}

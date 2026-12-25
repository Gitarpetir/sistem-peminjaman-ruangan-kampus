<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\NotifikasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasi) {}

    public function index(Request $request): View
    {
        return view('mahasiswa.notifikasi.index', ['daftar' => $this->notifikasi->daftar($request->user())]);
    }

    public function dibaca(Request $request): JsonResponse
    {
        $isian = $request->validate([
            'id' => ['required', 'array', 'max:50'],
            'id.*' => ['uuid'],
        ]);
        $this->notifikasi->tandaiDibaca($request->user(), $isian['id']);

        return response()->json(['ada_baru' => $this->notifikasi->adaBaru($request->user())]);
    }
}

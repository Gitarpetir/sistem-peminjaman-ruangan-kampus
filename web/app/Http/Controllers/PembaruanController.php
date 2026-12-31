<?php

namespace App\Http\Controllers;

use App\Services\PenandaPerubahanService;
use Illuminate\Http\JsonResponse;

class PembaruanController extends Controller
{
    public function __invoke(int $pengguna, PenandaPerubahanService $penanda): JsonResponse
    {
        return response()->json([
            'versi' => $penanda->versi($pengguna),
            'waktu' => now()->getTimestampMs(),
        ]);
    }
}

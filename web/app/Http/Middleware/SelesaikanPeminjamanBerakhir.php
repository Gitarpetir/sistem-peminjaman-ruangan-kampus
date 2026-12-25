<?php

namespace App\Http\Middleware;

use App\Services\PeminjamanService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class SelesaikanPeminjamanBerakhir
{
    private const JEDA_DETIK = 60;

    public function __construct(private readonly PeminjamanService $peminjaman) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(): void
    {
        if (config('app.selesaikan_saat_dikunjungi')) {
            rescue(fn () => Cache::add('peminjaman:selesaikan', true, self::JEDA_DETIK) && $this->peminjaman->selesaikanYangBerakhir());
        }
    }
}

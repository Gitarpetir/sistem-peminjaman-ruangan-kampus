<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeminjamanRequest;
use App\Services\KetersediaanService;
use App\Services\PeminjamanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PeminjamanController extends Controller
{
    public function __construct(private readonly PeminjamanService $peminjaman) {}

    public function index(Request $request): View
    {
        $riwayat = $request->query('tab') === 'riwayat';
        $dibuka = $request->integer('buka');

        return view('mahasiswa.peminjaman.index', [
            'riwayat' => $riwayat,
            'daftar' => $this->peminjaman->milik($request->user(), $riwayat),
            'dibuka' => $dibuka ? $this->peminjaman->detailMilik($request->user(), $dibuka) : null,
        ]);
    }

    public function create(Request $request, KetersediaanService $ketersediaan): View
    {
        $dibawa = Validator::make($request->only(['ruangan_id', 'tanggal', 'jam_mulai', 'jam_selesai']), [
            'ruangan_id' => 'integer',
            'tanggal' => 'date_format:Y-m-d',
            'jam_mulai' => 'date_format:H:i',
            'jam_selesai' => 'date_format:H:i',
        ])->valid();
        $tanggal = isset($dibawa['tanggal']) ? Carbon::parse($dibawa['tanggal'], 'Asia/Makassar') : $ketersediaan->tanggalAwal();
        [$jamMulai, $jamSelesai] = isset($dibawa['jam_mulai'], $dibawa['jam_selesai'])
            ? [$dibawa['jam_mulai'], $dibawa['jam_selesai']]
            : $ketersediaan->jamAwal($tanggal);

        return view('mahasiswa.peminjaman.create', [
            'ruangans' => $this->peminjaman->pilihanRuangan(),
            'awal' => [
                'ruangan_id' => $dibawa['ruangan_id'] ?? null,
                'tanggal' => $tanggal->toDateString(),
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
            ],
        ]);
    }

    public function pratinjau(PeminjamanRequest $request): JsonResponse
    {
        return response()->json($this->peminjaman->pratinjau($request->validated(), $request->user()));
    }

    public function store(PeminjamanRequest $request): RedirectResponse
    {
        try {
            $this->peminjaman->ajukan($request->validated());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('mahasiswa.peminjaman.create'));
        }

        return to_route('mahasiswa.peminjaman.index')->with('success', 'Pengajuan terkirim. Tunggu keputusan Admin Prodi.');
    }

    public function batalkan(int $peminjaman): RedirectResponse
    {
        try {
            $this->peminjaman->batalkan($peminjaman);
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }

            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Peminjaman dibatalkan.');
    }
}

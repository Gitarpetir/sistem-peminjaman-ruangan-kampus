<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PerubahanPermanenRequest;
use App\Services\PersetujuanPermanenService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PerubahanPermanenController extends Controller
{
    public function __construct(private readonly PersetujuanPermanenService $permanen) {}

    public function index(PerubahanPermanenRequest $request): View
    {
        $filter = $request->safe()->except('page');

        return view('admin.permanen.index', ['daftar' => $this->permanen->daftar($filter), 'filter' => $filter]);
    }

    public function setujui(int $pengajuan): RedirectResponse
    {
        return $this->jalankan('Jadwal baru sudah berlaku. PJ sudah diberi tahu.', fn () => $this->permanen->setujui($pengajuan));
    }

    public function tolak(PerubahanPermanenRequest $request, int $pengajuan): RedirectResponse
    {
        return $this->jalankan('Usulan ditolak. PJ sudah diberi tahu.', fn () => $this->permanen->tolak($pengajuan, $request->validated('alasan')));
    }

    private function jalankan(string $pesan, Closure $aksi): RedirectResponse
    {
        try {
            $aksi();
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }

            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $pesan);
    }
}

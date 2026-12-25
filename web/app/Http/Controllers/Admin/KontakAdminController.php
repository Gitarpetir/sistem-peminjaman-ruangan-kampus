<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KontakAdminRequest;
use App\Services\KontakAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class KontakAdminController extends Controller
{
    public function __construct(private readonly KontakAdminService $kontak) {}

    public function index(KontakAdminRequest $request): View
    {
        $filter = $request->safe()->except('page');

        return view('admin.kontak-admin.index', ['daftar' => $this->kontak->daftar($filter), 'filter' => $filter]);
    }

    public function balas(KontakAdminRequest $request, int $pesan): RedirectResponse
    {
        try {
            $this->kontak->balas($pesan, $request->validated('balasan'));
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }

            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Balasan terkirim ke mahasiswa.');
    }
}

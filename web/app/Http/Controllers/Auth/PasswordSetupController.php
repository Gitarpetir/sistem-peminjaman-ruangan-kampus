<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SetupPasswordRequest;
use App\Services\TautanKataSandiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use SensitiveParameter;

class PasswordSetupController extends Controller
{
    public function __construct(private readonly TautanKataSandiService $tautan) {}

    public function create(#[SensitiveParameter] string $token): Response
    {
        $mahasiswa = $this->tautan->periksa($token);
        abort_unless(view()->exists('auth.setup-password'), 503);

        return response()->view('auth.setup-password', ['token' => $token, 'mahasiswa' => $mahasiswa], 200, [
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function store(SetupPasswordRequest $request): RedirectResponse
    {
        $this->tautan->aktifkan($request->validated('token'), $request->validated('password'));

        return to_route('login')->with('status', 'Kata sandi tersimpan. Silakan masuk dengan NIM dan kata sandi Anda.');
    }
}

<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class AuthService
{
    private const HOME_ROUTES = [
        'admin' => 'admin.dashboard',
        'mahasiswa' => 'mahasiswa.jadwal.index',
        'dosen' => 'dosen.jadwal.index',
    ];

    public function login(string $username, #[SensitiveParameter] string $password, string $ip): void
    {
        $key = 'login:'.hash('sha256', mb_strtolower($username).'|'.$ip);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ])->status(429);
        }

        // SessionGuard Laravel meregenerasi sesi hanya setelah kredensial dan izin valid.
        $authenticated = Auth::attemptWhen(
            ['username' => $username, 'password' => $password],
            fn (User $user) => $user->is_active && isset(self::HOME_ROUTES[$user->role]),
        );

        if (! $authenticated) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'username' => 'Identitas atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($key);
    }

    public function homeRoute(User $user): string
    {
        return self::HOME_ROUTES[$user->role] ?? abort(403);
    }

    public function logout(Session $session): void
    {
        Auth::logout();
        $session->invalidate();
        $session->regenerateToken();
    }
}

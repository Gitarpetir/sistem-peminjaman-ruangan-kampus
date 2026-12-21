@extends('layouts.guest')

@section('title', 'Atur Kata Sandi')

@php
    use Illuminate\Support\Facades\Route;

    $isTokenValid = $tokenValid ?? true;
    $targetUser = $user ?? $mahasiswa ?? null;
    $tokenValue = $token ?? request('token') ?? request()->route('token');

    $submitAction = $action ?? (
        Route::has('password.activate.store')
            ? route('password.activate.store')
            : url()->current()
    );

    $loginUrl = Route::has('login') ? route('login') : url('/login');
@endphp

@section('content')
    <div class="rounded-2xl bg-white p-7 shadow-2xl ring-1 ring-white/15 sm:p-9">
        @if (! $isTokenValid)
            <div class="text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-100 text-rose-600" aria-hidden="true">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                </div>

                <h1 class="mt-4 text-lg font-extrabold text-[#14274e] sm:text-xl">
                    Tautan Tidak Valid atau Kedaluwarsa
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    {{ $invalidMessage ?? 'Tautan pengaturan kata sandi ini sudah digunakan, dicabut, atau melewati masa berlaku. Silakan hubungi Admin Prodi S1 Teknologi Informasi untuk meminta tautan baru.' }}
                </p>

                <div class="mt-6">
                    <a href="{{ $loginUrl }}" class="btn-primary w-full py-2.5 uppercase">
                        Kembali ke Halaman Masuk
                    </a>
                </div>
            </div>
        @else
            <div class="text-center">
                <x-brand-emblem size="md" class="mx-auto" />

                <span class="mt-3 inline-flex items-center rounded-full bg-[#eef4fc] px-3 py-0.5 text-[11px] font-semibold text-[#14274e]">
                    Aktivasi Akun Mahasiswa
                </span>
                <h1 class="mt-2 text-lg font-extrabold tracking-tight text-[#14274e] uppercase sm:text-xl">
                    Atur Kata Sandi Baru
                </h1>
                <p class="mt-1 text-xs text-slate-500">
                    Buat kata sandi pribadi untuk mengaktifkan akun Anda.
                </p>
            </div>

            @if ($targetUser)
                <div class="mt-5 rounded-xl border border-blue-100 bg-[#eef4fc] px-4 py-3 text-sm">
                    <p class="font-semibold text-[#14274e]">{{ $targetUser->name }}</p>
                    <p class="mt-0.5 text-xs text-slate-600">NIM: <span class="font-semibold text-slate-800">{{ $targetUser->username }}</span></p>
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-5">
                    <x-alert type="error" title="Periksa kembali isian Anda" :dismissible="false">
                        {{ $errors->first() }}
                    </x-alert>
                </div>
            @endif

            <form method="POST" action="{{ $submitAction }}" class="mt-5 space-y-4" novalidate>
                @csrf

                @if ($tokenValue)
                    <input type="hidden" name="token" value="{{ $tokenValue }}">
                @endif

                <div>
                    <label for="password" class="form-label">Kata Sandi Baru</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400" aria-hidden="true">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                        </span>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            data-password-primary
                            autocomplete="new-password"
                            required
                            minlength="15"
                            placeholder="Minimal 15 karakter"
                            class="form-input pr-11 pl-10 @error('password') form-input-error @enderror"
                        >
                        <button
                            type="button"
                            data-password-toggle="password"
                            aria-pressed="false"
                            aria-label="Tampilkan kata sandi"
                            class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-slate-700"
                        >
                            <svg data-eye-show class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg data-eye-hide class="hidden h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Gunakan minimal 15 karakter.</p>
                    @error('password')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400" aria-hidden="true">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                        </span>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            data-password-confirm
                            autocomplete="new-password"
                            required
                            minlength="15"
                            placeholder="Ulangi kata sandi baru (minimal 15 karakter)"
                            class="form-input pr-11 pl-10 @error('password_confirmation') form-input-error @enderror"
                        >
                        <button
                            type="button"
                            data-password-toggle="password_confirmation"
                            aria-pressed="false"
                            aria-label="Tampilkan konfirmasi kata sandi"
                            class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-slate-700"
                        >
                            <svg data-eye-show class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg data-eye-hide class="hidden h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                    <p data-password-match-hint class="mt-1.5 hidden text-xs font-medium"></p>
                    @error('password_confirmation')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full py-2.5 tracking-wide uppercase">
                    Simpan Kata Sandi
                </button>
            </form>

            <div class="mt-5 text-center">
                <a href="{{ $loginUrl }}" class="text-xs font-semibold text-[#275dad] hover:underline">
                    Kembali ke halaman masuk
                </a>
            </div>
        @endif
    </div>
@endsection

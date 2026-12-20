@extends('layouts.guest')

@section('title', 'Masuk')

@php
    use Illuminate\Support\Facades\Route;

    $loginAction = $action ?? (
        Route::has('login.store')
            ? route('login.store')
            : (Route::has('login') ? route('login') : url('/login'))
    );
@endphp

@section('content')
    <div class="rounded-2xl bg-white p-7 shadow-2xl ring-1 ring-white/15 sm:p-9">
        {{-- Header Logo & Judul sesuai Gambar 8 --}}
        <div class="text-center">
            <x-brand-emblem size="lg" class="mx-auto" />

            <h1 class="mt-4 text-lg font-extrabold tracking-tight text-[#14274e] uppercase sm:text-xl">
                Sistem Informasi<br>Peminjaman Ruangan
            </h1>
            <p class="mt-1.5 text-xs font-medium text-slate-500">
                Program Studi S1 Teknologi Informasi · Fakultas Teknik ULM
            </p>
        </div>

        @if ($errors->any())
            <div class="mt-5">
                <x-alert type="error" title="Gagal masuk" :dismissible="false">
                    {{ $errors->first() }}
                </x-alert>
            </div>
        @endif

        <form method="POST" action="{{ $loginAction }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <label for="username" class="form-label">
                    NIM / NIP / Username
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400" aria-hidden="true">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                        </svg>
                    </span>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="{{ old('username') }}"
                        autocomplete="username"
                        required
                        autofocus
                        placeholder="Masukkan NIM, NIP, atau username"
                        class="form-input pl-10 @error('username') form-input-error @enderror"
                    >
                </div>
                @error('username')
                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="form-label">
                    Kata Sandi
                </label>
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
                        autocomplete="current-password"
                        required
                        placeholder="Masukkan kata sandi"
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
                @error('password')
                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between pt-0.5 text-xs">
                <label for="remember" class="inline-flex cursor-pointer items-center gap-2 text-slate-600">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        value="1"
                        @checked(old('remember'))
                        class="h-4 w-4 rounded border-slate-300 text-[#14274e] focus:ring-[#275dad]"
                    >
                    <span>Ingat Saya</span>
                </label>

                <span class="font-medium text-slate-500">Akun dikelola Admin Prodi</span>
            </div>

            <button type="submit" class="btn-primary w-full py-2.5 tracking-wide uppercase">
                Masuk
            </button>
        </form>

        <p class="mt-5 text-center text-xs leading-relaxed text-slate-500">
            Belum memiliki kata sandi atau akun belum aktif?
            <span class="font-semibold text-[#14274e]">Gunakan tautan aktivasi dari Admin Prodi.</span>
        </p>
    </div>
@endsection

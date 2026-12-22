@extends('layouts.app')

@php
    $ubahSandi = $ubahSandi ?? false;
    $judul = $ubahSandi ? 'Ubah Kata Sandi Dosen' : ($dosen ? 'Edit Dosen' : 'Tambah Dosen');
    $aksi = $ubahSandi ? 'password' : ($dosen ? 'update' : 'store');
@endphp
@section('title', $judul)
@section('header', $judul)
@section('subheader', 'Akun & Aktivasi / Dosen')

@section('content')
    <form method="POST" action="{{ route('admin.dosen.'.$aksi, $dosen['id'] ?? []) }}" class="card mx-auto max-w-3xl space-y-5 p-5 sm:p-7">
        @csrf
        @if ($dosen)
            @method($ubahSandi ? 'PATCH' : 'PUT')
        @endif
        @if ($ubahSandi)
            <p class="wrap-anywhere font-semibold text-[#14274e]">{{ $dosen['nama'] }} · NIP {{ $dosen['nip'] }}</p>
        @else
            <h2 class="font-bold text-[#14274e]">Identitas dosen</h2>
            @foreach (['nip' => 'NIP', 'nama' => 'Nama', 'email' => 'Email (opsional)'] as $field => $label)
                <div>
                    <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                    <input class="form-input @error($field) form-input-error @enderror" name="{{ $field }}" id="{{ $field }}"
                           type="{{ $field === 'email' ? 'email' : 'text' }}" value="{{ old($field, $dosen[$field] ?? '') }}"
                           maxlength="{{ $field === 'nip' ? 30 : 150 }}" @required($field !== 'email')>
                    @error($field)
                        <p role="alert" class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        @endif
        @if (!$dosen || $ubahSandi)
            <p class="text-sm text-slate-600">Gunakan minimal 15 karakter. Dosen dapat langsung masuk dengan NIP dan kata sandi ini.</p>
            @foreach (['password' => 'Kata sandi baru', 'password_confirmation' => 'Konfirmasi kata sandi'] as $field => $label)
                <div>
                    <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                    <div class="relative">
                        <input class="form-input pr-12" type="password" name="{{ $field }}" id="{{ $field }}" minlength="15" autocomplete="new-password" required>
                        <button
                        type="button"
                        data-password-toggle="{{ $field }}"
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
                    @error($field)
                        <p role="alert" class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        @endif
        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
            <a class="btn-secondary" href="{{ route('admin.dosen.index') }}">Batal</a>
            <button class="btn-primary">{{ $ubahSandi ? 'Simpan kata sandi' : 'Simpan dosen' }}</button>
        </div>
    </form>
@endsection

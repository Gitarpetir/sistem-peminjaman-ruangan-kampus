@extends('layouts.app')

@section('title', $mahasiswa ? 'Edit Mahasiswa' : 'Tambah Mahasiswa')
@section('header', $mahasiswa ? 'Edit Mahasiswa' : 'Tambah Mahasiswa')
@section('subheader', 'Akun & Aktivasi / Mahasiswa')

@section('content')
    <form method="POST" class="card mx-auto max-w-3xl space-y-5 p-5 sm:p-7"
          action="{{ $mahasiswa ? route('admin.mahasiswa.update', $mahasiswa['id']) : route('admin.mahasiswa.store') }}">
        @csrf
        @if ($mahasiswa)
            @method('PUT')
        @endif
        <div>
            <h2 class="font-bold text-[#14274e]">Identitas mahasiswa</h2>
            <p class="mt-1 text-sm text-slate-600">NIM digunakan untuk masuk. Mahasiswa membuat kata sandi sendiri melalui tautan aktivasi.</p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach (['nim' => 'NIM', 'nama' => 'Nama', 'email' => 'Email', 'angkatan' => 'Angkatan'] as $field => $label)
                <div>
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <input class="form-input @error($field) form-input-error @enderror" id="{{ $field }}" name="{{ $field }}"
                           type="{{ match ($field) { 'email' => 'email', 'angkatan' => 'number', default => 'text' } }}"
                           @if ($field === 'angkatan') min="0" max="65535" @else maxlength="{{ $field === 'nim' ? 30 : 150 }}" @endif
                           value="{{ old($field, $mahasiswa[$field] ?? '') }}" required>
                    @error($field)
                        <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>
        <div>
            <label class="form-label" for="profil">Profil (opsional)</label>
            <textarea class="form-input" name="profil" id="profil" rows="3" maxlength="65535">{{ old('profil', $mahasiswa['profil'] ?? '') }}</textarea>
            @error('profil')
                <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
            <a class="btn-secondary" href="{{ route('admin.mahasiswa.index') }}">Batal</a>
            <button class="btn-primary" type="submit">Simpan mahasiswa</button>
        </div>
    </form>
@endsection

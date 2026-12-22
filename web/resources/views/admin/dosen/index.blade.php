@extends('layouts.app')

@section('title', 'Akun Dosen')
@section('header', 'Akun & Aktivasi')
@section('subheader', 'Kelola identitas, kata sandi, dan status akun dosen')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-tab-akun />
            <a class="btn-primary" href="{{ route('admin.dosen.create') }}">+ Tambah dosen</a>
        </div>
        @if ($errors->any())
            <x-alert type="error">{{ $errors->first() }}</x-alert>
        @endif
        <section class="card min-w-0">
            <div class="border-b border-slate-100 p-5">
                <h2 class="font-bold text-[#14274e]">Daftar dosen ({{ $dosen->total() }})</h2>
                <form action="{{ route('admin.dosen.index') }}" method="GET" class="mt-4 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_auto]">
                    <div>
                        <label for="q" class="form-label">Nama atau NIP</label>
                        <input class="form-input" type="search" name="q" id="q" placeholder="Cari dosen" value="{{ $filter['q'] ?? '' }}">
                    </div>
                    <div>
                        <label for="status" class="form-label">Status akun</label>
                        <select class="form-input" name="status" id="status">
                            <option value="">Semua status</option>
                            @foreach (['aktif', 'nonaktif'] as $status)
                                <option value="{{ $status }}" @selected(($filter['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button class="btn-primary">Terapkan</button>
                        <a href="{{ route('admin.dosen.index') }}" class="btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($dosen as $akun)
                    @php($aksi = $akun['is_active'] ? 'Nonaktifkan' : 'Aktifkan')
                    <li class="grid min-w-0 items-center gap-3 p-5 text-sm sm:grid-cols-2 xl:grid-cols-[2fr_1fr_2fr]">
                        <div class="min-w-0 wrap-anywhere">
                            <p class="font-semibold text-[#14274e]">{{ $akun['nama'] }}</p>
                            <p class="text-slate-600">NIP {{ $akun['nip'] }}</p>
                            <p class="text-slate-500">{{ $akun['email'] ?? '—' }}</p>
                        </div>
                        <div><x-status-badge :status="$akun['status']" /></div>
                        <div class="flex flex-wrap gap-3 font-semibold text-[#275dad] sm:col-span-2 xl:col-span-1 xl:justify-end">
                            <a href="{{ route('admin.dosen.edit', $akun['id']) }}">Edit</a>
                            <a href="{{ route('admin.dosen.password.edit', $akun['id']) }}">Ubah kata sandi</a>
                            <button type="button" class="{{ $akun['is_active'] ? 'text-rose-700' : 'text-emerald-700' }}" data-modal-open="status-{{ $akun['id'] }}">{{ $aksi }}</button>
                        </div>
                    </li>
                    @push('modals')
                        <x-confirm-modal :id="'status-'.$akun['id']" :title="$aksi.' akun dosen?'" :description="$akun['nama'].' ('.$akun['nip'].')'"
                                         :action="route('admin.dosen.status', $akun['id'])" method="PATCH" :confirm-text="$aksi"
                                         :variant="$akun['is_active'] ? 'danger' : 'primary'">
                            <input type="hidden" form="status-{{ $akun['id'] }}-form" name="is_active" value="{{ $akun['is_active'] ? '0' : '1' }}">
                        </x-confirm-modal>
                    @endpush
                @empty
                    <li class="p-8 text-center text-sm text-slate-500">
                        {{ $dosen->total() || filled($filter['q'] ?? null) || filled($filter['status'] ?? null) ? 'Tidak ada dosen yang sesuai. Coba atur ulang filter.' : 'Belum ada akun dosen.' }}
                    </li>
                @endforelse
            </ul>
            @if ($dosen->hasPages())
                <div class="border-t border-slate-100 p-5">{{ $dosen->links() }}</div>
            @endif
        </section>
    </div>
@endsection

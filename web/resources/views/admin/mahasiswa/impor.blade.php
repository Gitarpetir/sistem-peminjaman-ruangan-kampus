@extends('layouts.app')

@section('title', 'Impor mahasiswa')

@section('atas')
    <x-kampus.kembali :href="route('admin.mahasiswa.index')">Semua mahasiswa</x-kampus.kembali>
    <div class="pt-atas pb-3.25">
        <h1>Impor mahasiswa</h1>
        <p class="mt-3.25 text-lavender">Buat banyak akun sekaligus dari Excel.</p>
    </div>
@endsection

@section('content')
    <x-kampus.salah-impor class="mb-13.75" />

    <div class="grid grid-cols-[minmax(0,1.618fr)_minmax(0,1fr)] items-start gap-antar max-laptop:gap-8.5 max-md:grid-cols-1">
        <form class="grid gap-5.25" method="POST" action="{{ route('admin.mahasiswa.impor.store') }}" enctype="multipart/form-data">
            @csrf
            <x-kampus.unggah judul="Pilih berkas mahasiswa" />
            <x-kampus.salah nama="file" />
            <x-kampus.tombol class="justify-self-start max-md:w-full">Impor mahasiswa</x-kampus.tombol>
        </form>

        <aside class="grid gap-3.25 rounded-34 bg-kabut p-8.5 max-md:-order-1 max-md:p-5.25">
            <h2 class="text-sub">Pakai template ini</h2>
            <p class="text-redup">Isi NIM, nama, email, dan angkatan. Satu baris untuk satu mahasiswa, paling banyak 1.000 baris.</p>
            <p class="text-redup">Jika satu baris salah, tidak ada akun yang disimpan.</p>
            <x-kampus.tombol jenis="polos" class="mt-2 bg-white" :href="route('admin.mahasiswa.template')">Unduh template</x-kampus.tombol>
        </aside>
    </div>
@endsection

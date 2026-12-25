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

        <x-kampus.panel class="max-md:static!" judul="Pakai template ini" pintu>
            <x-kampus.langkah judul="Caranya" :daftar="[
                'Unduh templatenya.',
                'Isi NIM, nama, email, dan angkatan, paling banyak 1.000 baris.',
                'Unggah berkasnya. Kalau satu baris salah, tidak ada akun yang disimpan.',
            ]" />
            <x-kampus.tombol jenis="kuning" class="justify-self-start" :href="route('admin.mahasiswa.template')">Unduh template</x-kampus.tombol>
        </x-kampus.panel>
    </div>
@endsection

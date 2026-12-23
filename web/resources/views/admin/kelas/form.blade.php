@extends('layouts.app')

@section('title', $kelas ? 'Ubah Kelas' : 'Tambah Kelas')
@section('header', $kelas ? 'Ubah Kelas' : 'Tambah Kelas')
@section('subheader', 'Atur kelas reguler atau paralel per semester dan mata kuliah')

@section('content')
    @php
        $punyaRiwayat = $kelas && ! empty($kelas->riwayat_terkait);
        $selectedSemester = old('semester_id', $kelas?->semester_id ?? $defaultSemesterId ?? '');
        $selectedMataKuliah = old('mata_kuliah_id', $kelas?->mata_kuliah_id ?? '');
    @endphp

    <div class="max-w-2xl space-y-5">
        <x-tab-akademik />

        @if ($semesters->isEmpty() || $mataKuliahs->isEmpty())
            <x-alert type="warning" title="Data prasyarat belum lengkap" :dismissible="false">
                Pastikan data semester dan mata kuliah sudah tersedia sebelum menambahkan kelas.
            </x-alert>
        @endif

        @if ($punyaRiwayat)
            <x-alert type="info" title="Kelas sudah memiliki riwayat" :dismissible="false">
                Kelas ini sudah terhubung dengan {{ implode(', ', $kelas->riwayat_terkait) }}. Anda tetap dapat mengubah nama kelas/paralel, tetapi semester dan mata kuliah tidak dapat dipindahkan.
            </x-alert>
        @endif

        <x-card :title="$kelas ? 'Perbarui Data Kelas' : 'Formulir Kelas Baru'">
            <form method="POST" action="{{ $kelas ? route('admin.kelas.update', $kelas->id) : route('admin.kelas.store') }}" class="space-y-4">
                @csrf
                @if ($kelas)
                    @method('PUT')
                @endif

                <x-form-select
                    name="semester_id"
                    label="Semester"
                    :selected="$selectedSemester"
                    placeholder="Pilih semester"
                    required
                >
                    @foreach ($semesters as $s)
                        <option value="{{ $s->id }}" @selected((string) $selectedSemester === (string) $s->id)>
                            {{ ucfirst($s->jenis) }} {{ $s->tahun_akademik }}{{ $s->aktif === 1 ? ' (Aktif)' : '' }}
                        </option>
                    @endforeach
                </x-form-select>

                <x-form-select
                    name="mata_kuliah_id"
                    label="Mata Kuliah"
                    :selected="$selectedMataKuliah"
                    placeholder="Pilih mata kuliah"
                    hint="Untuk mata kuliah yang memiliki praktikum berpasangan, buat kelas pada mata kuliah teori agar PJ mencakup kuliah dan praktikumnya."
                    required
                >
                    @foreach ($mataKuliahs as $mk)
                        <option value="{{ $mk->id }}" @selected((string) $selectedMataKuliah === (string) $mk->id)>
                            {{ $mk->kode }} · {{ $mk->nama }} ({{ ucfirst($mk->jenis) }}, {{ $mk->sks }} SKS)@if ($mk->jenis === 'teori' && $mk->praktikum->isNotEmpty()) — ada praktikum @elseif ($mk->jenis === 'praktikum' && $mk->teori) — teori: {{ $mk->teori->kode }} @endif
                        </option>
                    @endforeach
                </x-form-select>

                <x-form-input
                    name="nama"
                    label="Nama Kelas / Paralel"
                    :value="$kelas?->nama"
                    placeholder="Contoh: Reguler, Paralel 1, Paralel 2, A, B"
                    maxlength="30"
                    hint="Harus unik untuk mata kuliah dan semester yang sama (maksimal 30 karakter)."
                    required
                />

                <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    <x-button type="submit">{{ $kelas ? 'Simpan Perubahan' : 'Simpan Kelas' }}</x-button>
                    <x-button :href="route('admin.kelas.index')" variant="secondary">Batal</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection

@extends('layouts.app')

@section('title', $semester ? 'Ubah Semester' : 'Tambah Semester')
@section('header', $semester ? 'Ubah Semester' : 'Tambah Semester')
@section('subheader', 'Tentukan tahun akademik, jenis semester, dan rentang tanggal perkuliahan')

@section('content')
    <div class="max-w-2xl space-y-5">
        <x-tab-akademik />

        <x-conflict-list :items="session('bentrok', [])" />

        <x-card :title="$semester ? 'Perbarui Data Semester' : 'Formulir Semester Baru'">
            <form method="POST" action="{{ $semester ? route('admin.semester.update', $semester->id) : route('admin.semester.store') }}" class="space-y-4">
                @csrf
                @if ($semester)
                    @method('PUT')
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form-input
                        name="tahun_akademik"
                        label="Tahun Akademik"
                        :value="$semester?->tahun_akademik"
                        placeholder="2026/2027"
                        maxlength="9"
                        hint="Format YYYY/YYYY, misalnya 2026/2027."
                        required
                    />
                    <x-form-select
                        name="jenis"
                        label="Jenis Semester"
                        :options="['ganjil' => 'Ganjil', 'genap' => 'Genap']"
                        :selected="$semester?->jenis"
                        placeholder="Pilih jenis semester"
                        required
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form-input
                        name="tanggal_mulai"
                        type="date"
                        label="Tanggal Mulai"
                        :value="$semester?->tanggal_mulai?->format('Y-m-d')"
                        required
                    />
                    <x-form-input
                        name="tanggal_selesai"
                        type="date"
                        label="Tanggal Selesai"
                        :value="$semester?->tanggal_selesai?->format('Y-m-d')"
                        required
                    />
                </div>

                @if (! $semester)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <label class="flex cursor-pointer items-start gap-2.5 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                name="aktifkan"
                                value="1"
                                @checked(old('aktifkan'))
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#275dad] focus:ring-[#275dad]"
                            >
                            <span>
                                <span class="font-semibold text-[#14274e]">Langsung aktifkan semester ini setelah disimpan</span>
                                @if ($semesterAktif)
                                    <span class="mt-1 block text-xs text-amber-800">
                                        Perhatian: mengaktifkan semester baru akan menggantikan {{ ucfirst($semesterAktif->jenis) }} {{ $semesterAktif->tahun_akademik }}, mengakhiri {{ $dampakAktif['pj_aktif'] }} penugasan PJ aktif, dan membatalkan {{ $dampakAktif['pengajuan_menunggu'] }} pengajuan PJ menunggu tanpa menghapus riwayat.
                                    </span>
                                @else
                                    <span class="mt-1 block text-xs text-slate-500">
                                        Saat ini belum ada semester aktif.
                                    </span>
                                @endif
                            </span>
                        </label>
                    </div>
                @else
                    <p class="text-xs text-slate-500">
                        Status aktif semester saat ini:
                        <x-status-badge :status="$semester->aktif === 1 ? 'aktif' : 'nonaktif'" size="xs" class="ml-1" />
                        · Pergantian semester aktif dilakukan melalui halaman daftar semester agar dampak terhadap PJ dikonfirmasi terlebih dahulu.
                    </p>
                @endif

                <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    <x-button type="submit">{{ $semester ? 'Simpan Perubahan' : 'Simpan Semester' }}</x-button>
                    <x-button :href="route('admin.semester.index')" variant="secondary">Batal</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection

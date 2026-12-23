@extends('layouts.app')

@section('title', 'Kelola Kelas & Paralel')
@section('header', 'Semester & Kelas')
@section('subheader', 'Kelola kelas reguler dan paralel per semester, mata kuliah teori–praktikum, serta status PJ aktif')

@section('content')
    @php
        $hasFilter = filled($filter['q'] ?? null) || filled($filter['semester_id'] ?? null) || filled($filter['mata_kuliah_id'] ?? null);
        $tambahUrl = filled($filter['semester_id'] ?? null)
            ? route('admin.kelas.create', ['semester_id' => $filter['semester_id']])
            : route('admin.kelas.create');
    @endphp

    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-tab-akademik />
            <x-button :href="$tambahUrl">+ Tambah Kelas</x-button>
        </div>

        @if ($errors->any())
            <x-alert type="error">{{ $errors->first() }}</x-alert>
        @endif

        <x-card title="Daftar Kelas ({{ $kelasList->total() }})" subtitle="Satu penugasan PJ pada kelas teori otomatis mencakup praktikum pasangannya (FR-01, FR-05)." :padding="false">
            <div class="border-b border-slate-100 p-5">
                <form method="GET" action="{{ route('admin.kelas.index') }}" class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <x-form-input
                        name="q"
                        type="search"
                        label="Cari kode, mata kuliah, atau kelas"
                        :value="$filter['q'] ?? ''"
                        placeholder="Contoh: TI101, Basis Data, Paralel 1"
                        maxlength="150"
                    />

                    <x-form-select
                        name="semester_id"
                        label="Semester"
                        :selected="$filter['semester_id'] ?? ''"
                        placeholder="Semua semester"
                    >
                        @foreach ($semesters as $s)
                            <option value="{{ $s->id }}" @selected((string) ($filter['semester_id'] ?? '') === (string) $s->id)>
                                {{ ucfirst($s->jenis) }} {{ $s->tahun_akademik }}{{ $s->aktif === 1 ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </x-form-select>

                    <x-form-select
                        name="mata_kuliah_id"
                        label="Mata Kuliah"
                        :selected="$filter['mata_kuliah_id'] ?? ''"
                        placeholder="Semua mata kuliah"
                    >
                        @foreach ($mataKuliahs as $mk)
                            <option value="{{ $mk->id }}" @selected((string) ($filter['mata_kuliah_id'] ?? '') === (string) $mk->id)>
                                {{ $mk->kode }} · {{ $mk->nama }} ({{ ucfirst($mk->jenis) }})
                            </option>
                        @endforeach
                    </x-form-select>

                    <div class="flex flex-wrap gap-2">
                        <x-button type="submit">Terapkan</x-button>
                        <x-button :href="route('admin.kelas.index')" variant="secondary">Reset</x-button>
                    </div>
                </form>
            </div>

            @if ($kelasList->isNotEmpty())
                <div class="hidden md:block">
                    <x-table :headers="['Mata Kuliah & Kelas', 'Semester', 'Status PJ Aktif', ['label' => 'Aksi', 'align' => 'right']]">
                        @foreach ($kelasList as $item)
                            @php
                                $mk = $item->mataKuliah;
                                $pjAktif = $item->penugasanAktif;
                                $praktikumTerkait = $mk->praktikum;
                            @endphp
                            <tr class="align-top hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-[#14274e]">{{ $mk->kode }} · {{ $mk->nama }}</span>
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $item->nama }}</span>
                                        <x-status-badge :status="$mk->jenis === 'praktikum' ? 'praktikum' : 'kuliah'" :label="ucfirst($mk->jenis)" size="xs" />
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $mk->sks }} SKS
                                        @if ($mk->jenis === 'teori' && $praktikumTerkait->isNotEmpty())
                                            · Praktikum: {{ $praktikumTerkait->map(fn ($p) => $p->kode.' '.$p->nama)->implode(', ') }}
                                        @elseif ($mk->jenis === 'praktikum' && $mk->teori)
                                            · Teori induk: {{ $mk->teori->kode }} {{ $mk->teori->nama }}
                                        @endif
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <p class="font-medium text-slate-800">{{ ucfirst($item->semester->jenis) }} {{ $item->semester->tahun_akademik }}</p>
                                    @if ($item->semester->aktif === 1)
                                        <x-status-badge status="aktif" size="xs" class="mt-1" />
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    @if ($mk->jenis === 'praktikum')
                                        <span class="text-xs text-slate-500">Mengikuti PJ kelas teori</span>
                                    @elseif ($pjAktif)
                                        <p class="font-semibold text-[#14274e]">{{ $pjAktif->mahasiswa->name }}</p>
                                        <p class="text-xs text-slate-500">NIM {{ $pjAktif->mahasiswa->username }}</p>
                                    @else
                                        <span class="text-xs text-slate-500">Belum ada PJ aktif</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <x-button :href="route('admin.kelas.edit', $item->id)" variant="secondary" size="xs">Ubah</x-button>
                                        @if ($item->bisa_dihapus)
                                            <x-button type="button" variant="danger" size="xs" data-modal-open="hapus-kelas-{{ $item->id }}">Hapus</x-button>
                                        @else
                                            <span class="rounded-md bg-slate-100 px-2.5 py-1.5 text-xs font-medium text-slate-500" title="Kelas memiliki riwayat PJ atau jadwal sehingga tidak dapat dihapus.">
                                                Memiliki riwayat
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                </div>

                <ul class="divide-y divide-slate-100 md:hidden">
                    @foreach ($kelasList as $item)
                        @php
                            $mk = $item->mataKuliah;
                            $pjAktif = $item->penugasanAktif;
                            $praktikumTerkait = $mk->praktikum;
                        @endphp
                        <li class="space-y-2.5 p-4 text-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-bold text-[#14274e]">{{ $mk->kode }} · {{ $mk->nama }}</p>
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $item->nama }}</span>
                                <x-status-badge :status="$mk->jenis === 'praktikum' ? 'praktikum' : 'kuliah'" :label="ucfirst($mk->jenis)" size="xs" />
                            </div>
                            <p class="text-xs text-slate-500">
                                {{ ucfirst($item->semester->jenis) }} {{ $item->semester->tahun_akademik }}{{ $item->semester->aktif === 1 ? ' (Aktif)' : '' }}
                                · {{ $mk->sks }} SKS
                            </p>
                            @if ($mk->jenis === 'teori' && $praktikumTerkait->isNotEmpty())
                                <p class="text-xs text-slate-500">Praktikum: {{ $praktikumTerkait->map(fn ($p) => $p->kode.' '.$p->nama)->implode(', ') }}</p>
                            @elseif ($mk->jenis === 'praktikum' && $mk->teori)
                                <p class="text-xs text-slate-500">Teori induk: {{ $mk->teori->kode }} {{ $mk->teori->nama }}</p>
                            @endif
                            <p class="text-xs text-slate-600">
                                PJ:
                                @if ($mk->jenis === 'praktikum')
                                    Mengikuti PJ kelas teori
                                @elseif ($pjAktif)
                                    <span class="font-semibold text-[#14274e]">{{ $pjAktif->mahasiswa->name }}</span> (NIM {{ $pjAktif->mahasiswa->username }})
                                @else
                                    Belum ada PJ aktif
                                @endif
                            </p>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <x-button :href="route('admin.kelas.edit', $item->id)" variant="secondary" size="xs">Ubah</x-button>
                                @if ($item->bisa_dihapus)
                                    <x-button type="button" variant="danger" size="xs" data-modal-open="hapus-kelas-{{ $item->id }}">Hapus</x-button>
                                @else
                                    <span class="rounded-md bg-slate-100 px-2.5 py-1.5 text-xs font-medium text-slate-500">Memiliki riwayat</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                @foreach ($kelasList as $item)
                    @if ($item->bisa_dihapus)
                        @push('modals')
                            <x-confirm-modal
                                :id="'hapus-kelas-'.$item->id"
                                title="Hapus kelas?"
                                :description="$item->mataKuliah->kode.' · '.$item->mataKuliah->nama.' ('.$item->nama.') — '.ucfirst($item->semester->jenis).' '.$item->semester->tahun_akademik"
                                :action="route('admin.kelas.destroy', $item->id)"
                                method="DELETE"
                                confirm-text="Ya, Hapus Kelas"
                                variant="danger"
                            >
                                <p class="text-xs text-slate-600">Penghapusan hanya diizinkan karena kelas belum memiliki pengajuan PJ, penugasan PJ, maupun jadwal. Tindakan ini tetap dicatat di riwayat aktivitas.</p>
                            </x-confirm-modal>
                        @endpush
                    @endif
                @endforeach
            @else
                <x-empty-state
                    :title="$hasFilter ? 'Tidak ada kelas yang sesuai' : 'Belum ada data kelas'"
                    :description="$hasFilter ? 'Coba ubah atau atur ulang filter semester, mata kuliah, atau kata kunci pencarian.' : 'Tambahkan kelas reguler atau paralel agar mahasiswa dapat mengajukan PJ dan jadwal utama dapat disusun.'"
                >
                    @if ($hasFilter)
                        <x-button :href="route('admin.kelas.index')" variant="secondary" size="sm">Reset Filter</x-button>
                    @endif
                    <x-button :href="$tambahUrl" size="sm">+ Tambah Kelas</x-button>
                </x-empty-state>
            @endif

            @if ($kelasList->hasPages())
                <x-slot:footer>
                    {{ $kelasList->links() }}
                </x-slot:footer>
            @endif
        </x-card>
    </div>
@endsection

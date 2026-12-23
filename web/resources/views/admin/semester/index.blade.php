@extends('layouts.app')

@section('title', 'Semester & Kelas')
@section('header', 'Semester & Kelas')
@section('subheader', 'Kelola periode semester aktif, pergantian semester, dan daftar kelas reguler maupun paralel')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-tab-akademik />
            <x-button :href="route('admin.semester.create')">+ Tambah Semester</x-button>
        </div>

        @if ($semesterAktif)
            <section class="rounded-xl border border-blue-200/70 bg-[#eaf1fb] p-5" aria-label="Semester aktif saat ini">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-[#275dad]">Semester Aktif Saat Ini</span>
                            <x-status-badge status="aktif" size="xs" />
                        </div>
                        <p class="text-lg font-extrabold text-[#14274e]">
                            {{ ucfirst($semesterAktif->jenis) }} {{ $semesterAktif->tahun_akademik }}
                        </p>
                        <p class="text-xs text-slate-600">
                            {{ $semesterAktif->tanggal_mulai->format('d M Y') }} – {{ $semesterAktif->tanggal_selesai->format('d M Y') }}
                            · {{ $semesterAktif->kelas_count }} kelas
                            · {{ $dampakAktif['pj_aktif'] }} PJ aktif
                            @if ($dampakAktif['pengajuan_menunggu'] > 0)
                                · {{ $dampakAktif['pengajuan_menunggu'] }} pengajuan PJ menunggu
                            @endif
                        </p>
                    </div>
                    <x-button :href="route('admin.kelas.index', ['semester_id' => $semesterAktif->id])" variant="secondary" size="sm">
                        Lihat Kelas Semester Aktif →
                    </x-button>
                </div>
            </section>
        @else
            <x-alert type="warning" title="Belum ada semester aktif" :dismissible="false">
                Aktifkan salah satu semester agar pengajuan PJ dan penyusunan jadwal utama dapat berjalan.
            </x-alert>
        @endif

        <x-card title="Daftar Semester ({{ $semesters->total() }})" subtitle="Hanya satu semester yang dapat berstatus aktif pada satu waktu." :padding="false">
            @if ($semesters->isNotEmpty())
                <div class="hidden md:block">
                    <x-table :headers="['Semester', 'Periode', 'Jumlah Kelas', 'Status', ['label' => 'Aksi', 'align' => 'right']]">
                        @foreach ($semesters as $item)
                            @php($isAktif = $item->aktif === 1)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-[#14274e]">{{ ucfirst($item->jenis) }} {{ $item->tahun_akademik }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                                    {{ $item->tanggal_mulai->format('d M Y') }} – {{ $item->tanggal_selesai->format('d M Y') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <a href="{{ route('admin.kelas.index', ['semester_id' => $item->id]) }}" class="font-semibold text-[#275dad] hover:underline">
                                        {{ $item->kelas_count }} kelas
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <x-status-badge :status="$isAktif ? 'aktif' : 'nonaktif'" size="xs" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <x-button :href="route('admin.semester.edit', $item->id)" variant="secondary" size="xs">Ubah</x-button>
                                        @if (! $isAktif)
                                            <x-button type="button" variant="primary" size="xs" data-modal-open="aktifkan-semester-{{ $item->id }}">
                                                {{ $semesterAktif ? 'Jadikan Aktif' : 'Aktifkan' }}
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                </div>

                <ul class="divide-y divide-slate-100 md:hidden">
                    @foreach ($semesters as $item)
                        @php($isAktif = $item->aktif === 1)
                        <li class="space-y-3 p-4 text-sm">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-bold text-[#14274e]">{{ ucfirst($item->jenis) }} {{ $item->tahun_akademik }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->tanggal_mulai->format('d M Y') }} – {{ $item->tanggal_selesai->format('d M Y') }}</p>
                                </div>
                                <x-status-badge :status="$isAktif ? 'aktif' : 'nonaktif'" size="xs" />
                            </div>
                            <p class="text-xs text-slate-600">
                                <a href="{{ route('admin.kelas.index', ['semester_id' => $item->id]) }}" class="font-semibold text-[#275dad] hover:underline">
                                    {{ $item->kelas_count }} kelas terdaftar
                                </a>
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <x-button :href="route('admin.semester.edit', $item->id)" variant="secondary" size="xs">Ubah</x-button>
                                @if (! $isAktif)
                                    <x-button type="button" variant="primary" size="xs" data-modal-open="aktifkan-semester-{{ $item->id }}">
                                        {{ $semesterAktif ? 'Jadikan Aktif' : 'Aktifkan' }}
                                    </x-button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                @foreach ($semesters as $item)
                    @if ($item->aktif !== 1)
                        @push('modals')
                            <x-confirm-modal
                                :id="'aktifkan-semester-'.$item->id"
                                :title="$semesterAktif ? 'Ganti semester aktif?' : 'Aktifkan semester?'"
                                :description="'Semester '.ucfirst($item->jenis).' '.$item->tahun_akademik.' akan dijadikan semester aktif.'"
                                :action="route('admin.semester.aktifkan', $item->id)"
                                method="PATCH"
                                confirm-text="Ya, Aktifkan Semester"
                                :variant="$semesterAktif ? 'warning' : 'primary'"
                            >
                                <input type="hidden" form="aktifkan-semester-{{ $item->id }}-form" name="semester_aktif_id" value="{{ $semesterAktif?->id ?? '' }}">
                                @if ($semesterAktif)
                                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-950">
                                        <p class="font-semibold">Dampak pergantian dari {{ ucfirst($semesterAktif->jenis) }} {{ $semesterAktif->tahun_akademik }}:</p>
                                        <ul class="mt-1.5 list-disc space-y-1 pl-4">
                                            <li>Seluruh penugasan PJ aktif semester sebelumnya ({{ $dampakAktif['pj_aktif'] }} penugasan) akan langsung berakhir.</li>
                                            <li>Pengajuan PJ yang masih menunggu ({{ $dampakAktif['pengajuan_menunggu'] }} pengajuan) akan dibatalkan otomatis.</li>
                                            <li>Akun, mata kuliah, ruangan, jadwal lama, dan seluruh riwayat tetap tersimpan.</li>
                                        </ul>
                                    </div>
                                @else
                                    <p class="text-xs text-slate-600">Semester ini akan menjadi periode aktif untuk pengajuan PJ dan jadwal utama.</p>
                                @endif
                            </x-confirm-modal>
                        @endpush
                    @endif
                @endforeach
            @else
                <x-empty-state
                    title="Belum ada data semester"
                    description="Tambahkan semester akademik pertama untuk mulai menyusun kelas dan penugasan PJ."
                >
                    <x-button :href="route('admin.semester.create')" size="sm">+ Tambah Semester</x-button>
                </x-empty-state>
            @endif

            @if ($semesters->hasPages())
                <x-slot:footer>
                    {{ $semesters->links() }}
                </x-slot:footer>
            @endif
        </x-card>
    </div>
@endsection

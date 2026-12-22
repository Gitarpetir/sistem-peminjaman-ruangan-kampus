@extends('layouts.app')

@section('title', 'Penugasan PJ')
@section('header', 'Penugasan PJ')
@section('subheader', 'Kelola penanggung jawab mata kuliah per kelas dan semester')

@section('content')
    <div class="space-y-5">
        <nav class="flex flex-wrap gap-5 text-sm font-semibold" aria-label="Penugasan PJ">
            @foreach (['pengajuan' => 'Pengajuan PJ', 'aktif' => 'PJ Aktif', 'riwayat' => 'Riwayat'] as $key => $label)
                <a class="py-2 text-slate-600 hover:text-[#275dad] aria-[current=page]:border-b-2 aria-[current=page]:border-[#275dad] aria-[current=page]:text-[#275dad]"
                   href="{{ route('admin.pj.'.$key) }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @if ($peringatan)
            <x-alert type="warning" :dismissible="false">{{ $peringatan }}</x-alert>
        @endif
        @if ($errors->any())
            <x-alert type="error">{{ $errors->first() }}</x-alert>
        @endif
        @if ($hasil)
            <section class="card min-w-0">
                <form method="GET" action="{{ route('admin.pj.'.$tab) }}" class="grid items-end gap-3 border-b border-slate-100 p-5 sm:grid-cols-2 xl:grid-cols-3">
                    @if ($tab === 'riwayat')
                        <div>
                            <label class="form-label" for="mahasiswa_id">Mahasiswa</label>
                            <select class="form-input" id="mahasiswa_id" name="mahasiswa_id">
                                <option value="">Semua mahasiswa</option>
                                @foreach ($mahasiswa as $user)
                                    <option value="{{ $user->id }}" @selected(($filter['mahasiswa_id'] ?? null) == $user->id)>{{ $user->name }} · {{ $user->username }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div>
                            <label class="form-label" for="q">Nama, NIM, atau mata kuliah</label>
                            <input type="search" class="form-input" id="q" name="q" value="{{ $filter['q'] ?? '' }}" maxlength="150" placeholder="Cari PJ">
                        </div>
                        <div>
                            <label class="form-label" for="kelas_id">Kelas / paralel</label>
                            <select class="form-input" name="kelas_id" id="kelas_id">
                                <option value="">Semua kelas</option>
                                @foreach ($kelas as $k)
                                    <option value="{{ $k->id }}" @selected(($filter['kelas_id'] ?? null) == $k->id)>
                                        {{ $k->mataKuliah->nama }} · {{ $k->nama }} · {{ $semester[$k->semester_id]->jenis }} {{ $semester[$k->semester_id]->tahun_akademik }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="form-label" for="semester_id">Semester</label>
                        <select class="form-input" name="semester_id" id="semester_id">
                            <option value="">{{ $tab === 'aktif' ? 'Semester aktif' : 'Semua semester' }}</option>
                            @foreach ($semester as $s)
                                <option value="{{ $s->id }}" @selected(($filter['semester_id'] ?? null) == $s->id)>{{ ucfirst($s->jenis) }} {{ $s->tahun_akademik }}{{ $s->aktif ? ' (aktif)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($tab === 'pengajuan')
                        <div>
                            <label class="form-label" for="status">Status</label>
                            <select class="form-input" name="status" id="status">
                                <option value="">Semua status</option>
                                @foreach (['menunggu', 'disetujui', 'ditolak', 'dibatalkan'] as $status)
                                    <option value="{{ $status }}" @selected(($filter['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        <button class="btn-primary">Terapkan</button>
                        <a class="btn-secondary" href="{{ route('admin.pj.'.$tab) }}">Reset</a>
                    </div>
                </form>

                <ul class="divide-y divide-slate-100 text-sm text-slate-600">
                    @forelse ($hasil as $item)
                        <li class="space-y-3 wrap-anywhere p-5">
                            @if ($tab === 'riwayat')
                                @php($orang = $mahasiswa->get($item->pengguna_terkait_id))
                                @php($periode = $semester->get($item->semester_id))
                                <div class="flex flex-wrap justify-between gap-2">
                                    <p class="font-bold text-[#14274e]">PJ {{ str($item->jenis_tindakan)->after('pj.')->replace('_', ' ') }}</p>
                                    <time>{{ $item->created_at }} WITA</time>
                                </div>
                                <p>{{ $orang?->name }} · NIM {{ $orang?->username }} · {{ ucfirst($periode?->jenis ?? '') }} {{ $periode?->tahun_akademik }}</p>
                                <p>Pelaku: {{ $item->pelaku_id ? $pelaku->get($item->pelaku_id, 'Tidak tersedia') : 'Sistem' }}</p>
                                <p>Status: {{ $item->status_sebelum ?? '—' }} → {{ $item->status_sesudah ?? '—' }}</p>
                                @if ($item->alasan)
                                    <p>Alasan: {{ $item->alasan }}</p>
                                @endif
                            @else
                                <div class="grid items-start gap-3 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_auto]">
                                    <div>
                                        <p class="font-semibold text-[#14274e]">{{ $item->nama }}</p>
                                        <p>NIM {{ $item->nim }}</p>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-800">{{ $item->mata_kuliah }} · {{ $item->kelas }}</p>
                                        <p>{{ ucfirst($item->semester) }} {{ $item->tahun_akademik }}</p>
                                    </div>
                                    <div><x-status-badge :status="$item->status ?? 'aktif'" /></div>
                                </div>
                                @if ($tab === 'pengajuan')
                                    <p>Diajukan {{ $item->diajukan_pada }} WITA</p>
                                    <details>
                                        <summary class="cursor-pointer font-semibold text-[#275dad]">Detail pengajuan</summary>
                                        <div class="mt-2 rounded-lg bg-slate-50 p-3">
                                            <p>{{ $item->kode }} · {{ ucfirst($item->jenis_mata_kuliah) }} · Kelas {{ $item->kelas }}</p>
                                            <p>Waktu keputusan: {{ $item->diputuskan_pada ? $item->diputuskan_pada.' WITA' : '—' }}</p>
                                            <p>Alasan: {{ $item->alasan ?? '—' }}</p>
                                        </div>
                                    </details>
                                @else
                                    <p>Mulai bertugas {{ $item->mulai_pada }} WITA</p>
                                @endif
                                @if ($tab === 'aktif' || $item->status === 'menunggu')
                                    @include('admin.pj.tindakan')
                                @endif
                            @endif
                        </li>
                    @empty
                        <li class="p-8 text-center">Tidak ada data PJ yang sesuai.</li>
                    @endforelse
                </ul>
                @if ($hasil->hasPages())
                    <div class="border-t border-slate-100 p-5">{{ $hasil->links() }}</div>
                @endif
            </section>
        @endif
    </div>
@endsection

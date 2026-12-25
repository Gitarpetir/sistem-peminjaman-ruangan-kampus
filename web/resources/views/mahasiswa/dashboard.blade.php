@extends('layouts.app')

@section('title', 'Beranda')
@section('tampilan_baru', '1')

@section('latar')
    <div class="lantai"></div>
@endsection

@php
    $sekarang = now('Asia/Makassar');
    $urlPeminjaman = Route::has('mahasiswa.peminjaman.index') ? route('mahasiswa.peminjaman.index') : null;
    $urlAjukan = Route::has('mahasiswa.peminjaman.create') ? route('mahasiswa.peminjaman.create') : null;
    $urlJadiPj = Route::has('mahasiswa.pj.pengajuan') ? route('mahasiswa.pj.pengajuan') : null;
@endphp

@section('atas')
    <div class="penjelajah" data-lorong
        data-hari-ini="{{ $sekarang->toDateString() }}"
        data-jam-kini="{{ $sekarang->format('H:i') }}"
        data-tanggal="{{ $tanggal }}"
        data-akhir-semester="{{ $akhirSemester }}"
        data-alamat="{{ route('mahasiswa.ketersediaan.denah') }}"
        data-denah="{{ $denah->toJson() }}">
        <div class="pencari">
            <div>
                <p class="sapaan">Geser jamnya, lalu pilih pintu yang terbuka.</p>
                <h1 aria-live="polite"><b data-teks="judul">Ruangan kosong</b><br><span class="angka" data-teks="jam"></span></h1>
            </div>

            <div class="setelan" role="group" aria-label="Atur pencarian">
                <div class="setel">
                    <button type="button" data-hari="-1" aria-label="Hari sebelumnya"><x-kampus.ikon nama="kiri" /></button>
                    <button type="button" class="isi-setel" data-atur="tanggal" aria-haspopup="dialog" aria-expanded="false"><small>Tanggal</small><b data-teks="tanggal"></b></button>
                    <button type="button" data-hari="1" aria-label="Hari berikutnya"><x-kampus.ikon nama="kanan" /></button>
                </div>
                <div class="setel">
                    <button type="button" data-durasi="-1" aria-label="Kurangi satu SKS"><x-kampus.ikon nama="kurang" /></button>
                    <span><small><span class="hanya-lebar">Durasi </span><span data-teks="sks"></span></small><b data-teks="durasi" aria-live="polite"></b></span>
                    <button type="button" data-durasi="1" aria-label="Tambah satu SKS"><x-kampus.ikon nama="tambah" /></button>
                </div>
                <div class="setel">
                    <button type="button" class="isi-setel kiri" data-atur="orang" aria-haspopup="listbox" aria-expanded="false"><small>Jumlah orang</small><b data-teks="orang"></b><x-kampus.ikon nama="bawah" /></button>
                </div>
            </div>
        </div>

        <x-kampus.tanaman />
        <x-kampus.tanaman class="kanan" />

        <div @class(['lorong', 'ramai' => $denah->count() > 8]) style="--kolom:{{ max(8, $denah->count()) }}">
            @foreach ($denah as $ruang)
                <x-kampus.pintu-ruang :ruang="$ruang" :urutan="$loop->index" data-pintu="{{ $ruang['id'] }}" />
            @endforeach
        </div>

        <div class="penggeser">
            <input type="range" data-penggeser min="360" max="1080" step="10" value="780" aria-label="Jam mulai">
            <div class="skala angka"><span>06.00</span><span>09.00</span><span>12.00</span><span>15.00</span><span>18.00</span></div>
        </div>
    </div>
@endsection

@section('content')
    <div @class(['petak' => $kelasBerikutnya || $urlJadiPj])>
        @if ($kelasBerikutnya)
            <section class="berikut">
                <div class="baris-atas"><span>Kelas berikutnya</span><span>{{ $kelasBerikutnya['mulai_dalam'] }}</span></div>
                <div class="jam-besar angka">{{ $kelasBerikutnya['jam_mulai'] }}</div>
                <div>
                    <h2>{{ $kelasBerikutnya['mata_kuliah'] }}</h2>
                    <p>{{ $kelasBerikutnya['kelas'] }} di {{ $kelasBerikutnya['ruangan'] }}, selesai {{ $kelasBerikutnya['jam_selesai'] }}</p>
                </div>
                <a class="tombol" href="{{ route('mahasiswa.jadwal.index', ['tanggal' => $kelasBerikutnya['tanggal'], 'mata_kuliah_saya' => 1]) }}">Lihat jadwal</a>
            </section>
        @elseif ($urlJadiPj)
            <section class="berikut">
                <h2>Pegang mata kuliahmu sebagai PJ</h2>
                <p>PJ bisa memindahkan jadwal kelasnya sendiri.</p>
                <a class="tombol" href="{{ $urlJadiPj }}">Lihat kelas</a>
            </section>
        @endif

        <section>
            <div class="bagian">
                <h2>Peminjamanmu</h2>
                @if ($urlPeminjaman)
                    <a class="taut" href="{{ $urlPeminjaman }}">Lihat semua</a>
                @endif
            </div>
            @forelse ($pengajuanTerbaru as $pinjam)
                <x-kampus.baris-pinjam :pinjam="$pinjam" />
            @empty
                <p class="redup">Belum ada peminjaman.</p>
            @endforelse
        </section>
    </div>
@endsection

@push('modals')
    <x-kampus.lembar id="lembar-ruang" judul="Ruangan" data-ajukan="{{ $urlAjukan }}" data-jadwal="{{ route('mahasiswa.jadwal.index') }}">
        <div>
            <b data-ruang="hari"></b>
            <p class="redup" data-ruang="kosong"></p>
            <div class="sela angka" data-ruang="sela"></div>
        </div>
        <dl class="data">
            <div><dt>Kapasitas</dt><dd data-ruang="kapasitas"></dd></div>
            <div><dt>Fasilitas</dt><dd data-ruang="fasilitas"></dd></div>
        </dl>
        <div class="aksi">
            <a class="tombol polos" data-ruang="jadwal">Lihat jadwal seminggu</a>
            <a class="tombol polos" data-ruang="rincian">Rincian ruangan</a>
        </div>
    </x-kampus.lembar>
@endpush

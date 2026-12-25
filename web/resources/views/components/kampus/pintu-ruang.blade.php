@props(['ruang', 'urutan' => 0, 'terbuka' => false, 'keterangan' => ''])

<button type="button" {{ $attributes->class(['pintu', 'lab' => $ruang['jenis'] === 'laboratorium']) }} style="--i:{{ $urutan }}" data-terbuka="{{ $terbuka ? 'true' : 'false' }}" aria-label="{{ $ruang['nama'] }}">
    <span class="papan-nama"><b>{{ $ruang['nama_singkat'] }}</b><small>{{ $keterangan }}</small></span>
    <span class="kusen">
        <span class="ruang-dalam"><x-kampus.isi-ruang :lab="$ruang['jenis'] === 'laboratorium'" /></span>
        <span class="daun"><span class="gagang"></span><span class="teduh"></span></span>
    </span>
    <span class="sinar"></span>
</button>

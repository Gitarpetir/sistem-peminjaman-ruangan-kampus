@props(['tanggal'])

<span class="tgl-kotak"><b>{{ $tanggal->day }}</b><small>{{ $tanggal->locale('id')->translatedFormat('D') }}</small></span>

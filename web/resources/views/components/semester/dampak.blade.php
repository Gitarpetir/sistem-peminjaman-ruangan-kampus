@props(['aktif', 'dampak'])

@php
    $akibat = array_filter([
        $dampak['pj_aktif'] ? "{$dampak['pj_aktif']} PJ berhenti bertugas" : null,
        $dampak['pengajuan_menunggu'] ? "{$dampak['pengajuan_menunggu']} pengajuan PJ dibatalkan" : null,
    ]);
@endphp

@if ($aktif)
    <x-kampus.pesan jenis="awas" {{ $attributes }}>
        {{ $aktif->nama }} tidak aktif lagi{{ $akibat ? '. '.implode(' dan ', $akibat) : '' }}. Akun, jadwal lama, dan riwayat tetap tersimpan.
        @if ($aktif->tanggal_selesai->gte(today('Asia/Makassar')))
            Semester itu sebenarnya baru selesai {{ $aktif->tanggal_selesai->copy()->locale('id')->translatedFormat('j F Y') }}.
        @endif
    </x-kampus.pesan>
@endif

@props(['pertemuan', 'kini'])

@php($pilihan = [
    'sekali' => ['Pertemuan ini saja', 'Langsung berlaku', route('mahasiswa.pj.pertemuan.pindah', $pertemuan)],
    'seterusnya' => ['Sampai akhir semester', 'Perlu disetujui admin', route('mahasiswa.pj.pertemuan.permanen', $pertemuan)],
])

<div {{ $attributes->class('grid grid-cols-2 gap-1.25 rounded-21 bg-[#ebe7fb] p-1.25') }} role="group" aria-label="Berlaku untuk">
    @foreach ($pilihan as $kunci => [$judul, $keterangan, $alamat])
        <a
            href="{{ $alamat }}"
            data-tetap
            @if ($kunci === $kini) aria-current="true" @endif
            class="group rounded-13 px-5.25 py-3.25 leading-[1.35] text-redup transition-colors duration-200 hover:text-tinta aria-[current=true]:bg-white aria-[current=true]:text-tinta aria-[current=true]:shadow-[0_2px_8px_#1e0f7824] max-md:px-3.25"
        >
            <b class="block font-semibold">{{ $judul }}</b>
            <span class="text-kecil text-redup">{{ $keterangan }}</span>
        </a>
    @endforeach
</div>

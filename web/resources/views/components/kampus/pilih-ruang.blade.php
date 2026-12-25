@props(['ruangans', 'kini' => null])

<fieldset {{ $attributes }}>
    <legend class="mb-2 font-semibold">Ruangan</legend>
    <div class="grid grid-cols-3 gap-2 max-laptop:grid-cols-2">
        @foreach ($ruangans as $ruangan)
            <label class="group grid cursor-pointer gap-0.5 rounded-21 border-2 border-transparent bg-kabut px-5.25 py-3.25 transition-colors duration-200 hover:bg-kabut-tua has-checked:border-biru has-checked:bg-white has-focus-visible:outline-3 has-focus-visible:outline-lila max-md:px-3.25" data-ruang="{{ $ruangan->id }}" data-jenis="{{ $ruangan->jenis }}">
                <input class="sr-only" type="radio" name="ruangan_id" value="{{ $ruangan->id }}" required @checked($ruangan->id === (int) $kini)>
                <b class="font-judul font-semibold">{{ $ruangan->nama_singkat }}</b>
                <span class="text-kecil text-redup">{{ $ruangan->kapasitas }} orang</span>
                <small class="min-h-5.25 text-kecil font-medium text-redup group-data-[status=Kosong]:text-hijau group-data-[status=Terisi]:text-merah group-data-[status=Dipinjam]:text-[#8a5a00]" data-status-ruang></small>
            </label>
        @endforeach
    </div>
    <x-kampus.salah nama="ruangan_id" class="mt-2 block" />
</fieldset>

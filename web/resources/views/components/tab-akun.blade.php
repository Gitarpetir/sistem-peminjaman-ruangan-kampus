<nav class="flex gap-5 text-sm font-semibold" aria-label="Jenis akun">
    @foreach (['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen'] as $jenis => $label)
        <a href="{{ route('admin.'.$jenis.'.index') }}" class="py-2 text-slate-600 hover:text-[#275dad] aria-[current=page]:border-b-2 aria-[current=page]:border-[#275dad] aria-[current=page]:text-[#275dad]"
           @if (request()->routeIs('admin.'.$jenis.'.*')) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

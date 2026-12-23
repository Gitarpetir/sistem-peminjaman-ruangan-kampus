<nav class="flex gap-5 text-sm font-semibold" aria-label="Semester dan kelas">
    @foreach (['semester' => 'Semester', 'kelas' => 'Kelas & Paralel'] as $bagian => $label)
        <a href="{{ route('admin.'.$bagian.'.index') }}"
           class="py-2 text-slate-600 hover:text-[#275dad] aria-[current=page]:border-b-2 aria-[current=page]:border-[#275dad] aria-[current=page]:text-[#275dad]"
           @if (request()->routeIs('admin.'.$bagian.'.*')) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

@props(['id', 'judul', 'label' => null])

<dialog class="lembar" id="{{ $id }}" aria-labelledby="{{ $id }}-judul" {{ $attributes }}>
    <div class="dalam">
        <header>
            <div>
                @if ($label)
                    <span class="redup">{{ $label }}</span>
                @endif
                <h2 id="{{ $id }}-judul">{{ $judul }}</h2>
            </div>
            <button type="button" class="bulat" data-tutup aria-label="Tutup"><x-kampus.ikon nama="silang" /></button>
        </header>

        {{ $slot }}
    </div>
</dialog>

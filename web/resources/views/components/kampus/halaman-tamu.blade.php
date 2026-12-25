<main class="grid min-h-svh grid-cols-[minmax(0,1fr)_minmax(0,1.618fr)] bg-white bg-tamu max-laptop:grid-cols-2 max-md:grid-cols-1 max-md:grid-rows-[auto_1fr]">
    <div class="grid grid-rows-[1fr_auto] items-center gap-8.5 px-antar pt-isi pb-8.5 max-desktop:px-13.75 max-laptop:px-8.5 max-md:gap-13.75 max-md:px-5.25 max-md:pt-8.5">
        {{ $slot }}

        <footer><x-kampus.identitas-prodi tamu /></footer>
    </div>

    <x-kampus.gerbang {{ $attributes }} />
</main>

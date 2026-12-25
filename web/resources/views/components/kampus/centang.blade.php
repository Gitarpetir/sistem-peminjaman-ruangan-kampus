<label class="flex min-h-13.75 items-center justify-between gap-3.25 border-b border-garis font-medium">
    {{ $slot }}
    <input type="checkbox" {{ $attributes->class('size-6 flex-none appearance-none rounded-lg border-2 border-kelabu bg-center bg-no-repeat checked:border-biru checked:bg-biru checked:bg-centang') }}>
</label>

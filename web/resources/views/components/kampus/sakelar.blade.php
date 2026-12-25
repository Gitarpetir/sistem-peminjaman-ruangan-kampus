@props(['nyala' => false])

<span {{ $attributes->class([
    'h-7 w-11.5 flex-none rounded-full p-1.25 transition-colors duration-200 after:block after:size-4.5 after:rounded-full after:bg-white after:transition-transform after:duration-200',
    'group-has-checked:bg-biru group-has-checked:after:translate-x-4.5',
    'bg-biru after:translate-x-4.5' => $nyala,
    'bg-kelabu' => ! $nyala,
]) }} aria-hidden="true"></span>

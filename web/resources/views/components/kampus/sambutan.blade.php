@props(['nama'])

<div class="pointer-events-none fixed inset-0 z-20 grid animate-lewat place-content-center justify-items-center gap-5.25 bg-mentari p-8.5 text-center motion-reduce:hidden" data-sambutan role="status">
    <x-kampus.tanda />
    <p class="animate-naik font-judul text-judul leading-[1.05] font-semibold tracking-[-.015em] text-balance">Selamat datang, {{ $nama }}</p>
</div>

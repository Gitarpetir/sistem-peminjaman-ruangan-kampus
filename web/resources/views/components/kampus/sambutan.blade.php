@props(['nama'])

<div class="sambutan" data-sambutan role="status">
    <span class="tanda"><x-kampus.ikon nama="centang" /></span>
    <p>Selamat datang, {{ $nama }}</p>
</div>

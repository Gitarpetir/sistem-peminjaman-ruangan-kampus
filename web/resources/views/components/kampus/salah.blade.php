@props(['nama'])

@error($nama)
    <small {{ $attributes->class('text-kecil font-medium text-merah') }} id="salah-{{ $nama }}">{{ $message }}</small>
@enderror

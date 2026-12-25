@props(['nama', 'kosong', 'bentuk' => null])

<span @if ($nama) data-cermin="{{ $nama }}" data-kosong="{{ $kosong }}" @endif @if ($bentuk) data-bentuk="{{ $bentuk }}" @endif {{ $attributes }}>{{ $slot->isEmpty() ? $kosong : $slot }}</span>

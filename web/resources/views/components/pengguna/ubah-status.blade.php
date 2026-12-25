@props(['alamat', 'aktifkan' => false])

<form method="POST" action="{{ $alamat }}" {{ $attributes->class('grid gap-2') }}>
    @csrf
    @method('PATCH')
    <input type="hidden" name="is_active" value="{{ $aktifkan ? 1 : 0 }}">
    {{ $slot }}
</form>

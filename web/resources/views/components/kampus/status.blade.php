@props(['nama'])

<span class="status {{ Str::before(Str::ucfirst($nama), ' ') }}">{{ Str::ucfirst($nama) }}</span>

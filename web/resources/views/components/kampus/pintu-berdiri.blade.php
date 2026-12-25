@props(['terbuka' => false, 'lab' => false])

<span {{ $attributes->class([
    'pintu relative block [&_.sinar]:absolute [&_.sinar]:inset-x-0 [&_.sinar]:top-full [&_.sinar]:h-8.5',
    'lab' => $lab,
]) }} data-terbuka="{{ $terbuka ? 'true' : 'false' }}" aria-hidden="true"><x-kampus.pintu :lab="$lab" /></span>

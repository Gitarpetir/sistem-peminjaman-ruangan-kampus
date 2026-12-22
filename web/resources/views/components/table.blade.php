@props([
    'headers' => [],
    'striped' => false,
])

<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
        @if (! empty($headers) || (isset($head) && ! $head->isEmpty()))
            <thead class="bg-slate-50 text-xs font-bold text-slate-600">
                @if (isset($head) && ! $head->isEmpty())
                    {{ $head }}
                @else
                    <tr>
                        @foreach ($headers as $header)
                            @php
                                $label = is_array($header) ? ($header['label'] ?? '') : $header;
                                $align = is_array($header) ? ($header['align'] ?? 'left') : 'left';
                                $alignClass = match ($align) {
                                    'right' => 'text-right',
                                    'center' => 'text-center',
                                    default => 'text-left',
                                };
                            @endphp
                            <th scope="col" class="whitespace-nowrap px-4 py-3.5 first:pl-5 last:pr-5 {{ $alignClass }}">
                                {{ $label }}
                            </th>
                        @endforeach
                    </tr>
                @endif
            </thead>
        @endif

        <tbody class="divide-y divide-slate-100 bg-white {{ $striped ? '[&>tr:nth-child(even)]:bg-slate-50/50' : '' }}">
            {{ $slot }}
        </tbody>

        @if (isset($foot) && ! $foot->isEmpty())
            <tfoot class="border-t border-slate-200 bg-slate-50/80 text-xs font-semibold text-slate-600">
                {{ $foot }}
            </tfoot>
        @endif
    </table>
</div>

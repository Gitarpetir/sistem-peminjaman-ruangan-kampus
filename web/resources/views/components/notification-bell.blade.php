@props([
    'notifications' => [],
    'unreadCount' => null,
    'notificationsUrl' => null,
    'historyUrl' => '#',
    'markAllReadUrl' => null,
])

@php
    $items = collect($notifications);
    $previewItems = $items->take(5);
    $count = $unreadCount ?? $items->filter(fn ($item) => empty(data_get($item, 'read_at')))->count();
    $allNotificationsUrl = $notificationsUrl ?: $historyUrl;
@endphp

<div class="relative" data-dropdown-root>
    <button
        type="button"
        data-dropdown-toggle="notification-dropdown"
        aria-expanded="false"
        aria-haspopup="true"
        aria-label="Notifikasi{{ $count > 0 ? " ({$count} belum dibaca)" : '' }}"
        class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-1"
    >
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>

        @if ($count > 0)
            <span class="absolute -top-1 -right-1 inline-flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white ring-2 ring-white">
                {{ $count > 99 ? '99+' : $count }}
            </span>
        @endif
    </button>

    <div
        id="notification-dropdown"
        data-dropdown-menu
        class="absolute right-0 z-50 mt-2 hidden w-80 max-w-[calc(100vw-2rem)] origin-top-right overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl sm:w-96"
    >
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Notifikasi</h3>
                <p class="text-xs text-slate-500">Pembaruan status peminjaman &amp; jadwal</p>
            </div>

            @if ($markAllReadUrl && $count > 0)
                <form method="POST" action="{{ $markAllReadUrl }}">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-blue-700 hover:text-blue-800 hover:underline">
                        Tandai dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
            @forelse ($previewItems as $notification)
                @php
                    $payload = data_get($notification, 'data', $notification);
                    $status = data_get($payload, 'status') ?? data_get($payload, 'status_baru');
                    $ruangan = data_get($payload, 'ruangan');
                    $tanggal = data_get($payload, 'tanggal');
                    $jam = data_get($payload, 'jam');
                    $alasan = data_get($payload, 'alasan');
                    $pesan = data_get($payload, 'pesan') ?? data_get($payload, 'message');
                    $isUnread = empty(data_get($notification, 'read_at'));
                @endphp

                <div class="px-4 py-3 transition hover:bg-slate-50 {{ $isUnread ? 'bg-blue-50/40' : '' }}">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-sm font-medium text-slate-900">
                            {{ $ruangan ?? 'Pemberitahuan Sistem' }}
                        </p>
                        @if ($status)
                            <x-status-badge :status="$status" size="xs" />
                        @endif
                    </div>

                    @if ($tanggal || $jam)
                        <p class="mt-1 text-xs text-slate-600">
                            {{ trim(implode(' · ', array_filter([$tanggal, $jam ? "{$jam} WITA" : null]))) }}
                        </p>
                    @endif

                    @if ($pesan)
                        <p class="mt-1.5 text-xs leading-relaxed text-slate-700">{{ $pesan }}</p>
                    @endif

                    @if ($alasan)
                        <p class="mt-1.5 rounded-lg bg-slate-100/80 px-2.5 py-1.5 text-xs text-slate-700">
                            <span class="font-medium text-slate-800">Alasan:</span> {{ $alasan }}
                        </p>
                    @endif
                </div>
            @empty
                <div class="px-4 py-8 text-center">
                    <div class="mx-auto mb-2.5 flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                    </div>
                    <p class="text-sm font-medium text-slate-700">Belum ada notifikasi baru</p>
                    <p class="mt-0.5 text-xs text-slate-500">Keputusan admin dan perubahan status akan muncul di sini.</p>
                </div>
            @endforelse
        </div>

        <div class="border-t border-slate-100 bg-slate-50 px-4 py-2.5 text-center">
            <a href="{{ $allNotificationsUrl }}" class="text-xs font-semibold text-[#275dad] hover:text-[#14274e] hover:underline">
                Lihat semua notifikasi
            </a>
        </div>
    </div>
</div>

@extends('layouts.app')

@section('title', 'Daftar Notifikasi')
@section('header', 'Daftar Notifikasi')
@section('subheader', 'Pembaruan keputusan admin, pembatalan, dan pengalihan ruangan (FR-12 · WITA)')

@php
    use Illuminate\Support\Facades\Route;

    $rawNotifications = $notifications ?? collect();
    $isPaginator = is_object($rawNotifications) && method_exists($rawNotifications, 'items');
    $items = collect($isPaginator ? $rawNotifications->items() : $rawNotifications);

    $statusFilter = in_array(request('status', $filterStatus ?? 'semua'), ['semua', 'belum_dibaca'], true)
        ? request('status', $filterStatus ?? 'semua')
        : 'semua';

    $totalSemua = $totalCount ?? ($isPaginator && method_exists($rawNotifications, 'total') ? $rawNotifications->total() : $items->count());
    $totalBelumDibaca = $unreadCount ?? $items->filter(fn ($item) => empty(data_get($item, 'read_at')))->count();

    $displayedItems = ($statusFilter === 'belum_dibaca' && ! isset($filterStatus))
        ? $items->filter(fn ($item) => empty(data_get($item, 'read_at')))->values()
        : $items;

    $indexUrl = Route::has('notifikasi.index')
        ? route('notifikasi.index')
        : (Route::has('notifications.index') ? route('notifications.index') : url()->current());

    $markAllReadUrl = $markAllReadUrl ?? (
        Route::has('notifikasi.read-all')
            ? route('notifikasi.read-all')
            : (Route::has('notifications.read-all') ? route('notifications.read-all') : null)
    );

    $resolveMarkReadUrl = static function ($notification): ?string {
        $customUrl = data_get($notification, 'mark_read_url');
        if ($customUrl) {
            return (string) $customUrl;
        }

        $id = data_get($notification, 'id');
        if (! $id) {
            return null;
        }

        if (Route::has('notifikasi.read')) {
            return route('notifikasi.read', $id);
        }

        if (Route::has('notifications.read')) {
            return route('notifications.read', $id);
        }

        return null;
    };
@endphp

@section('header-actions')
    @if ($totalBelumDibaca > 0 && $markAllReadUrl)
        <form method="POST" action="{{ $markAllReadUrl }}">
            @csrf
            <x-button type="submit" variant="primary" size="sm">
                Tandai Semua Dibaca
            </x-button>
        </form>
    @endif
@endsection

@section('content')
    <div class="space-y-5">
        {{-- Bar Filter Status (Semua / Belum Dibaca) + Aksi Tandai Semua Dibaca --}}
        <x-card :padding="false">
            <div class="flex flex-col justify-between gap-3 px-5 py-4 sm:flex-row sm:items-center">
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1" role="tablist" aria-label="Filter status notifikasi">
                    <a
                        href="{{ $indexUrl }}?status=semua"
                        role="tab"
                        aria-selected="{{ $statusFilter === 'semua' ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-2 rounded-md px-3.5 py-1.5 text-xs font-semibold transition {{ $statusFilter === 'semua' ? 'bg-[#14274e] text-white shadow-xs' : 'text-slate-600 hover:text-[#14274e]' }}"
                    >
                        <span>Semua</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $statusFilter === 'semua' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                            {{ $totalSemua }}
                        </span>
                    </a>
                    <a
                        href="{{ $indexUrl }}?status=belum_dibaca"
                        role="tab"
                        aria-selected="{{ $statusFilter === 'belum_dibaca' ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-2 rounded-md px-3.5 py-1.5 text-xs font-semibold transition {{ $statusFilter === 'belum_dibaca' ? 'bg-[#14274e] text-white shadow-xs' : 'text-slate-600 hover:text-[#14274e]' }}"
                    >
                        <span>Belum Dibaca</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $statusFilter === 'belum_dibaca' ? 'bg-rose-500 text-white' : 'bg-rose-100 text-rose-700' }}">
                            {{ $totalBelumDibaca }}
                        </span>
                    </a>
                </div>

                @if ($totalBelumDibaca > 0)
                    @if ($markAllReadUrl)
                        <form method="POST" action="{{ $markAllReadUrl }}" class="sm:hidden">
                            @csrf
                            <x-button type="submit" variant="secondary" size="sm" :full-width="true">
                                Tandai Semua Dibaca
                            </x-button>
                        </form>
                    @else
                        <span class="text-xs text-slate-500">
                            {{ $totalBelumDibaca }} notifikasi belum dibaca
                        </span>
                    @endif
                @endif
            </div>

            {{-- Daftar Item Notifikasi --}}
            @if ($displayedItems->isNotEmpty())
                <ul class="divide-y divide-slate-100 border-t border-slate-100">
                    @foreach ($displayedItems as $notification)
                        @php
                            $payload = data_get($notification, 'data', $notification);
                            $status = data_get($payload, 'status') ?? data_get($payload, 'status_baru');
                            $ruangan = data_get($payload, 'ruangan') ?? 'Pemberitahuan Sistem';
                            $tanggal = data_get($payload, 'tanggal');
                            $jam = data_get($payload, 'jam');
                            $pesan = data_get($payload, 'pesan') ?? data_get($payload, 'message');
                            $alasan = data_get($payload, 'alasan');
                            $waktuDibuat = data_get($notification, 'created_at_label') ?? data_get($notification, 'created_at');
                            $isUnread = empty(data_get($notification, 'read_at'));
                            $markReadUrl = $resolveMarkReadUrl($notification);
                        @endphp

                        <li class="flex flex-col justify-between gap-4 px-5 py-4 transition hover:bg-slate-50/80 sm:flex-row sm:items-start {{ $isUnread ? 'bg-[#eef4fc]/55' : 'bg-white' }}">
                            <div class="flex min-w-0 flex-1 items-start gap-3">
                                <span
                                    class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $isUnread ? 'bg-[#275dad]' : 'bg-slate-300' }}"
                                    aria-label="{{ $isUnread ? 'Belum dibaca' : 'Sudah dibaca' }}"
                                ></span>

                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-bold text-[#14274e]">{{ $ruangan }}</p>
                                        @if ($status)
                                            <x-status-badge :status="$status" size="xs" />
                                        @endif
                                        @if ($isUnread)
                                            <span class="rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-[#14274e]">Baru</span>
                                        @endif
                                    </div>

                                    @if ($tanggal || $jam)
                                        <p class="text-xs font-medium text-slate-600">
                                            {{ trim(implode(' · ', array_filter([$tanggal, $jam ? "{$jam} WITA" : null]))) }}
                                        </p>
                                    @endif

                                    @if ($pesan)
                                        <p class="text-sm leading-relaxed text-slate-700">{{ $pesan }}</p>
                                    @endif

                                    @if ($alasan)
                                        <p class="rounded-lg border border-slate-200/80 bg-white px-3 py-2 text-xs text-slate-700">
                                            <span class="font-semibold text-slate-900">Alasan:</span> {{ $alasan }}
                                        </p>
                                    @endif

                                    @if ($waktuDibuat)
                                        <p class="text-[11px] text-slate-400">{{ $waktuDibuat }}</p>
                                    @endif
                                </div>
                            </div>

                            @if ($isUnread && $markReadUrl)
                                <form method="POST" action="{{ $markReadUrl }}" class="shrink-0 pl-5 sm:pl-0">
                                    @csrf
                                    <x-button type="submit" variant="secondary" size="xs">
                                        Tandai Dibaca
                                    </x-button>
                                </form>
                            @elseif (! $isUnread)
                                <span class="shrink-0 pl-5 text-[11px] font-medium text-slate-400 sm:pl-0">
                                    Sudah dibaca
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($isPaginator && method_exists($rawNotifications, 'hasPages') && $rawNotifications->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4">
                        {{ $rawNotifications->links() }}
                    </div>
                @endif
            @else
                <div class="border-t border-slate-100">
                    <x-empty-state
                        :title="$statusFilter === 'belum_dibaca' ? 'Tidak ada notifikasi belum dibaca' : 'Belum ada notifikasi'"
                        :description="$statusFilter === 'belum_dibaca'
                            ? 'Semua pemberitahuan status peminjaman dan jadwal Anda sudah dibaca.'
                            : 'Keputusan persetujuan, penolakan, pembatalan, dan pengalihan ruangan akan muncul di halaman ini.'"
                    >
                        @if ($statusFilter === 'belum_dibaca')
                            <x-button :href="$indexUrl . '?status=semua'" variant="secondary" size="sm">
                                Lihat Semua Notifikasi
                            </x-button>
                        @endif
                    </x-empty-state>
                </div>
            @endif
        </x-card>
    </div>
@endsection

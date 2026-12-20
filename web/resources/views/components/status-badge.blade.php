@props([
    'status',
    'label' => null,
    'size' => 'sm',
])

@php
    $normalized = strtolower(trim((string) $status));

    $presets = [
        // Status peminjaman & pengajuan (FR-12, gaya pill kontras sesuai Gambar 8 & 11)
        'menunggu' => [
            'label' => 'Menunggu',
            'classes' => 'bg-amber-400/90 text-amber-950',
            'dot' => 'bg-amber-900',
        ],
        'disetujui' => [
            'label' => 'Disetujui',
            'classes' => 'bg-emerald-600 text-white',
            'dot' => 'bg-emerald-100',
        ],
        'ditolak' => [
            'label' => 'Ditolak',
            'classes' => 'bg-rose-600 text-white',
            'dot' => 'bg-rose-100',
        ],
        'dibatalkan' => [
            'label' => 'Dibatalkan',
            'classes' => 'bg-slate-200 text-slate-700',
            'dot' => 'bg-slate-500',
        ],
        'dialihkan' => [
            'label' => 'Dialihkan',
            'classes' => 'bg-orange-500 text-white',
            'dot' => 'bg-orange-100',
        ],
        'selesai' => [
            'label' => 'Selesai',
            'classes' => 'bg-[#275dad] text-white',
            'dot' => 'bg-blue-100',
        ],

        // Status ruangan (FR-02, FR-14)
        'aktif' => [
            'label' => 'Aktif',
            'classes' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200',
            'dot' => 'bg-emerald-500',
        ],
        'nonaktif' => [
            'label' => 'Nonaktif',
            'classes' => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200',
            'dot' => 'bg-slate-400',
        ],

        // Jenis kegiatan & slot kalender (FR-03)
        'kuliah' => [
            'label' => 'Kuliah',
            'classes' => 'bg-blue-100 text-blue-800 ring-1 ring-inset ring-blue-200',
            'dot' => 'bg-blue-600',
        ],
        'praktikum' => [
            'label' => 'Praktikum',
            'classes' => 'bg-purple-100 text-purple-800 ring-1 ring-inset ring-purple-200',
            'dot' => 'bg-purple-600',
        ],
        'perubahan_sementara' => [
            'label' => 'Perubahan Sementara',
            'classes' => 'bg-orange-100 text-orange-800 ring-1 ring-inset ring-orange-200',
            'dot' => 'bg-orange-500',
        ],
        'peminjaman' => [
            'label' => 'Peminjaman Disetujui',
            'classes' => 'bg-amber-100 text-amber-900 ring-1 ring-inset ring-amber-200',
            'dot' => 'bg-amber-500',
        ],
        'kosong' => [
            'label' => 'Tersedia',
            'classes' => 'bg-emerald-100 text-emerald-800 ring-1 ring-inset ring-emerald-200',
            'dot' => 'bg-emerald-500',
        ],
        'diblokir' => [
            'label' => 'Diblokir',
            'classes' => 'bg-slate-200 text-slate-700 ring-1 ring-inset ring-slate-300',
            'dot' => 'bg-slate-500',
        ],

        // Status verifikasi surat (FR-10) & kontak admin (FR-01)
        'terverifikasi' => [
            'label' => 'Surat Terverifikasi',
            'classes' => 'bg-blue-100 text-blue-800 ring-1 ring-inset ring-blue-200',
            'dot' => 'bg-blue-600',
        ],
        'tidak_valid' => [
            'label' => 'Surat Tidak Valid',
            'classes' => 'bg-rose-100 text-rose-800 ring-1 ring-inset ring-rose-200',
            'dot' => 'bg-rose-500',
        ],
        'tanpa_surat' => [
            'label' => 'Tanpa Surat',
            'classes' => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200',
            'dot' => 'bg-slate-400',
        ],
        'baru' => [
            'label' => 'Baru',
            'classes' => 'bg-amber-100 text-amber-900 ring-1 ring-inset ring-amber-200',
            'dot' => 'bg-amber-500',
        ],
        'ditangani' => [
            'label' => 'Ditangani',
            'classes' => 'bg-emerald-100 text-emerald-800 ring-1 ring-inset ring-emerald-200',
            'dot' => 'bg-emerald-500',
        ],
    ];

    $preset = $presets[$normalized] ?? [
        'label' => $label ?? ucfirst(str_replace('_', ' ', $normalized)),
        'classes' => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200',
        'dot' => 'bg-slate-400',
    ];

    $sizeClasses = match ($size) {
        'xs' => 'px-2 py-0.5 text-[11px]',
        'md' => 'px-3 py-1 text-xs',
        default => 'px-2.5 py-0.5 text-xs',
    };
@endphp

<span {{ $attributes->merge([
    'class' => "inline-flex items-center gap-1.5 rounded-md font-semibold {$preset['classes']} {$sizeClasses}",
]) }}>
    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $preset['dot'] }}" aria-hidden="true"></span>
    <span>{{ $label ?? $preset['label'] }}</span>
</span>

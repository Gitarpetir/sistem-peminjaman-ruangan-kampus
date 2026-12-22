<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';

    protected $fillable = [
        'pemohon_id',
        'ruangan_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'keperluan',
        'status',
        'diputuskan_oleh',
        'diputuskan_pada',
        'alasan_keputusan',
        'dibatalkan_oleh',
        'dibatalkan_pada',
        'perpindahan_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'diputuskan_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemohon_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    /** Admin yang menyetujui atau menolak. */
    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    /** Perpindahan kelas yang menggantikan pinjaman ini (status dialihkan). */
    public function perpindahan(): BelongsTo
    {
        return $this->belongsTo(PerpindahanPertemuan::class, 'perpindahan_id');
    }

    public function verifikasiSurat(): HasOne
    {
        return $this->hasOne(VerifikasiSurat::class, 'peminjaman_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerpindahanPertemuan extends Model
{
    protected $table = 'perpindahan_pertemuan';

    protected $fillable = [
        'pertemuan_id',
        'diubah_oleh',
        'tanggal_asal',
        'ruangan_asal_id',
        'jam_mulai_asal',
        'jam_selesai_asal',
        'tanggal_baru',
        'ruangan_baru_id',
        'jam_mulai_baru',
        'jam_selesai_baru',
        'alasan',
        'status',
        'dibatalkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_asal' => 'date',
            'tanggal_baru' => 'date',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    public function pertemuan(): BelongsTo
    {
        return $this->belongsTo(Pertemuan::class, 'pertemuan_id');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }

    public function ruanganAsal(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_asal_id');
    }

    public function ruanganBaru(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_baru_id');
    }
}

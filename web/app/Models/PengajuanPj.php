<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengajuanPj extends Model
{
    protected $table = 'pengajuan_pj';

    protected $fillable = [
        'kelas_id',
        'mahasiswa_id',
        'status',
        'diputuskan_oleh',
        'diputuskan_pada',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'diputuskan_pada' => 'datetime',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function penugasan(): HasOne
    {
        return $this->hasOne(PenugasanPj::class, 'pengajuan_id');
    }
}

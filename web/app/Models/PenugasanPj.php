<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenugasanPj extends Model
{
    protected $table = 'penugasan_pj';

    protected $fillable = [
        'kelas_id',
        'mahasiswa_id',
        'pengajuan_id',
        'mulai_pada',
        'berakhir_pada',
        'alasan_berakhir',
        'diakhiri_oleh',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'mulai_pada' => 'datetime',
            'berakhir_pada' => 'datetime',
            'aktif' => 'integer',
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

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanPj::class, 'pengajuan_id');
    }

    public function pengakhir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diakhiri_oleh');
    }
}

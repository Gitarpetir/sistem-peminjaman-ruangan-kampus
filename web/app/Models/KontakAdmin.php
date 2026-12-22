<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KontakAdmin extends Model
{
    protected $table = 'kontak_admin';

    protected $fillable = [
        'pelapor_id',
        'penugasan_id',
        'pesan',
        'status',
        'ditangani_oleh',
        'ditangani_pada',
    ];

    protected function casts(): array
    {
        return [
            'ditangani_pada' => 'datetime',
        ];
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(PenugasanPj::class, 'penugasan_id');
    }

    public function penangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }
}

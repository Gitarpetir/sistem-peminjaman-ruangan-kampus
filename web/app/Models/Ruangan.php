<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ruangan extends Model
{
    protected $table = 'ruangan';

    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'kapasitas',
        'jumlah_komputer',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'jumlah_komputer' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function fasilitas(): BelongsToMany
    {
        return $this->belongsToMany(Fasilitas::class, 'fasilitas_ruangan', 'ruangan_id', 'fasilitas_id');
    }

    public function jadwalUtama(): HasMany
    {
        return $this->hasMany(JadwalUtama::class, 'ruangan_id');
    }

    public function pertemuan(): HasMany
    {
        return $this->hasMany(Pertemuan::class, 'ruangan_id');
    }
}

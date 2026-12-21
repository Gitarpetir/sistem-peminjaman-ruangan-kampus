<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataKuliah extends Model
{
    protected $table = 'mata_kuliah';

    protected $fillable = [
        'kode',
        'nama',
        'sks',
        'jenis',
        'kategori',
        'semester_kurikulum',
        'teori_id',
    ];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'semester_kurikulum' => 'integer',
        ];
    }

    /** Mata kuliah teori dari sebuah praktikum. */
    public function teori(): BelongsTo
    {
        return $this->belongsTo(self::class, 'teori_id');
    }

    /** Praktikum yang terhubung ke mata kuliah teori ini. */
    public function praktikum(): HasMany
    {
        return $this->hasMany(self::class, 'teori_id');
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'mata_kuliah_id');
    }
}

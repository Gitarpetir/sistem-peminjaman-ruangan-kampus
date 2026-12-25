<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    protected $table = 'semester';

    protected $fillable = [
        'tahun_akademik',
        'jenis',
        'tanggal_mulai',
        'tanggal_selesai',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'aktif' => 'integer',
        ];
    }

    protected function nama(): Attribute
    {
        return Attribute::get(fn () => ucfirst($this->jenis)." {$this->tahun_akademik}");
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'semester_id');
    }
}

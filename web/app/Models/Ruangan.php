<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Ruangan extends Model
{
    public const JENIS = [
        'kelas' => 'Ruang kelas',
        'laboratorium' => 'Laboratorium',
    ];

    private const NAMA_SINGKAT = [
        'Laboratorium Big Data' => 'Big Data',
        'Laboratorium Manajemen Teknologi Informasi' => 'Lab MTI',
        'Laboratorium Komputer Dasar' => 'Lab Dasar',
    ];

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

    protected function namaSingkat(): Attribute
    {
        return Attribute::get(fn () => self::NAMA_SINGKAT[$this->nama] ?? $this->nama);
    }

    protected function namaJenis(): Attribute
    {
        return Attribute::get(fn () => self::JENIS[$this->jenis] ?? $this->jenis);
    }

    protected function ringkasanFasilitas(): Attribute
    {
        return Attribute::get(fn () => $this->fasilitas
            ->pluck('nama')
            ->when($this->jumlah_komputer > 0, fn (Collection $nama) => $nama->prepend("{$this->jumlah_komputer} komputer"))
            ->implode(', '));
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

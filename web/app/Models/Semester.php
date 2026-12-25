<?php

namespace App\Models;

use Carbon\CarbonInterface;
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

    protected function status(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            $this->aktif === 1 => 'Aktif',
            $this->tanggal_selesai->lt(today('Asia/Makassar')) => 'Selesai',
            default => 'Belum aktif',
        });
    }

    protected function rentang(): Attribute
    {
        return Attribute::get(fn () => $this->tulis($this->tanggal_mulai).' sampai '.$this->tulis($this->tanggal_selesai));
    }

    private function tulis(CarbonInterface $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('j F Y');
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'semester_id');
    }
}

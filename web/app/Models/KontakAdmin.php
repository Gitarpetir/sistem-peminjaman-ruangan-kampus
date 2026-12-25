<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KontakAdmin extends Model
{
    public const STATUS = [
        'baru' => 'Menunggu',
        'ditangani' => 'Sudah dibalas',
    ];

    public const TOPIK = [
        'pj' => 'Penugasan PJ',
        'akun' => 'Data akun',
        'jadwal' => 'Jadwal',
        'ruangan' => 'Ruangan',
        'lainnya' => 'Lainnya',
    ];

    protected $table = 'kontak_admin';

    protected $fillable = [
        'pelapor_id',
        'penugasan_id',
        'topik',
        'pesan',
        'status',
        'balasan',
        'ditangani_oleh',
        'ditangani_pada',
    ];

    protected function casts(): array
    {
        return [
            'ditangani_pada' => 'datetime',
        ];
    }

    protected function namaTopik(): Attribute
    {
        return Attribute::get(fn () => self::TOPIK[$this->topik] ?? self::TOPIK['lainnya']);
    }

    protected function namaStatus(): Attribute
    {
        return Attribute::get(fn () => self::STATUS[$this->status]);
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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pertemuan extends Model
{
    protected $table = 'pertemuan';

    protected $fillable = [
        'jadwal_induk_id',
        'jadwal_id',
        'nomor_pertemuan',
        'tanggal_asli',
        'tanggal',
        'ruangan_id',
        'jam_mulai',
        'jam_selesai',
        'dipindahkan',
    ];

    protected function casts(): array
    {
        return [
            'nomor_pertemuan' => 'integer',
            'tanggal_asli' => 'date',
            'tanggal' => 'date',
            'dipindahkan' => 'boolean',
        ];
    }

    /** Versi jadwal yang sedang berlaku. */
    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalUtama::class, 'jadwal_id')->withTrashed();
    }

    /** Jadwal rutin pertama; bagian dari identitas pertemuan. */
    public function jadwalInduk(): BelongsTo
    {
        return $this->belongsTo(JadwalUtama::class, 'jadwal_induk_id')->withTrashed();
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function perpindahan(): HasMany
    {
        return $this->hasMany(PerpindahanPertemuan::class, 'pertemuan_id');
    }
}

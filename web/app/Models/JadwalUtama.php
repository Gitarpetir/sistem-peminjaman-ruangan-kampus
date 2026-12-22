<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JadwalUtama extends Model
{
    use SoftDeletes;

    protected $table = 'jadwal_utama';

    protected $fillable = [
        'kelas_id',
        'mata_kuliah_id',
        'jenis_kegiatan',
        'ruangan_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'berlaku_mulai',
        'berlaku_sampai',
        'menggantikan_id',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'hari' => 'integer',
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'mata_kuliah_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Jadwal lama yang digantikan oleh jadwal ini (perubahan permanen). */
    public function menggantikan(): BelongsTo
    {
        return $this->belongsTo(self::class, 'menggantikan_id');
    }

    /** Pertemuan yang saat ini mengikuti versi jadwal ini. */
    public function pertemuan(): HasMany
    {
        return $this->hasMany(Pertemuan::class, 'jadwal_id');
    }

    public function pengajuanPerubahan(): HasMany
    {
        return $this->hasMany(PengajuanJadwalPermanen::class, 'jadwal_id');
    }
}

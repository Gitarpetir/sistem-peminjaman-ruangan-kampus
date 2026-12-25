<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanJadwalPermanen extends Model
{
    public const STATUS = ['menunggu', 'disetujui', 'ditolak', 'dibatalkan'];

    protected $table = 'pengajuan_jadwal_permanen';

    protected $fillable = [
        'jadwal_id',
        'diajukan_oleh',
        'ruangan_baru_id',
        'hari_baru',
        'jam_mulai_baru',
        'jam_selesai_baru',
        'tanggal_efektif',
        'alasan',
        'status',
        'diputuskan_oleh',
        'diputuskan_pada',
        'alasan_keputusan',
        'jadwal_baru_id',
    ];

    protected function casts(): array
    {
        return [
            'hari_baru' => 'integer',
            'tanggal_efektif' => 'date',
            'diputuskan_pada' => 'datetime',
        ];
    }

    protected function usulan(): Attribute
    {
        return Attribute::get(fn () => (new JadwalUtama([
            'ruangan_id' => $this->ruangan_baru_id,
            'hari' => $this->hari_baru,
            'jam_mulai' => $this->jam_mulai_baru,
            'jam_selesai' => $this->jam_selesai_baru,
        ]))->setRelation('ruangan', $this->ruanganBaru));
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalUtama::class, 'jadwal_id')->withTrashed();
    }

    public function jadwalBaru(): BelongsTo
    {
        return $this->belongsTo(JadwalUtama::class, 'jadwal_baru_id')->withTrashed();
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function ruanganBaru(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_baru_id');
    }
}

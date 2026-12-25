<?php

namespace App\Models;

use App\Models\Concerns\MemilikiWaktu;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pertemuan extends Model
{
    use MemilikiWaktu;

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

    protected function asal(): Attribute
    {
        return Attribute::get(fn (): ?PerpindahanPertemuan => $this->dipindahkan
            ? $this->perpindahan->where('status', 'berlaku')->sortBy('id')->first()
            : null);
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

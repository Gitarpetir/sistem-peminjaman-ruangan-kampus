<?php

namespace App\Models;

use App\Models\Concerns\MemilikiWaktu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Peminjaman extends Model
{
    use MemilikiWaktu;

    public const STATUS = ['menunggu', 'disetujui', 'ditolak', 'dibatalkan', 'dialihkan', 'selesai'];

    public const STATUS_BERJALAN = ['menunggu', 'disetujui'];

    protected $table = 'peminjaman';

    protected $fillable = [
        'pemohon_id',
        'ruangan_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'keperluan',
        'status',
        'diputuskan_oleh',
        'diputuskan_pada',
        'alasan_keputusan',
        'dibatalkan_oleh',
        'dibatalkan_pada',
        'perpindahan_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'diputuskan_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    protected function statusKini(): Attribute
    {
        return Attribute::get(fn () => $this->status === 'disetujui' && $this->sudah_berakhir ? 'selesai' : $this->status);
    }

    protected function sudahBerakhir(): Attribute
    {
        return Attribute::get(fn () => ! $this->selesai_pada->isFuture());
    }

    protected function bersurat(): Attribute
    {
        return Attribute::get(fn () => $this->verifikasiSurat?->status === 'terverifikasi');
    }

    protected function bisaDibatalkan(): Attribute
    {
        return Attribute::get(fn () => in_array($this->status, self::STATUS_BERJALAN, true) && $this->mulai_pada->isFuture());
    }

    public function scopeBelumLewat(Builder $query, string $kolomJam): void
    {
        [$tanggal, $jam] = explode(' ', now('Asia/Makassar')->format('Y-m-d H:i:s'));

        $query->where(fn (Builder $query) => $query
            ->whereDate('tanggal', '>', $tanggal)
            ->orWhere(fn (Builder $query) => $query->whereDate('tanggal', $tanggal)->where($kolomJam, '>', $jam)));
    }

    public function scopeAkanDatang(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereIn('status', self::STATUS_BERJALAN)->belumLewat('jam_selesai'));
    }

    public function scopeStatusKini(Builder $query, string $status): void
    {
        $berakhir = fn (Builder $query) => $query->where('status', 'disetujui')->whereNot(fn (Builder $query) => $query->belumLewat('jam_selesai'));

        match ($status) {
            'disetujui' => $query->where('status', 'disetujui')->belumLewat('jam_selesai'),
            'selesai' => $query->where(fn (Builder $query) => $query->where('status', 'selesai')->orWhere($berakhir)),
            default => $query->where('status', $status),
        };
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemohon_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    /** Admin yang menyetujui atau menolak. */
    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    /** Perpindahan kelas yang menggantikan pinjaman ini (status dialihkan). */
    public function perpindahan(): BelongsTo
    {
        return $this->belongsTo(PerpindahanPertemuan::class, 'perpindahan_id');
    }

    public function verifikasiSurat(): HasOne
    {
        return $this->hasOne(VerifikasiSurat::class, 'peminjaman_id');
    }
}

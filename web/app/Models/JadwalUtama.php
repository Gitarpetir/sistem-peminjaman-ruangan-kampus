<?php

namespace App\Models;

use App\Services\TemplateExcelJadwal;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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

    protected function rentangJam(): Attribute
    {
        return Attribute::get(fn () => str_replace(':', '.', substr($this->jam_mulai, 0, 5).'–'.substr($this->jam_selesai, 0, 5)));
    }

    protected function waktuRutin(): Attribute
    {
        return Attribute::get(fn () => TemplateExcelJadwal::HARI[$this->hari].", {$this->rentang_jam} di {$this->ruangan->nama}");
    }

    #[Scope]
    protected function terbaru(Builder $query): void
    {
        $query->whereNotIn('id', self::withTrashed()->whereNotNull('menggantikan_id')->select('menggantikan_id'));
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

    public function pengganti(): HasOne
    {
        return $this->hasOne(self::class, 'menggantikan_id');
    }

    public function versiTerbaru(): self
    {
        return $this->pengganti?->versiTerbaru() ?? $this;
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
